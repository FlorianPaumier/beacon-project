<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Live;

use Devgeek\BeaconAdmin\Schema\Application\AcceptState;
use Devgeek\BeaconAdmin\Schema\Application\BuildSchema;
use Devgeek\BeaconAdmin\Schema\Application\BuiltSchema;
use Devgeek\BeaconAdmin\Schema\Application\DehydrateState;
use Devgeek\BeaconAdmin\Schema\Application\HookInvoker;
use Devgeek\BeaconAdmin\Schema\Application\HydrateState;
use Devgeek\BeaconAdmin\Schema\Application\ResolveVisibility;
use Devgeek\BeaconAdmin\Schema\Application\StateStore;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\PlacedComponent;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Schema\Domain\UnknownStatePath;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/**
 * For the root LiveComponent of a page: declares its named schemas, rebuilds them on every
 * request and holds their values.
 *
 * The only thing that travels is `$state`, plain data. The browser may write it, so after each
 * hydration it is checked against the schemas rebuilt on the server: a path no component declares
 * is refused with a 400, and the value of a disabled component is put back. Which template, class or
 * key is used never comes from the browser. A LiveAction that gets a component key from the browser
 * must go through locateComponent(). Hidden and disabled are decided by ResolveVisibility over the
 * component and its ancestors, as the renderer decides them. A template renders a schema with
 * `bk_render(this.schema('product'), this.schemaContext())`, so its rules read the state and operation.
 *
 * The host class declares schemas() and schemaEvaluator(). It may override schemaOperation()
 * and stateSource() (the record's values, from a scoped query). Schema methods run on every request:
 * keep them cheap and free of side effects.
 *
 * @api
 */
// @mago-expect lint:too-many-methods
trait SchemaHost
{
    /**
     * Values by absolute state path, as nested arrays.
     *
     * @var array<array-key, mixed>
     */
    #[LiveProp(writable: true)]
    public array $state = [];

    /** @var array<string, BuiltSchema> */
    private array $builtSchemas = [];

    /**
     * The schemas of the page by name: each closure receives a fresh builder and returns it filled.
     *
     * @return array<string, \Closure(Schema): Schema>
     */
    abstract protected function schemas(): array;

    abstract protected function schemaEvaluator(): ValueEvaluator;

    protected function schemaOperation(): ?Operation
    {
        return null;
    }

    /**
     * The values a record loaded, before defaults. Reload it through the scoped query here.
     *
     * @return array<array-key, mixed>
     */
    protected function stateSource(): array
    {
        return [];
    }

    /**
     * @throws \Throwable
     */
    #[PostMount]
    public function fillSchemaState(): void
    {
        $this->builtSchemas = [];
        $this->state = $this->baselineState()->toArray();
    }

    /**
     * @throws BadRequestHttpException when the state names a path that no schema declares
     * @throws \Throwable
     */
    #[PostHydrate]
    public function acceptSchemaState(): void
    {
        $this->builtSchemas = [];

        try {
            $this->state = new AcceptState($this->visibility(), $this->schemaOperation())(
                $this->stateDeclarations(),
                $this->state,
                $this->baselineState()
            )->toArray();
        } catch (UnknownStatePath $exception) {
            throw new BadRequestHttpException('The submitted state does not match the schema.', $exception);
        }

        $this->builtSchemas = [];
    }

    /**
     * The definition of a named schema, for the template: `this.schema('product')`.
     *
     * @throws NotFoundHttpException when the name is not declared by schemas()
     * @throws \Throwable
     */
    public function schema(string $name): SchemaDefinition
    {
        return $this->builtSchema($name)->definition;
    }

    public function schemaState(): StateTree
    {
        return new StateTree($this->state);
    }

    /**
     * The context to render a schema with, for the template: `bk_render(this.schema('product'), this.schemaContext())`.
     * Its rules read the state through a StateReader and the operation of the page.
     */
    public function schemaContext(): EvaluationContext
    {
        return ResolveVisibility::context(StateStore::from($this->schemaState()), $this->schemaOperation());
    }

    /**
     * The data a use case receives: values of components that are not hidden, disabled or excluded.
     *
     * @throws \Throwable
     */
    protected function submittedState(): StateTree
    {
        $store = StateStore::from($this->schemaState());
        $visibility = $this->visibility();
        $operation = $this->schemaOperation();
        $context = static fn (StateDeclaration $declaration): EvaluationContext => ResolveVisibility::context(
            $store->within($declaration->path),
            $operation,
            $declaration->definition->key()
        );

        return new DehydrateState($this->hookInvoker())(
            $this->stateDeclarations(),
            $this->schemaState(),
            /** @throws \Throwable */
            static fn (StateDeclaration $declaration): bool => $visibility->isHiddenWithin(
                $declaration->ancestors,
                $declaration->definition,
                $context($declaration)
            ),
            /** @throws \Throwable */
            static fn (StateDeclaration $declaration): bool => $visibility->isDisabledWithin(
                $declaration->ancestors,
                $declaration->definition,
                $context($declaration)
            )
        );
    }

    /**
     * Finds a component named by the browser in the rebuilt schema, for a LiveAction. A key that the
     * schema does not hold, or a hidden or disabled component, is refused.
     *
     * @throws NotFoundHttpException
     * @throws AccessDeniedHttpException
     * @throws \Throwable
     */
    protected function locateComponent(string $schema, string $key): ComponentDefinition
    {
        $found = $this->builtSchema($schema)->locator->findWhere(
            static fn (PlacedComponent $placed): bool => $placed->path->value === $key
        );

        if ([] === $found) {
            throw new NotFoundHttpException('This component does not exist.');
        }

        $placed = $found[0];
        $store = StateStore::from($this->schemaState());
        $context = ResolveVisibility::context(
            null === $placed->statePath ? $store : $store->within($placed->statePath),
            $this->schemaOperation(),
            $placed->definition->key()
        );
        $visibility = $this->visibility();

        if ($visibility->isHiddenWithin($placed->ancestors, $placed->definition, $context)) {
            throw new AccessDeniedHttpException('This component is hidden.');
        }

        if ($visibility->isDisabledWithin($placed->ancestors, $placed->definition, $context)) {
            throw new AccessDeniedHttpException('This component is disabled.');
        }

        return $placed->definition;
    }

    /**
     * @throws NotFoundHttpException
     * @throws \Throwable
     */
    private function builtSchema(string $name): BuiltSchema
    {
        if (\array_key_exists($name, $this->builtSchemas)) {
            return $this->builtSchemas[$name];
        }

        $factories = $this->schemas();

        if (!\array_key_exists($name, $factories)) {
            throw new NotFoundHttpException('This schema does not exist.');
        }

        $factory = $factories[$name];
        $operation = $this->schemaOperation();

        return $this->builtSchemas[$name] = new BuildSchema()(
            static fn (): SchemaDefinition => $factory(Schema::make()->operation($operation))->toDefinition()
        );
    }

    /**
     * @return list<StateDeclaration>
     *
     * @throws \Throwable
     */
    private function stateDeclarations(): array
    {
        $declarations = [];

        foreach (array_keys($this->schemas()) as $name) {
            array_push($declarations, ...$this->builtSchema($name)->declarations);
        }

        return $declarations;
    }

    /** @throws \Throwable */
    private function baselineState(): StateTree
    {
        return new HydrateState($this->hookInvoker())($this->stateDeclarations(), new StateTree($this->stateSource()));
    }

    /**
     * Hooks and conditions get their parameters from the ValueEvaluator: the state as StateReader or
     * StateWriter, the operation, or its value as $state.
     */
    private function hookInvoker(): HookInvoker
    {
        return new HookInvoker($this->callHook(...));
    }

    /**
     * @param list<mixed> $arguments
     *
     * @throws \Throwable
     */
    private function callHook(\Closure $hook, StateStore $store, array $arguments): mixed
    {
        // @mago-expect analysis:mixed-assignment
        $value = $arguments[0] ?? null;

        return $this->schemaEvaluator()->evaluate(
            $hook,
            ResolveVisibility::context($store, $this->schemaOperation())->withNamed(
                'state',
                $value instanceof StateStore ? null : $value
            )
        );
    }

    private function visibility(): ResolveVisibility
    {
        return new ResolveVisibility($this->schemaEvaluator());
    }
}

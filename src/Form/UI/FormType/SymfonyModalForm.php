<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\FormType;

use Devgeek\BeaconAdmin\Action\Application\ModalFormRequest;
use Devgeek\BeaconAdmin\Action\Application\ModalFormResult;
use Devgeek\BeaconAdmin\Action\Application\Port\ReactiveModalForm;
use Devgeek\BeaconAdmin\Schema\Application\ResolveVisibility;
use Devgeek\BeaconAdmin\Schema\Application\StateStore;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormErrorIterator;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

// @mago-expect lint:cyclomatic-complexity
final class SymfonyModalForm implements ReactiveModalForm
{
    // @mago-expect analysis:excess-template-parameter
    /** @phpstan-var FormInterface<mixed>|null */
    private ?FormInterface $submitted = null;
    private ?StateTree $state = null;

    /** @var array<string,list<string>> */
    private array $errors = [];

    public function __construct(
        private readonly SchemaForm $compiler,
        private readonly ModalFormRequest $request,
        private readonly SchemaDefinition $schema
    ) {
    }

    /**
     * @param array<array-key, mixed> $input
     *
     * @throws \Throwable
     */
    #[\Override]
    public function submit(array $input): ModalFormResult
    {
        if ($this->request->readOnly) {
            return new ModalFormResult([], ['' => ['This form is read-only.']]);
        }

        $this->resolveState($input);
        $form = $this->form();
        $form->submit($input);
        $this->submitted = $form;
        if ($form->isValid()) {
            /** @var array<string, mixed> $data */
            $data = $form->getData();

            return new ModalFormResult($data, []);
        }

        $errors = [];
        foreach (self::flattenErrors($form->getErrors(deep: true, flatten: true)) as $error) {
            $path = [];
            for ($origin = $error->getOrigin(); null !== $origin && $origin !== $form; $origin = $origin->getParent()) {
                array_unshift($path, $origin->getName());
            }
            $errors[implode('.', $path)][] = $error->getMessage();
        }

        $this->errors = $errors;

        return new ModalFormResult([], $errors);
    }

    /**
     * @param iterable<mixed> $errors
     *
     * @return iterable<FormError>
     */
    private static function flattenErrors(iterable $errors): iterable
    {
        // @mago-expect analysis:mixed-assignment
        foreach ($errors as $error) {
            if ($error instanceof FormErrorIterator) {
                yield from self::flattenErrors($error);

                continue;
            }

            if ($error instanceof FormError) {
                yield $error;
            }
        }
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \Throwable
     */
    #[\Override]
    public function renderData(array $input = []): array
    {
        if (null !== $this->submitted) {
            return $this->layout($this->submitted->createView());
        }

        $this->resolveState($input);
        $form = $this->form(preview: true);
        if ([] !== $input && !$this->request->readOnly) {
            $form->submit($input, clearMissing: false);
        }

        return $this->layout($form->createView());
    }

    /**
     * @param array<string,mixed> $input
     *
     * @return array<string,mixed>
     *
     * @throws \Throwable
     */
    #[\Override]
    public function synchronize(array $input): array
    {
        $input = PasswordState::clear($this->schema, $input);
        $this->resolveState($input);
        if (null === $this->state) {
            return $input;
        }
        /** @var array<string,mixed> $fields */
        $fields = self::values($this->form(preview: true)->createView());
        unset($fields['_token']);

        return array_intersect_key($input, $fields + ['_token' => true]) + $fields;
    }

    /**
     * @param array<array-key,mixed> $input
     *
     * @throws \Throwable
     */
    private function resolveState(array $input): void
    {
        $this->state = null;
        $this->state = [] === $input || $this->request->readOnly
            ? null
            : ReactiveState::resolve(
                $this->schema,
                $this->request->initialData,
                $input,
                /** @throws \Throwable */
                fn (): FormInterface => $this->form(preview: true)
            );
    }

    /** @return array<string,mixed> */
    private function layout(FormView $view): array
    {
        $state = StateStore::from($this->state ?? new StateTree($this->request->initialData));
        $context = ResolveVisibility::context($state, $this->schema->operation)->withTyped($view);

        return ['form' => $view, 'schema' => $this->schema, 'context' => $context, 'summary' => $this->errors];
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \Throwable
     */
    #[\Override]
    public function viewValues(): array
    {
        // @mago-expect lint:inline-variable-return
        /** @var array<string, mixed> $values */
        $values = self::values($this->form()->createView());

        return $values;
    }

    /** @return array<array-key, mixed> */
    private static function values(FormView $view): array
    {
        $data = [];
        foreach ($view->children as $name => $child) {
            $vars = $child->vars;
            $data[$name] = match (true) {
                false === ($vars['checked'] ?? null) => null,
                true === ($vars['expanded'] ?? false) => $vars['value'] ?? null,
                true === ($vars['compound'] ?? false) => self::values($child),
                default => $vars['value'] ?? null
            };
        }

        return $data;
    }

    // @mago-expect analysis:excess-template-parameter
    /**
     * @phpstan-return FormInterface<mixed>
     *
     * @throws \InvalidArgumentException
     * @throws \OutOfBoundsException
     * @throws \Symfony\Component\OptionsResolver\Exception\InvalidOptionsException
     * @throws \Throwable
     */
    private function form(bool $preview = false): FormInterface
    {
        return $this->compiler->create(
            $this->schema,
            $this->request->initialData,
            'actionData',
            $this->request->readOnly,
            'beacon.action.'.$this->request->key,
            $preview,
            $this->state
        );
    }
}

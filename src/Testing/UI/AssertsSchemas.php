<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Testing\UI;

use Devgeek\BeaconAdmin\Schema\Application\ComponentLocator;
use Devgeek\BeaconAdmin\Schema\Application\KeyCollisionGuard;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Assertions on a schema definition: which components exist, which are shown, which text appears.
 * Keys are absolute ("billing.address"). Visibility and text are read from the real render, so
 * hidden ancestors and closures behave as in a page.
 *
 * @api
 *
 * @phpstan-require-extends KernelTestCase
 */
trait AssertsSchemas
{
    use AssertsRenderedText;

    /**
     * Fails unless a component has the absolute key. The check receives its definition and must return true.
     *
     * @param (\Closure(ComponentDefinition): bool)|null $check
     *
     * @throws \Throwable
     */
    protected function assertComponentExists(SchemaDefinition $schema, string $key, ?\Closure $check = null): void
    {
        $component = new ComponentLocator($schema)->find($key);
        static::assertNotNull($component, \sprintf('Component "%s" does not exist in the schema.', $key));

        if (null !== $check) {
            static::assertTrue($check($component), \sprintf('The check of component "%s" returned false.', $key));
        }
    }

    /** @throws \Throwable */
    protected function assertComponentDoesNotExist(SchemaDefinition $schema, string $key): void
    {
        static::assertNull(
            new ComponentLocator($schema)->find($key),
            \sprintf('Component "%s" exists in the schema.', $key)
        );
    }

    /** @throws \Throwable */
    protected function assertKeysAreUnique(SchemaDefinition $schema): void
    {
        try {
            new KeyCollisionGuard()->assertUnique($schema);
        } catch (DuplicateComponentKey $exception) {
            static::fail($exception->getMessage());
        }
    }

    /**
     * Fails unless the component is rendered: it exists and neither it nor an ancestor is hidden.
     *
     * @throws \Throwable
     */
    protected function assertComponentVisible(
        SchemaDefinition $schema,
        string $key,
        ?EvaluationContext $context = null
    ): void {
        static::assertTrue(
            $this->isRendered($schema, $key, $context),
            \sprintf('Component "%s" is hidden: it, or an ancestor, is hidden or not visible.', $key)
        );
    }

    /**
     * Fails if the component is rendered. A component that does not exist fails too, so a mistyped key never passes.
     *
     * @throws \Throwable
     */
    protected function assertComponentHidden(
        SchemaDefinition $schema,
        string $key,
        ?EvaluationContext $context = null
    ): void {
        static::assertFalse($this->isRendered($schema, $key, $context), \sprintf('Component "%s" is visible.', $key));
    }

    /** @throws \Throwable */
    private function isRendered(SchemaDefinition $schema, string $key, ?EvaluationContext $context): bool
    {
        static::assertNotNull(
            new ComponentLocator($schema)->find($key),
            \sprintf('Component "%s" does not exist in the schema.', $key)
        );

        $id = htmlspecialchars(ComponentPath::fromString($key)->htmlId(), \ENT_QUOTES);

        return str_contains($this->renderDefinition($schema, $context), \sprintf('id="%s"', $id));
    }
}

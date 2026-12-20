<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Schema\Domain\UnknownStatePath;

/**
 * Takes state written by the browser and keeps only what the rebuilt schema declares. A path
 * that no component declares is refused, never silently kept. A declared value may hold any
 * shape below it. The value of a disabled component, or of one under a disabled container, is replaced
 * by the baseline's, and so is the value of a hidden component, so the browser cannot change either. Hidden and disabled follow ResolveVisibility, over
 * the component and its ancestors; a hidden component is not evaluated further. The conditions are
 * read from the baseline and from the submitted state before anything is put back: disabled in either
 * means disabled, so a forged value can lock a component but never unlock it.
 *
 * @api
 */
final readonly class AcceptState
{
    public function __construct(
        private ResolveVisibility $visibility,
        private ?Operation $operation = null
    ) {
    }

    /**
     * @param list<StateDeclaration>  $declarations parents first
     * @param array<array-key, mixed> $submitted    what the browser sent
     * @param StateTree               $baseline     the values to keep for disabled components
     *
     * @throws UnknownStatePath
     * @throws \InvalidArgumentException
     * @throws \Throwable                whatever a disabled condition throws
     */
    public function __invoke(array $declarations, array $submitted, StateTree $baseline = new StateTree()): StateTree
    {
        $declared = [];
        $containers = [];

        foreach ($declarations as $declaration) {
            $declared[$declaration->path->value] = true;
            $segments = $declaration->path->segments();

            for ($length = 1; $length < \count($segments); ++$length) {
                $containers[implode('.', \array_slice($segments, offset: 0, length: $length))] = true;
            }
        }

        $accepted = $this->accept($submitted, '', $declared, $containers, new StateTree());
        $store = StateStore::from($accepted);
        $original = StateStore::from($baseline);
        $locked = [];

        // Every condition is read before any value is put back.
        foreach ($declarations as $declaration) {
            if (!$this->isLocked($declaration, $original) && !$this->isLocked($declaration, $store)) {
                continue;
            }

            $locked[] = $declaration;
        }

        foreach ($locked as $declaration) {
            $store->set(
                '/'.$declaration->path->value,
                $baseline->has($declaration->path) ? $baseline->get($declaration->path) : null
            );
        }

        return $store->tree();
    }

    /**
     * @param array<array-key, mixed> $node
     * @param array<string, true>     $declared
     * @param array<string, true>     $containers
     *
     * @throws UnknownStatePath
     * @throws \InvalidArgumentException
     */
    private function accept(
        array $node,
        string $prefix,
        array $declared,
        array $containers,
        StateTree $accepted
    ): StateTree {
        // @mago-expect analysis:mixed-assignment
        foreach ($node as $key => $value) {
            $segment = (string) $key;
            $path = '' === $prefix ? $segment : $prefix.'.'.$segment;

            if (!$this->isSegment($segment)) {
                throw UnknownStatePath::at($path);
            }

            if (\array_key_exists($path, $declared)) {
                $accepted = $accepted->with(StatePath::absolute($path), $value);

                continue;
            }

            if (!\is_array($value) || !\array_key_exists($path, $containers)) {
                throw UnknownStatePath::at($path);
            }

            $accepted = $this->accept($value, $path, $declared, $containers, $accepted);
        }

        return $accepted;
    }

    private function isSegment(string $segment): bool
    {
        return 1 === preg_match('/^[A-Za-z0-9_-]+\z/', $segment);
    }

    /**
     * Hidden, or shown with the component or an ancestor disabled, when read from this state.
     *
     * @throws \Throwable
     */
    private function isLocked(StateDeclaration $declaration, StateStore $store): bool
    {
        $context = ResolveVisibility::context(
            $store->within($declaration->path),
            $this->operation,
            $declaration->definition->key()
        );

        // Hidden first, and it short-circuits: the browser never saw a hidden field, so it cannot write it,
        // and no rule of a hidden subtree is evaluated.
        if ($this->visibility->isHiddenWithin($declaration->ancestors, $declaration->definition, $context)) {
            return true;
        }

        return $this->visibility->isDisabledWithin($declaration->ancestors, $declaration->definition, $context);
    }
}

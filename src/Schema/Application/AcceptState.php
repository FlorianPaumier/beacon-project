<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Schema\Domain\UnknownStatePath;

/**
 * Takes state written by the browser and keeps only what the rebuilt schema declares. A path
 * that no component declares is refused, never silently kept. A declared value may hold any
 * shape below it. The value of a disabled component is replaced by the baseline's, so the browser
 * cannot change it.
 *
 * @api
 */
final readonly class AcceptState
{
    public function __construct(
        private HookInvoker $invoke = new HookInvoker(),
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

        foreach ($declarations as $declaration) {
            if (!$this->isDisabled($declaration, $store)) {
                continue;
            }

            $store->set(
                '/'.$declaration->path->value,
                $baseline->has($declaration->path) ? $baseline->get($declaration->path) : null,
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
    private function accept(array $node, string $prefix, array $declared, array $containers, StateTree $accepted): StateTree
    {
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

    private function isDisabled(StateDeclaration $declaration, StateStore $store): bool
    {
        $disabled = $declaration->definition->statePolicy()->disabled;

        // @mago-expect analysis:mixed-operand
        return \is_bool($disabled) ? $disabled : (bool) ($this->invoke)($disabled, $store->within($declaration->path), [$store->within($declaration->path)]);
    }
}

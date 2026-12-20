<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

use Devgeek\BeaconAdmin\Shared\Application\Port\PreferenceStore;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final readonly class ColumnPreferences
{
    public function __construct(
        private RequestStack $requests,
        private ?TokenStorageInterface $tokens = null,
        private ?PreferenceStore $store = null
    ) {
    }

    // @mago-expect lint:no-boolean-flag-parameter
    public function key(string $panel, string $resource, Table $table, bool $enabled = true): ?string
    {
        $user = $this->tokens?->getToken()?->getUser()?->getUserIdentifier();
        if (
            !$enabled
            || !$table->layout['customizable']
            || null === $user
            || (
                null === $this->store
                && !$this->requests->getCurrentRequest()?->hasSession()
            )
        ) {
            return null;
        }

        return 'beacon.columns.'.hash('sha256', $panel."\0".$resource."\0".$user);
    }

    /**
     * @param list<string> $columns
     *
     * @return array<array-key,bool>
     *
     * @throws SessionNotFoundException
     */
    private function read(string $key, array $columns): array
    {
        // @mago-expect analysis:mixed-assignment
        $saved = $this->store?->read($key) ?? $this->requests->getSession()->get($key, []);

        return ColumnSettings::normalize($saved, $columns);
    }

    /** @return array<string,mixed> */
    public function view(?string $key, Table $table): array
    {
        if (null === $key) {
            return [];
        }
        $columns = $table->getColumns();
        try {
            $settings = $this->read($key, array_keys($columns));
        } catch (SessionNotFoundException) {
            return [];
        }
        $visible = [];
        foreach (array_keys(array_filter($settings)) as $name) {
            if (!array_key_exists($name, $columns)) {
                continue;
            }
            $visible[$name] = $columns[$name];
        }

        return ['settings' => $settings, 'available' => $columns, 'columns' => $visible];
    }

    public function change(?string $key, Table $table, string $column, string $operation): void
    {
        if (null === $key) {
            return;
        }
        try {
            $session = null === $this->store ? $this->requests->getSession() : null;
            $current = $this->read($key, array_keys($table->getColumns()));
        } catch (SessionNotFoundException) {
            return;
        }
        if ('reset' === $operation) {
            $session?->remove($key);
            $this->store?->write($key, []);

            return;
        }
        $current = ColumnSettings::change($current, $column, $operation);
        if ([] !== $current) {
            $session?->set($key, $current);
            $this->store?->write($key, $current);
        }
    }
}

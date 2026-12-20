<?php

declare(strict_types=1);

namespace App;

use Devgeek\BeaconAdmin\Form\UI\Builder\TextInput;
use Devgeek\BeaconAdmin\Panel\UI\Dashboard;
use Devgeek\BeaconAdmin\Panel\UI\Navigation;
use Devgeek\BeaconAdmin\Panel\UI\Panel;
use Devgeek\BeaconAdmin\Panel\UI\Plugin;
use Devgeek\BeaconAdmin\Panel\UI\TenantResolver;
use Devgeek\BeaconAdmin\Resource\UI\Resource;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Widget\UI\Widget;
use Devgeek\BeaconAdmin\Widget\UI\WidgetRefresh;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class Stores implements TenantResolver
{
    public function __construct(private \PDO $db, private Security $security, private \Symfony\Contracts\Translation\TranslatorInterface $translator)
    {
    }

    public function allows(string $tenant): bool
    {
        return match ($tenant) {
            'north' => $this->security->isGranted('ROLE_EDITOR'),
            'south' => $this->security->isGranted('ROLE_ADMIN'),
            default => false,
        };
    }

    public function panel(string $tenant): Panel
    {
        $t = $this->translator->trans(...);
        $catalog = new Catalog($this->db, 'stock_'.$tenant);
        $table = static fn () => Table::make('stock')->columns(
            new Column('name', $t('Name'), searchable: true),
            new Column('detail', $t('SKU')),
        );
        $stock = Resource::make('stock')->pluralLabel('Stock')
            ->store($catalog)
            ->relationship('notes', fn (object $item) => Resource::make('notes')
                ->pluralLabel($t('Stock notes'))
                ->store(new Catalog($this->db, 'stock_'.$tenant.'_notes', stockId: (int) $item->id))
                ->table(Table::make('notes')->columns(new Column('name', $t('Note'), searchable: true)))
                ->form([TextInput::make('name')->label($t('Note'))->required()])
                ->toDefinition())
            ->table($table())
            ->form([
                TextInput::make('name')->label($t('Name'))->required(),
                TextInput::make('detail')->label($t('SKU')),
            ])
            ->toDefinition();
        $overview = Dashboard::make('inventory', $t('Inventory overview'))
            ->widgets(new Widget($t('Stock by SKU'), RecordAbility::View,
                static fn () => $table()->source($catalog), 'interactive', refresh: new WidgetRefresh(60)))
            ->toDefinition();
        $plugin = new Plugin('inventory', [$stock, $overview],
            widgets: [new Widget($t('Shortcuts'), RecordAbility::View, static fn () => ['stock' => $t('Manage stock')], 'actions', page: 'inventory')],
            hooks: ['head' => 'head.html.twig'], navigation: new Navigation(panelSwitcher: true));

        return new Panel($tenant, '/admin/stores/'.$tenant, $t(ucfirst($tenant).' store'), plugins: [$plugin], landingPage: 'stock', tenant: $tenant);
    }
}

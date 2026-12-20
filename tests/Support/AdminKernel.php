<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Action\UI\Builder\Action;
use Devgeek\BeaconAdmin\Form\UI\Builder\TextInput;
use Devgeek\BeaconAdmin\Panel\UI\Page;
use Devgeek\BeaconAdmin\Panel\UI\PageLayout;
use Devgeek\BeaconAdmin\Panel\UI\Panel;
use Devgeek\BeaconAdmin\Panel\UI\PanelPlugin;
use Devgeek\BeaconAdmin\Resource\Application\RecordStore;
use Devgeek\BeaconAdmin\Resource\UI\Resource;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\Domain\SelectFilter;
use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Devgeek\BeaconAdmin\Table\Infrastructure\ArrayTableDataSource;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Widget\UI\Widget;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class AdminKernel extends ActionTestKernel implements RecordStore
{
    /** @var array<int,array{name:string}> */
    public static array $rows = [];

    /** @throws \Throwable */
    public static function reports(): Panel
    {
        $plugin = new class implements PanelPlugin {
            #[\Override]
            public function id(): string
            {
                return 'profile';
            }

            /** @throws \InvalidArgumentException */
            #[\Override]
            public function register(string $panel): iterable
            {
                yield new Page('profile', $panel.' profile', 'profile.html.twig', userMenu: true);
            }

            #[\Override]
            public function boot(Panel $panel): void
            {
                AdminKernel::$bootedPanel = $panel->key;
            }
        };

        return new Panel(
            'reports',
            '/reports',
            'Reports',
            theme: 'dark',
            widgets: [
                new Widget(
                    'Statistics',
                    RecordAbility::View,
                    /** @return array<string,string> */
                    static fn (string $filter): array => [
                        'Stat' => 'stats-'.$filter,
                    ]
                ),
                new Widget(
                    'Chart',
                    RecordAbility::View,
                    /** @return array<string,int> */
                    static fn (string $filter): array => ['chart-'.$filter => 5],
                    'chart'
                ),
                new Widget(
                    'Table',
                    RecordAbility::View,
                    /** @throws \InvalidArgumentException */
                    static fn (
                        string $filter
                    ): ArrayTableDataSource => new ArrayTableDataSource([['name' => 'table-'.$filter]]),
                    'table'
                ),
                new Widget(
                    'Private',
                    RecordAbility::Delete,
                    /** @throws \LogicException */
                    static fn (): never => throw new \LogicException('Forbidden load')
                ),
            ],
            filters: ['recent' => 'Recent'],
            plugins: [$plugin],
            layouts: [
                'profile' => new PageLayout(
                    heading: 'My profile',
                    subheading: 'Manage your account',
                    tabs: ['profile'],
                    headerActions: ['profile' => 'View profile'],
                    headerWidgets: [new Widget(
                        'Profile stats',
                        RecordAbility::View,
                        /** @return array<string,int> */
                        static fn (): array => ['Count' => 1]
                    )]
                ),
            ]
        );
    }

    public static string $bootedPanel = '';

    #[\Override]
    protected function configureContainer(ContainerConfigurator $container): void
    {
        parent::configureContainer($container);
        $container->import(__DIR__.'/../../config/panels.php');
        $container->services()
            ->set('test.reports', Panel::class)
            ->factory([self::class, 'reports'])
            ->tag('beacon.panel');
        $container->services()->set(Panel::class)->factory([self::class, 'panel'])->tag('beacon.panel');
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import('Devgeek\BeaconAdmin\Panel\UI\PanelController::routes', 'service');
    }

    /** @throws \Throwable */
    public static function panel(): Panel
    {
        $store = new self('store', false);

        return new Panel('staff', '/staff', 'Staff', [
            Resource::make('products')
                ->store($store)
                ->table(Table::make('products')->columns(new Column('name', 'Name', searchable: true, sortable: true)))
                ->form([TextInput::make('name')->required()])
                ->toDefinition(),
            Resource::make('archive')
                ->label('Entry')
                ->pluralLabel('Archive')
                ->recordTitle('name')
                ->navigationGroup('Catalog')
                ->store($store)
                ->table(
                    Table::make('archive')
                        ->columns(new Column('name', 'Name'))
                        ->filters(new SelectFilter('name', 'Name', ['Alpha' => 'First']))
                        ->bulkAction('remove', 'Remove selected', RecordAbility::Delete, $store->delete(...))
                )
                ->form([TextInput::make('name')])
                ->actions([
                    'create' => false,
                    'edit' => false,
                    'view' => false,
                    'delete' => Action::make('delete')
                        ->label('Remove entry')
                        ->authorize(RecordAbility::Delete)
                        ->recordRequired()
                        ->requiresConfirmation()
                        ->action($store->delete(...)),
                ])
                ->toDefinition(),
        ]);
    }

    /**
     * @throws \InvalidArgumentException
     */
    #[\Override]
    public function fetch(TableQuery $query): TablePage
    {
        return new ArrayTableDataSource(self::$rows)->fetch($query);
    }

    #[\Override]
    public function find(string $key): ?object
    {
        $row = self::$rows[(int) $key] ?? null;

        return null === $row ? null : new Product((int) $key, $row['name']);
    }

    /**
     * @throws \LogicException
     */
    #[\Override]
    public function title(object $record): string
    {
        return $record instanceof Product ? $record->name : throw new \LogicException();
    }

    /**
     * @throws \LogicException
     */
    #[\Override]
    public function data(object $record): array
    {
        return ['name' => $this->title($record)];
    }

    /**
     * @throws \InvalidArgumentException
     */
    #[\Override]
    public function save(?object $record, array $data): void
    {
        if (!is_string($data['name'] ?? null)) {
            throw new \InvalidArgumentException();
        }
        self::$rows[$record instanceof Product ? $record->id : 1] = ['name' => $data['name']];
    }

    #[\Override]
    public function delete(object $record): void
    {
        if ($record instanceof Product) {
            unset(self::$rows[$record->id]);
        }
    }
}

<?php

declare(strict_types=1);

namespace App;

use Devgeek\BeaconAdmin\Action\UI\Builder\Action;
use Devgeek\BeaconAdmin\Form\UI\Builder as Fields;
use Devgeek\BeaconAdmin\Form\UI\Builder\Select;
use Devgeek\BeaconAdmin\Form\UI\Builder\TextInput;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\TextEntry;
use Devgeek\BeaconAdmin\Notification\Domain\NotificationLink;
use Devgeek\BeaconAdmin\Notification\Infrastructure\Inbox;
use Devgeek\BeaconAdmin\Panel\UI\Navigation;
use Devgeek\BeaconAdmin\Panel\UI\Page;
use Devgeek\BeaconAdmin\Panel\UI\PageLayout;
use Devgeek\BeaconAdmin\Panel\UI\Panel;
use Devgeek\BeaconAdmin\Resource\UI\Presentation;
use Devgeek\BeaconAdmin\Resource\UI\Resource;
use Devgeek\BeaconAdmin\Resource\UI\ResourceActions;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Fieldset;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Grid;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tab;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tabs;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\Domain\RowLayout;
use Devgeek\BeaconAdmin\Table\Domain\SelectFilter;
use Devgeek\BeaconAdmin\Table\UI\Builder\ColumnBuilder;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Widget\UI\Widget;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class Dashboard
{
    public function __construct(private \PDO $db, private Security $security, private ReturnUploads $uploads, private OrderChoices $orders, private TranslatorInterface $translator)
    {
    }

    public function inbox(): Inbox
    {
        return new Inbox($this->db, fn () => $this->security->getUser()?->getUserIdentifier() ?? '', resolve: function (string $owner, string $event) {
            if (preg_match('/^product-export-([a-f0-9]{32})$/D', $event, $match)
                && $this->security->isGranted('ROLE_ADMIN')
                && $this->security->isGranted(RecordAbility::Export->attribute(), 'products')) {
                return new NotificationLink($this->translator->trans('Product transfers'),
                    $this->translator->trans('View export').' · '.substr($match[1], 0, 8),
                    '/admin/tools/transfers/'.$match[1]);
            }
            if ('order-1042' !== $event || !$this->security->isGranted('ROLE_READER')) {
                return null;
            }

            return new NotificationLink($this->translator->trans('Orders'), $this->translator->trans('View order'), '/admin/orders/view/8');
        });
    }

    public function panel(): Panel
    {
        $t = $this->translator->trans(...);
        $pages = [];
        foreach ([
            'Products' => ['Product', 'SKU'],
            'Categories' => ['Category', 'Department'],
            'Customers' => ['Customer', 'Email'],
            'Orders' => ['Order', 'Status'],
            'Users' => ['User', 'Team'],
            'Returns' => ['Return', 'Reason'],
        ] as $label => [$singular, $detail]) {
            $key = strtolower($label);
            $detail = $t($detail);
            $column = ColumnBuilder::make('detail')->label($detail);
            if ('orders' === $key) {
                $column->badge();
            }
            if ('customers' === $key) {
                $column->copyable();
            }
            $store = new Catalog($this->db, $key, includeArchived: 'categories' === $key && $this->security->isGranted('ROLE_ADMIN'));
            $table = Table::make($key)->columns(new Column('name', $t('Name'), searchable: true, sortable: true), $column);
            if ('orders' === $key) {
                $table->actionDropdown()->tabs(new SelectFilter('detail', $detail, ['Processing' => $t('Processing'), 'Shipped' => $t('Shipped')]), $store->counts(...));
                if ($this->security->isGranted('ROLE_EDITOR')) {
                    $table->bulkAction('ship', $t('Mark as shipped'), RecordAbility::Update, function (object $record): void {
                        $statement = $this->db->prepare("UPDATE records SET detail = 'Shipped' WHERE id = ? AND kind = 'orders' AND detail = 'Processing'");
                        $statement->execute([$record->id]);
                        if (1 !== $statement->rowCount()) {
                            throw new \RuntimeException('Only processing orders can ship.');
                        }
                    });
                }
            }
            if ('users' === $key) {
                $table->rows(new RowLayout(
                    groupBy: 'detail',
                    rowClass: static fn (array $row): string => 'Support' === $row['detail'] ? 'support-team' : '',
                    summary: static fn (array $rows): string => $t('Users on this page').' · '.count($rows),
                ));
            }
            $field = TextInput::make('detail')->label($detail);
            if ('categories' === $key) {
                $table->inlineEditing()->manageColumns();
                $field = Select::make('detail')->label($detail)->options([$t('Office') => 'Office', $t('Travel') => 'Travel']);
            }
            $name = TextInput::make('name')->label($t('Name'))->required();
            $fields = [$name, $field];
            if ('users' === $key) {
                $fields = [Tabs::make($t('User details'))->wizard()->tabs([
                    Tab::make($t('Profile'))->schema([
                        Section::make($t('Identity'))->collapsible()->schema([
                            Grid::make(2)->schema([$name->columnSpanFull()->help($t('Enter the full display name.'))]),
                        ]),
                    ]),
                    Tab::make($t('Assignment'))->schema([
                        Fieldset::make($t('Organization'))->schema([$field->required()]),
                    ]),
                ])];
            }
            if ('returns' === $key) {
                $channels = [$t('Mail') => 'mail', $t('Counter') => 'counter'];
                $fields = [
                    $name, $field,
                    Select::make('orderId')->label($t('Order'))->relationship($this->orders->field()),
                    Fields\DecimalInput::make('amount')->label($t('Amount')),
                    Fields\Toggle::make('inspected')->label($t('Inspected'))->help($t('Shows the inspector field.'))->reactive(120),
                    TextInput::make('inspector')->label($t('Inspector'))->whenTruthy('inspected')->required(),
                    Fields\CheckboxList::make('channels')->label($t('Channels'))->options($channels),
                    Fields\MultiSelect::make('methods')->label($t('Methods'))->options($channels),
                    Fields\SearchableSelect::make('preferred')->label($t('Preferred'))->options($channels),
                    Fields\DateTimePicker::make('received')->label($t('Received')),
                    Fields\TimePicker::make('pickup')->label($t('Pickup')),
                    Fields\ColorPicker::make('color')->label($t('Color'))->default('#2288aa'),
                    Fields\TagsInput::make('tags')->label($t('Tags')),
                    Fields\KeyValue::make('metadata')->label($t('Metadata')),
                    Fields\Hidden::make('source')->default('sandbox'),
                    TextInput::make('warehouse')->label($t('Warehouse'))->default('Main')->readOnly(),
                    Fields\RichEditor::make('description')->label($t('Description')),
                    Fields\MarkdownEditor::make('instructions')->label($t('Instructions')),
                    Fields\PasswordInput::make('example')->label($t('Example only'))->help($t('Use dummy data. Extra fields are discarded.')),
                ];
            }
            $actions = [];
            if ('categories' === $key) {
                $archived = static fn (object $record): bool => null !== $record->archived_at;
                $actions = ResourceActions::softDeletes(
                    $archived,
                    fn (object $record) => $this->db->prepare("UPDATE records SET archived_at=CURRENT_TIMESTAMP WHERE kind='categories' AND id=? AND archived_at IS NULL")->execute([$record->id]),
                    fn (object $record) => $this->db->prepare("UPDATE records SET archived_at=NULL WHERE kind='categories' AND id=?")->execute([$record->id]),
                    fn (object $record) => $this->db->prepare("DELETE FROM records WHERE kind='categories' AND id=? AND archived_at IS NOT NULL")->execute([$record->id]),
                );
                $actions['delete']->label($t('Archive'));
                $actions['forceDelete']->label($t('Delete permanently'));
                $actions['duplicate'] = ResourceActions::duplicate(static function (object $record) use ($store, $t): void {
                    $store->save(null, ['name' => $record->name.' '.$t('(copy)'), 'detail' => $record->detail]);
                })->hidden($archived);
            }
            if ('returns' === $key) {
                $photos = Fields\FileUpload::make('photos')->label($t('Photos'))->target(ReturnUploads::target());
                $actions['create'] = Action::make('create')->authorize(RecordAbility::Create)
                    ->schema([...$fields, $photos])
                    ->action(function (array $data) use ($store): void {
                        $data['attachments'] = $this->uploads->promote($data['photos'] ?? null);
                        $store->save(null, $data);
                    });
            }
            $resource = Resource::make($key);
            if ('orders' === $key) {
                $resource->recordPage(new Page('fulfillment', $t('Fulfillment'), 'fulfillment.html.twig', RecordAbility::Update));
                $resource->relationship('returns', fn (object $order) => Resource::make('returns')
                    ->pluralLabel($t('Returns'))
                    ->store(new Catalog($this->db, 'returns', (string) $order->id))
                    ->table(Table::make('returns')->columns(new Column('name', $t('Name'), searchable: true, sortable: true), new Column('detail', $t('Reason'))))
                    ->form([TextInput::make('name')->label($t('Name'))->required(), TextInput::make('detail')->label($t('Reason'))])
                    ->toDefinition());
                $resource->relationship('products', fn (object $order) => Resource::make('products')
                    ->pluralLabel($t('Products'))
                    ->store(new Catalog($this->db, 'products', (string) $order->id))
                    ->table(Table::make('products')->columns(new Column('name', $t('Name'), searchable: true, sortable: true), new Column('detail', $t('SKU'))))
                    ->actions($this->orders->membership($order))
                    ->toDefinition());
            }
            $pages[] = $resource->label($t($singular))->pluralLabel($t($label))
                ->recordTitle('name', 'customers' === $key ? 'detail' : null, 'orders' === $key ? 'detail' : null)
                ->detailEntries('customers' === $key ? [
                    'detail' => TextEntry::make('detail')->label($t('Email'))->copyable()->url(static fn (string $state): string => 'mailto:'.$state),
                ] : [])
                ->presentation(match ($key) {
                    'customers' => Presentation::Page,
                    'users' => Presentation::SlideOver,
                    default => Presentation::Modal,
                })
                ->navigationGroup(match ($key) {
                    'products', 'categories' => $t('Catalog'),
                    'users' => $t('Team'),
                    default => $t('Sales'),
                })
                ->store($store)
                ->table($table)
                ->form($fields)
                ->actions($actions)
                ->toDefinition();
        }
        $pages[] = Reporting::page($t);
        $pages[] = new Page('gallery', $t('Component gallery'), 'gallery.html.twig');

        $pages[] = new Page('profile', $t('Profile'), 'profile.html.twig', userMenu: true);

        return new Panel('admin', '/admin', 'Beacon Supply', $pages, hooks: ['head' => 'head.html.twig'], widgets: [
            new Widget($t('Store overview'), RecordAbility::View, fn () => $this->db
                ->query('SELECT kind, COUNT(*) FROM records WHERE archived_at IS NULL AND kind NOT LIKE \'stock_%\' GROUP BY kind')->fetchAll(\PDO::FETCH_KEY_PAIR)),
        ], menu: new Navigation(
            groups: [$t('Catalog'), $t('Sales'), $t('Team')],
            parents: ['returns' => 'orders'],
            badges: ['orders' => fn () => (string) $this->db->query("SELECT COUNT(*) FROM records WHERE kind = 'orders'")->fetchColumn()],
            hidden: ['reporting'],
            themeSwitcher: true,
            logoutRoute: 'logout',
        ), layouts: [
            'customers' => new PageLayout(
                heading: $t('Customer directory'),
                subheading: $t('Contact details for current customers'),
                breadcrumbs: ['customers'],
                tabs: ['customers', 'orders'],
                headerActions: ['orders' => $t('Browse orders')],
                footerActions: ['returns' => $t('Review returns')],
                maxWidth: 960,
            ),
        ]);
    }
}

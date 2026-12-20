# Beacon integration

See the [resource migration guide](upgrades/0.10-to-0.11.md) for upgrades from the positional constructor.

For headings, breadcrumbs, action links and widgets, see [shared page layouts](releases/0.12.0.md).

## Start a panel

[0.9.0 baseline](releases/0.9.0.md) · [Roadmap to 1.0](roadmap.md)

Install the bundle as described in the [README](../README.md). Enable Symfony Form, Validator, CSRF, sessions, Twig, Stimulus and UX LiveComponent. Use the AssetMapper app entrypoint to load Stimulus and enable the Beacon and Live controllers. Add the panel wiring only in applications with Twig and routing.

```yaml
# config/services.yaml
imports:
    - { resource: '../vendor/devgeek/beacon-admin/config/panels.php' }
services:
    App\Admin\Catalog: { autowire: true }
    Devgeek\BeaconAdmin\Panel\UI\Panel:
        factory: ['App\Admin\Dashboard', 'panel']
        arguments: ['@App\Admin\Catalog']
        tags: ['beacon.panel']
```

```yaml
# config/routes.yaml
panel:
    resource: 'Devgeek\BeaconAdmin\Panel\UI\PanelController::routes'
    type: service
# Add this only when the LiveComponent recipe hasn't already registered it.
live_component:
    resource: '@LiveComponentBundle/config/routes.php'
    prefix: /_components
```

In this example, implement [RecordStore](../src/Resource/Application/RecordStore.php) in the host's Catalog service. Apply the authenticated tenant scope in fetch, find, save and delete. Return stable row IDs and only permitted columns. Use the same scope in the write transaction. A null record passed to save means create. Form data and infolist entries use the keys returned by data.

```php
namespace App\Admin;

use Devgeek\BeaconAdmin\Form\UI\Builder\TextInput;
use Devgeek\BeaconAdmin\Panel\UI\Panel;
use Devgeek\BeaconAdmin\Resource\UI\Resource;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;

final class Dashboard
{
    public static function panel(Catalog $store): Panel
    {
        $products = Resource::make('products')->label('Product')->pluralLabel('Products')
            ->recordTitle('name')->store($store)
            ->table(Table::make('products')->columns(new Column('name', 'Name', searchable: true, sortable: true)))
            ->form([TextInput::make('name')->required()])
            ->toDefinition();

        return new Panel('staff', '/staff', 'Store', [$products],
            hooks: ['head' => 'admin/head.html.twig'],
        );
    }
}
```

Put `{{ importmap('app') }}` in `templates/admin/head.html.twig`. Protect both **/staff** and **/_components** under the same authenticated firewall. Register voters for these attributes. Without grants access is denied.

| Attribute | Subject |
|---|---|
| beacon.record.view | Panel and each individual record |
| beacon.record.view_any | Resource or custom Page |
| beacon.record.create | Resource |
| beacon.record.update, beacon.record.delete | Fresh scoped record |
| beacon.record.import, beacon.record.export | Host-defined scope string |

Visit `/staff/products`, `/staff/products/create`, `/staff/products/view/42` or `/staff/products/edit/42`. Create and edit open the existing form modal. Search uses the explicitly searchable columns, up to 10 matches per resource and 20 overall.

### Generate a panel and page

Install MakerBundle in the host application and enable it in development if Symfony Flex has not already done so.

```bash
composer require --dev symfony/maker-bundle
php bin/console make:beacon:panel Staff
php bin/console make:beacon:page Settings
```

For a new panel, use these imports in `config/services.yaml` in place of the Dashboard service example above. Include the bundle panel wiring only once.

```yaml
imports:
    - { resource: '../vendor/devgeek/beacon-admin/config/panels.php' }
    - { resource: 'beacon/panels/staff.php' }
    - { resource: 'beacon/pages/settings.php' }
```

Uncomment `service('beacon.page.settings'),` in `config/beacon/panels/staff.php`. With the routes and access rules above, visit `/staff/settings`. Edit `templates/beacon/pages/settings.html.twig` to change the content. The shell renders the title and navigation.

For other names, use the lowercase name in the file paths and service IDs. The generators leave existing files untouched.

### Generate a resource

With MakerBundle enabled, run

```bash
php bin/console make:beacon:resource Products
```

This creates `config/beacon/products.php` and refuses to overwrite an existing file. The name becomes the label and its lowercase form becomes the route key. In the Dashboard example above, replace the manual resource construction with these lines.

```php
$factory = require dirname(__DIR__, 2).'/config/beacon/products.php';
$products = $factory($store);
```

The factory starts with a searchable, sortable name column and a required name input. Adapt them to your scoped store and configure the voters described above. Commit the generated file so production can use it without MakerBundle.

Register further panels using distinct service IDs, keys and prefixes. Pass additional Page objects to a panel for custom Twig screens. Use `userMenu: true` for account links. Panel options include a theme, asset paths, and trusted Twig hooks named head, sidebar and footer. Subscribers receive the panel on `beacon.panel.enter` and `beacon.panel.rendered`.

### Widgets and plugins

Pass a list of [Widget](../src/Widget/UI/Widget.php) instances as widgets and an allowed value-to-label map as filters. The loader receives the selected filter and the current scoped record or null. An empty filter selects all. The default placement is the dashboard. Use the page key to place a widget on a resource or custom page. Authorize the widget against the record or panel. Use bounded aggregates for stats and charts (100 values maximum), and a scoped TableDataSource for tables (10 rows). Charts include text values.

Implement [PanelPlugin](../src/Panel/UI/PanelPlugin.php) and pass instances in the panel's plugins list. A unique id identifies each plugin within that panel. register receives the panel key and yields pages. boot runs on each authorized shell request. Keep registration deterministic, as Symfony also loads routes during cache warmup.

## Optional extensions

- **Accounts.** Register `Devgeek\BeaconAdmin\Auth\UI\AccountController` as a public autowired controller. Map login, register, recover, reset and profile routes with the matching screen default. Expose only the desired screens. Configure Symfony form_login to intercept POST on the login route with CSRF enabled. Configure POST logout with a logout CSRF token. Protect profile with full authentication. Implement Accounts or bind SqliteAccounts to the host user provider and mail callback. The SQLite adapter stores password hashes and consumes reset digests atomically. Codes expire after 30 minutes. Set login and recovery rate limits in the host.
- **Inbox.** Register `Notification\Infrastructure\Inbox` under the Beacon namespace with a SQLite PDO and a closure that returns the authenticated owner ID. Alias InboxReader to it. Send a stable event ID and plain text with send. An optional third callback publishes an owner invalidation after insertion. The bell polls every 30 seconds. Push consumers can request a refresh. The existing flash queue remains available.
- **Transfers.** Construct `Transfer\Infrastructure\Transfers` with a SQLite PDO, Authorizer and a server-derived owner callback. start takes the scope and RecordAbility::Import or Export. An optional fourth constructor callback queues the stored run ID. Restore the original user and scope in the worker. Call import with a run ID, up to 100 one-based rows, a source-to-field map and a validating write callback. Use the same PDO connection for writes, throw InvalidArgumentException for row errors, and pass last: false until the final batch. Retries preserve row outcomes. For export, pass a factory resolving the scope to a restricted TableDataSource. The adapter stores NDJSON privately, up to 10,000 rows or 10 MB. download rechecks owner and scope permission. Serve it from a protected, non-cacheable endpoint.
- **Storage.** The optional adapters require pdo_sqlite and a writable database outside the public directory. Keep the authenticated user and tenant in owner identifiers where needed. Queue transport, email delivery, retention and optional realtime subscriptions belong to the host.
- **Testing.** Combine `Testing\UI\AssertsAdmin` with InteractsWithLiveComponents. Use submitAdminAction, assertAdminField and assertAdminText for modal submissions, field values and rendered errors. filterAdminTable and runAdminBulk exercise the LiveComponent actions. assertAdminUnread and assertImportError check extension outcomes. See the [functional host](../tests/Resource/ResourceTest.php) and [extension tests](../tests/Transfer/ExtensionsTest.php).


## Actions and forms

Use `ActionHost` on a root UX LiveComponent. Declare actions in `actions()`. For record actions, reload the record inside `findActionRecord()` using the same restrictions as the page query. Set an ability for every action. The modal checks the ability again before submission.

```php
yield Action::make('changeEmail')
    ->authorize(RecordAbility::Update)
    ->recordRequired()
    ->schema([EmailInput::make('email')->required()])
    ->fillForm(fn (Customer $record) => ['email' => $record->email()])
    ->action(fn (Customer $record, array $data) => $record->changeEmail($data['email']));
```

```twig
{% include '@BeaconAdmin/action/trigger.html.twig' with {name: 'changeEmail', recordKey: customerId} %}
{% include '@BeaconAdmin/action/modal.html.twig' %}
<twig:BeaconAdmin:Notification:ToastHost />
```

Render the modal include once inside the root component. Enable Symfony Form, Validator, a session and CSRF protection. The default form template uses the Beacon theme. A standalone form can also use `SchemaForm::create()` and render that theme with Symfony's Twig form functions.

Choice fields take display labels mapped to values, for example `['Québec' => 'qc']`. Declare the sibling before fields that depend on it. Repeater inputs use stable row keys and cap submissions at 100 rows.

### Private uploads

Register `PrivateUploads` in the host with a writable directory outside the document root. The bundle provides the service for a host endpoint. Mount that endpoint under the host's authenticated firewall. Resolve the current record and upload field before calling the service. Use a server-derived scope combining the record and field keys, a host-defined voter ability, and a token issued for `PrivateUploads::tokenId($scope)`.

Call `stage()` with the request's uploaded file and a server-defined `UploadPolicy`. Keep the returned reference in the form. A failed form can retry with the same reference. After the form validates, call `promote()` with the same scope, ability, subject and CSRF token. Store the returned private path on the record. Pending files expire after one hour. The host can purge expired `.pending` directories.

## Tables

Add `TableHost` to a root LiveComponent. Return a table from `table()` and reload individual records through the scoped `tableRecord()` method.

```php
return Table::make('inventory')
    ->columns(new Column('name', 'Product', searchable: true, sortable: true))
    ->filters(new SelectFilter('stage', 'Stage', ['active' => 'Active']))
    ->source($scopedSource);
```

```twig
{% include '@BeaconAdmin/table/table.html.twig' %}
```

Use `ArrayTableDataSource` for a small list or `DoctrineTableDataSource` for a scoped DBAL 4.6+ SELECT. The latter takes the SELECT, a stable identifier expression, the identifier's result alias, and a server-configured map of sortable, searchable or filterable keys to SQL columns. Keep visibility and tenant predicates on the original query. A host can implement `TableDataSource` for an external API by applying the normalized `TableQuery` and returning one bounded page.

Pass a list of action names as `rowActions` when the page also uses `ActionHost`. A bulk action takes a label, an ability, and a callback. Beacon reloads and authorizes every selected on-page record before running the callbacks. Put application transaction boundaries in the host's write use case.

## Infolists

```php
$definition = Infolist::make('customer')
    ->record($customer)
    ->data(fn () => ['name' => $customer->name(), 'email' => $customer->email()])
    ->schema([TextEntry::make('name')->label('Name'), TextEntry::make('email')->label('Email')])
    ->toDefinition();
```

```twig
{{ bk_render(definition) }}
```

Provide a bounded projection of the record as data. A record-backed infolist checks the view ability before evaluating a lazy projection. Entries can also be used in a Schema with an existing state reader.

## Customize the login page

Keep your application's login route and Symfony firewall. Render a child template from your login controller, passing `last_username` and `error` from Symfony's `AuthenticationUtils`. Beacon's optional account controller already renders the default login template. To customize that controller's view, put the child in `templates/bundles/BeaconAdminBundle/auth/login.html.twig` and extend `@!BeaconAdmin/auth/login.html.twig` to avoid recursion.

```twig
{% extends '@BeaconAdmin/auth/login.html.twig' %}

{% set brand = 'Field Guide' %}
{% set identifier_type = 'email' %}
{% set identifier_label = 'Email' %}
{% set login_action = path('account_login') %}

{% block links %}
    <a href="{{ path('home') }}">Back to the catalog</a>
{% endblock %}
```

The form posts to the current URL by default. Configure Symfony form login with the default fields `_username`, `_password`, and `_csrf_token`, enable CSRF and use token ID `authenticate`. The template shows a generic translated error and never renders exception details.

Set `logo_url` to a trusted image URL or override `branding` for custom markup. Use `bk_theme_name` to select a configured theme. Override `head`, `title`, `heading`, `introduction`, `options` (inside the form), `submit`, `alternatives` (after the form), or `links` without copying the credential fields. Only add password recovery or registration links when your application provides those routes.

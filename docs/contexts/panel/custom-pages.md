# Custom pages

Context: Panel · Phase: 4 · Status: planned

## Filament concept

Pages outside resources (dashboards, settings, reports) with titles, header actions, widgets, a body schema, sub-navigation and an access check. Source: `panels/custom-pages.md`.

## Laravel mechanics

Each page is a full-page Livewire component with a Blade view and static properties. A static `canAccess()` allows every authenticated user by default. Dashboard and simple (card) pages are subclasses. Forms are public array state bound to a schema.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `PageDefinition` | Slug, title, heading, layout, access ability, navigation settings |
| Domain | `DashboardDefinition` | Widget list and column count |
| Application | `AuthorizePage` | Checks the page ability; used on load and on every live action |
| Application | `NavigationContributor` | Page entries reach the menu through it |
| Infrastructure | `PanelRouteLoader` | One route per page |
| UI | `AbstractPage` | Host class: definition, header actions, widgets, content schema |
| UI | `Live/PageComponent` | The single root live component of an interactive page |
| UI | `DashboardPage` | Widget grid at the panel root |

Widgets come from the Widget context and forms from Form, both allowed dependencies.

## Usage

```php
use Devgeek\BeaconAdmin\Panel\UI\AbstractPage;

final class SettingsPage extends AbstractPage
{
    public function configure(): Page
    {
        return Page::make('settings')
            ->title('Settings')
            ->requires('ROLE_SETTINGS')
            ->navigationGroup('Settings');
    }

    public function schema(): Schema
    {
        return Schema::make()->components([
            TextInput::make('siteName')->required(),
        ]);
    }

    public function save(array $data): void
    {
        $this->settings->store($data);
    }
}
```

```twig
<twig:Beacon:Panel:Page :page="page">
    <twig:Beacon:Panel:PageContent />
</twig:Beacon:Panel:Page>
```

`Schema` and `TextInput` stand for the Schema and Form builders; check their final names on those contexts' pages.

## Behaviour

- Page classes are services, so dependencies arrive through the constructor.
- The schema is rebuilt on each request. Only state and component keys survive.
- Header and footer widgets are filtered by their own visibility and permission.
- A `save` handler runs only after authorization and form validation.
- Browser-callable methods are only those explicitly marked as live actions; schema factories are never exposed.

## Security

- A page must declare an ability or declare itself open to all panel users. Leaving both out will fail at container compile time (proposed).
- The check runs on the controller and again on every live action.
- Custom pages get no resource voter. Writes they perform must be authorized by the page.

## Differences and gaps

- Lifecycle hooks by method name are replaced by overridable methods and [events](events.md).
- Registering one page class several times with different configuration is deferred.
- Dashboard filters are described by the Widget context.
- Single-record pages are covered in [nested and singular resources](../resource/nested-and-singular.md).
- Database transactions around page saves are the handler's job unless it uses a resource pipeline.
- The compile-time check for a missing ability is a proposal that has not been tried.

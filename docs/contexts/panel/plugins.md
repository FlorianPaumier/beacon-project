# Plugins

Context: Panel · Phase: 5 · Status: planned

## Filament concept

A plugin object adds resources, pages, widgets, hooks and assets to a panel and carries options. Standalone packages ship single components. A whole panel can be distributed, and one class can be registered several times with different settings. Sources: `panels/plugins-and-extensibility.md`, `core/plugin-development.md`.

## Laravel mechanics

A `Plugin` interface with `getId()`, `register()` and `boot()`; Laravel package providers with auto-discovery; Livewire component registration; an asset manager with publish command; configuration classes tied to resources and pages.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `PluginId` | Unique per panel |
| Application | `PanelPlugin` (proposed port) | `id()` and `extend(PanelExtension)` |
| Application | `PanelExtension` | Narrow write surface: pages, widgets, navigation, assets, hook contributors |
| Application | `PluginRegistry` | Lookup and duplicate detection |
| UI | `Builder/Panel::plugin()` | Attaches a configured plugin |

A Symfony bundle is the distribution unit. Services it registers (voters, navigation contributors, search providers, resources) are picked up by autoconfiguration. A standalone component needs no plugin: it is a builder, a definition and a Twig component inside any bundle.

## Usage

```php
final class BlogPlugin implements PanelPlugin
{
    private bool $withAuthors = false;

    public static function make(): self
    {
        return new self();
    }

    public function withAuthors(bool $condition = true): self
    {
        $this->withAuthors = $condition;

        return $this;
    }

    public function id(): PluginId
    {
        return new PluginId('blog');
    }

    public function extend(PanelExtension $panel): void
    {
        $panel->page(BlogSettingsPage::class);
        $panel->stylesheet('@acme/blog/blog.css');
    }
}
```

```php
Panel::make('admin')->plugin(BlogPlugin::make()->withAuthors());
```

## Behaviour

- `extend` runs while the definition is built and must stay light and free of request data.
- Request-dependent work belongs in event listeners.
- A duplicate identifier will be an error, not a silent overwrite.
- A plugin cannot name resources through Panel. A plugin bundle registers resources as tagged services and may restrict them to panels that enable it, through a flag Resource reads from the plugin registry.

## Security

- A plugin is trusted code with full application access.
- Pages it adds follow the same rule as any page: declared ability, checks on every live action.
- It must not add firewall configuration or public routes silently.

## Differences and gaps

- Distributing a whole panel means shipping a panel configurator service in a bundle; the host still writes the firewall.
- Registering one resource or page several times is deferred.
- There is no global "configure every component" static hook. A decorator or builder subclass covers it.
- Recipes through Symfony Flex are a proposal.
- The plugin API will not be stable before a 1.0 release.

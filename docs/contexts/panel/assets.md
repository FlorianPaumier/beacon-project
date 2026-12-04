# Panel assets

Context: Panel · Phase: 4 · Status: planned

## Filament concept

A shared registry lets the application and plugins add stylesheets, scripts, lazy components, fonts and themes, globally or per panel. Source: `panels/assets.md`.

## Laravel mechanics

An asset manager facade stores asset objects, an Artisan command copies files into the public directory, Blade directives print the tags, and Alpine components can load on demand. Versions come from Composer.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `PanelAssets` | Ordered stylesheet and import map entry names for a panel |
| Application | `CollectPanelAssets` | Merges panel and plugin entries |
| UI | `Builder/Panel::stylesheets()`, `::entrypoints()` | Declaration |
| UI | `Twig/Assets` | Prints link tags and the import map |

AssetMapper will do the work: versioned URLs, compilation on deploy, import maps. Beacon adds no registry of its own beyond the per-panel list. The bundle-wide asset layout (sources, compiled output) is a Shared concern.

## Usage

```php
Panel::make('admin')
    ->stylesheets(['styles/admin-extras.css'])
    ->entrypoints(['admin']);
```

```js
// assets/admin.js in the host application
import './bootstrap.js';
```

```twig
<twig:Beacon:Panel:Assets />
```

```bash
php bin/console asset-map:compile
```

## Mapping

| Filament | Beacon |
|---|---|
| Publish command | `asset-map:compile` |
| Stylesheet asset | AssetMapper path |
| Script asset | Import map entry |
| Lazy component file | Stimulus controller marked lazy |
| Lazy stylesheet | CSS import inside a lazy controller (unverified behaviour) |
| Script data object | `data-` attributes or Stimulus values |
| Registered CSS variables | [Theme](theming.md) |
| Application version for cache busting | AssetMapper file digests |

## Rules

- Entries are developer configuration. Nothing user-supplied is added to the asset list.
- Data passed to the browser is limited to what the controller needs; no whole user objects.
- Compiled JavaScript will ship in the bundle, so host applications need no Node (proposed in the feasibility report).
- Remote scripts are not used by default. A template must not depend on a function, such as a CSP nonce helper, that only an optional package provides.

## Differences and gaps

- `chart.js` and similar libraries come through import maps or the owning UX package, not a hardcoded CDN link.
- Whether AssetMapper handles a second entry point per panel cleanly is unverified.
- The TypeScript build for host-authored controllers is the host's concern.
- Plugins declare assets through their [panel plugin](plugins.md) so that only panels using the plugin load them.
- Font preload hints are not designed yet.

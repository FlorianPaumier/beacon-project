# Icons

Context: Shared · Phase: 1 · Status: planned

## Filament concept
A component accepts an icon name, an enum case, raw SVG or an image path. Every built-in icon position has an alias that an app can remap globally. Sources: `core/icons.md`, `frontend/fonts-and-icons-frontend.md`.

## Laravel mechanics
Blade Icons with the Heroicons set resolve names. A `Heroicon` enum of 648 cases picks a variant by size. `IconManager`, behind the `FilamentIcon` facade, stores alias overrides. `generate_icon_html()` produces the markup. `filament:optimize` caches the icons.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `Icon` | A named icon (`set:name`) or an image URL, created by distinct factories |
| Domain | `IconSize` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` |
| Domain | `Contract/IconAlias` | Identifies a built-in position and its default `Icon` |
| Domain | `SharedIconAlias` | Enum of Shared positions |
| Domain | `IconRegistry` | Resolve an alias, applying configured overrides |
| Domain | `Contract/SizeAwareIcon` | Optional: an enum that returns a variant per size |
| UI | `Component/Icon` | Twig component rendering through `symfony/ux-icons` |

### Aliases
Each context will declare its own alias enum implementing `IconAlias`. Shared never lists other contexts' positions.

| Alias group | Owner | Examples |
|---|---|---|
| Modal, breadcrumbs, pagination, section | Shared | `modal.close`, `breadcrumbs.separator`, `pagination.next`, `section.collapse` |
| Actions | Action | create, edit, delete, view, group trigger |
| Fields | Form | repeater controls, password reveal, copy |
| Entries | Infolist | boolean true and false |
| Tables | Table | sort, filter, search, reorder handle, empty state |
| Notifications | Notification | status icons, close |
| Widgets | Widget | chart filter, empty state |
| Layout, tabs, wizard, callout | Schema | completed step, more tabs |
| Shell | Panel, Resource, Auth | sidebar, topbar, user menu, theme switcher, MFA |

Each alias is added with the component that uses it. Filament's full list is not copied in advance. Its default icon pairs are marked as heuristic in the source and must be checked per call site.

Right-to-left variants will be handled by mirroring in CSS where the shape allows, instead of separate `.rtl` aliases.

### Default set
Heroicons, referenced by Iconify names such as `heroicons:pencil` and `heroicons:pencil-20-solid` (names unverified). The bundle will ship the SVG files it uses, so rendering needs no network call. How a bundle registers its own icon directory with UX Icons is unverified. Keep the Heroicons license notice.

## Usage

```php
->icon('heroicons:trash')
->icon(Icon::image('/img/logo.svg'))
```

```yaml
beacon_admin:
    icons:
        shared.modal.close: 'lucide:x'     # proposed override shape
```

```twig
<twig:Beacon:Icon name="heroicons:check" size="sm" />
<twig:Beacon:Icon alias="shared.modal.close" />
```

## Differences and gaps
- No generated enum of every Heroicon. Names are strings; a wrong name fails at render. A test will resolve every alias default.
- Raw SVG passed as a value is dropped, because it bypasses escaping. Add files to an icon set instead.
- A string containing `/` is not guessed to be an image. Images use `Icon::image()`, with a URL checked by the rules in [security](security.md) and an empty `alt` unless one is given.
- User-supplied icon names must be checked against an allow list before rendering.
- Icon caching relies on UX Icons and Symfony cache warm-up (behaviour unverified).
- Loading spinner replacement will be done by overriding the Twig component template, not by rebinding an interface.

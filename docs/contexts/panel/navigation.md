# Navigation

Context: Panel · Phase: 4 · Status: planned

## Filament concept

The sidebar or top menu is built from items registered by resources, pages and the panel, with groups, icons, badges, sorting, parent items, sub-navigation and breadcrumbs. Source: `panels/navigation.md`.

## Laravel mechanics

A navigation manager is built per request. It asks every resource and page for its items, drops hidden ones, sorts and groups them. A custom builder closure can replace the whole result. Static properties on resource and page classes hold the settings, and Alpine stores sidebar state.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `NavigationEntry` | Key, label, icon, group, parent key, sort, target, ability and subject, badge, children |
| Domain | `NavigationGroupDefinition`, `NavigationTree` | Ordered groups and the final tree |
| Domain | `Breadcrumb` | Label and optional target |
| Application | `NavigationContributor` (port) | `entries(PanelId)`; Resource and Panel pages implement it |
| Application | `BuildNavigation` | Collects, authorizes, sorts, groups, nests, prunes |
| Infrastructure | `TaggedNavigationContributors` | Gathers tagged contributors |
| UI | `Builder/NavigationItem`, `Builder/NavigationGroup` | `make()` and `toDefinition()` |
| UI | `Twig/Sidebar`, `Twig/SubNavigation`, `Twig/Breadcrumbs` | Rendering |

## Role and permission checks

- `BuildNavigation` will be the only way to obtain a menu. Contributors return unfiltered entries; templates receive only the filtered tree.
- Each entry carries an `Ability` and subject, checked by `Authorizer`. A role shorthand such as `->requires('ROLE_ADMIN')` will go through the same check, so the role hierarchy applies.
- An entry with no ability is visible to any user allowed into the panel.
- A parent with no visible child and no target is removed.
- Badges are evaluated only for visible entries, so a hidden count is never queried or leaked.
- Sidebar, topbar, sub-navigation, breadcrumb links and the post-login redirect will all read the same tree.
- A hidden entry does not protect its route. The target page checks access itself.

## Usage

```php
Panel::make('admin')
    ->navigationGroups([
        NavigationGroup::make('Reports')->icon('lucide:chart-bar')->collapsed(),
    ])
    ->navigationItems([
        NavigationItem::make('analytics')
            ->label('Analytics')
            ->url('https://analytics.example.com', newTab: true)
            ->group('Reports')
            ->requires('ROLE_ANALYST')
            ->sort(30),
    ]);
```

```twig
<twig:Beacon:Panel:Sidebar :tree="shell.navigation" />
```

## Ordering and nesting

Groups follow the order declared on the panel; ungrouped entries come first. Entries sort ascending. A child names its parent by key, not by translated label, and must be in the same group. Only two levels exist; deeper structures use sub-navigation or [clusters](clusters.md).

## Breadcrumbs and sub-navigation

Breadcrumbs will be built from page definitions, not guessed from the URL path or the menu. Record pages add the record title supplied by Resource. Sub-navigation is a list of `NavigationEntry` returned by the page, placed at the start, end or top, and filtered the same way.

## Differences and gaps

- There is no closure that rebuilds the whole menu. A panel may disable automatic entries and declare its own list; that list is still authorized.
- Group enums implementing label and icon contracts are planned, with the contracts taken from Shared.
- Active state will come from route name and parameters. A custom matcher is possible.
- Labels use the `Label` value object and are translated at render time. HTML labels will not be accepted.
- External URLs in entries are trusted configuration and must not come from user input.

# Render hooks

Context: Panel · Phase: 4 · Status: planned

## Filament concept

Named points in the layout where an application or plugin injects markup, globally or limited to certain pages. Source: `panels/render-hooks.md`.

## Laravel mechanics

A view manager stores closures by hook name and scope; Blade views call it. Closures get container injection and return strings or views, and their output is not escaped. Some declared hook names have no render site.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `RenderHook` (interface), `PanelHook` (enum) | Hook contract; the panel hook points |
| Domain | `HookScope`, `HookFragment` | Page or resource class strings; template name and variables |
| Application | `RenderHookContributor` (proposed port) | Returns fragments for a hook and scopes |
| Application | `CollectHookFragments` | Orders by priority, removes duplicates |
| UI | `Twig/Hook` | Includes the fragment templates |

Fragments name a Twig template, so escaping is Twig's default. Whether Symfony UX or a community package already offers enough (for example a Twig hooks bundle) will be checked before building; none is verified.

## Usage

```php
final class EnvironmentBadge implements RenderHookContributor
{
    public function fragments(RenderHook $hook, HookScope $scope): iterable
    {
        if (PanelHook::TopbarEnd === $hook) {
            yield HookFragment::template('admin/_env_badge.html.twig');
        }
    }
}
```

```twig
<twig:Beacon:Panel:Hook name="topbar.end" :scopes="page.scopes" />
```

## Hook points planned

| Area | Hooks |
|---|---|
| Document | head start and end, body start and end |
| Chrome | topbar start and end, sidebar nav start and end, sidebar footer, user menu before and after |
| Page | page start and end, heading before and after, header actions before and after, widgets before and after |
| Simple layout | start, end |
| Search | before, after |

Resource and Auth need points around tables and auth forms. They will declare their own hook enums implementing `RenderHook`, so Panel never lists names from contexts it cannot see.

## Rules

- Every declared hook must have a render site, enforced by a test.
- A scope that matches a resource applies to all its pages.
- Contributors must be cheap: hooks inside live components run again on each render.
- Contributors never receive raw request input as markup.
- A fragment that shows data must check permission itself.

## Differences and gaps

- Returning raw HTML strings is not supported.
- Table, action and widget hooks belong to those contexts.
- Per-panel registration is done by the contributor checking the scope's panel, or through a [plugin](plugins.md).
- Scripts and styles should use [panel assets](assets.md) instead of document hooks.

# Design system

Context: Shared · Phase: 1 · Status: planned

## Filament concept
A library of view components (buttons, badges, sections, modals, dropdowns, inputs and so on) that all packages use and apps can use directly. Sources: `core/blade-components.md`, `core/blade-components/buttons-and-links.md`, `core/blade-components/layout-and-feedback.md`, `core/blade-components/overlays-and-inputs.md`, `core/blade-components/usage-examples.md`, `core/helpers-and-macros.md`.

## Laravel mechanics
Anonymous Blade components `<x-filament::*>` with props and slots, an attribute bag with color and grid macros, Alpine data objects for behaviour, `wire:` attributes for loading states, and PHP traits that generate the same markup without Blade.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | presentation enums | See [component builders](component-builders.md) |
| UI | `Component/<Name>` | One Twig component class per UI component, with typed props |
| UI | `templates/components/<Name>.html.twig` | Markup with `bk-` hook classes only |

Components will be used as `<twig:Beacon:Name>`. How a bundle registers that prefix with UX Twig Component is unverified. Components here are stateless; interactive state lives in the page's LiveComponent or a browser controller.

### Catalogue

| Component | Main props and blocks | Phase |
|---|---|---|
| `Button`, `ButtonGroup` | `color`, `size`, `outlined`, `icon`, `iconPosition`, `href`, `type`, `disabled`, `tooltip`, `badge`, `labelSrOnly` | 1 |
| `IconButton` | `icon`, required `label`, `color`, `size`, `badge` | 1 |
| `Link` | `href`, `color`, `size`, `weight`, `icon` | 1 |
| `Badge` | `color`, `size`, `icon`; `deleteButton` block | 1 |
| `Icon` | `name` or `alias`, `size` | 1 |
| `Modal` | `id`, `heading`, `description`, `width`, `slideOver`, `alert`, `closeButton`, `closeByClickingAway`, `closeByEscaping`; `trigger`, `content`, `footer` | 1 |
| `Section` (also the card) | `heading`, `description`, `icon`, `collapsible`, `collapsed`, `aside`, `compact`, `contained`; `afterHeader`, `footer` | 1 |
| `Tabs`, `TabsItem` | `label`, `vertical`, `active`, `href`, `badge` | 1 |
| `InputWrapper`, `Input`, `Select`, `Checkbox`, `Radio` | `prefix`, `suffix`, affix icons, `valid`, `disabled` | 2 (with Form) |
| `Toggle` | `checked`, on and off color and icon | 2 |
| `Dropdown`, `DropdownHeader`, `DropdownList`, `DropdownItem` | `placement`, `width`, `maxHeight`, `menu` | 2 |
| `Callout`, `Fieldset`, `LoadingIndicator`, `LoadingSection`, `LoadingPlaceholder` | headings, color, icon, height | 2 |
| `EmptyState`, `Breadcrumbs`, `Pagination`, `Avatar` | plain data props | 3 and 4 |
| `OneTimeCodeInput` | `length` | deferred (Auth, MFA) |

### Shared rules
- Icon-only controls require an accessible label.
- Disabled with a tooltip stays focusable, uses `aria-disabled`, and drops `href` and action attributes.
- Extra HTML attributes pass through Twig's `attributes`, including LiveComponent ones such as `data-action` and `data-loading`.
- Form submit buttons are real `type="submit"` buttons.
- `href` values pass `UrlPolicy` ([security](security.md)).
- `Pagination` takes page numbers and URLs or action names. It knows nothing of the data source, so the experimental pagination library stays behind Table's interface.
- `Tabs` is navigation styling only. An accessible tabset with panels is a Schema layout component.

## Usage

```twig
<twig:Beacon:Button color="danger" icon="heroicons:trash" data-action="live#action" data-live-action-param="delete">
    Delete
</twig:Beacon:Button>

<twig:Beacon:Modal id="publish" width="md" heading="Publish post">
    <twig:block name="trigger"><twig:Beacon:Button>Publish</twig:Beacon:Button></twig:block>
    This post will become public.
</twig:Beacon:Modal>
```

## Differences and gaps
- Props are Twig values. No prop will contain a JavaScript expression (Filament's toggle state and "alpine" props).
- PHP markup generators are dropped; there is one Twig implementation.
- The list of actions wrapper (`actions`) belongs to Action. Input affix actions will be passed as blocks, since Shared cannot know actions.
- Grid and column span attributes belong to Schema.
- Money, number and date values will arrive already formatted by the `ValueFormatter` port.
- Global static modal defaults become bundle configuration, if needed at all.
- Keyboard shortcuts on buttons and "labelled from breakpoint" are deferred.
- Templates are replaced through Symfony's bundle override directory. Template structure is not a stable API before 1.0.

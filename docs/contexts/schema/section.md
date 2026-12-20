# Section

Context: Schema · Phase: 1 · Status: built in 0.3

## Filament concept
A card with heading, description, icon, header and footer slots, an aside mode and optional collapsing. Sources: `forms/section-component.md`.

## Laravel mechanics
The card is rendered from PHP. Collapsing is local Alpine state, optionally persisted with `$persist`. Header and footer actions are Filament actions run through Livewire. A relation can be bound to the section.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `SectionDefinition` | Heading, description, icon, flags, child slots |
| Shared Domain | `Label`, `Icon`, `Color` | Translatable text and visuals |
| UI | `Builder\Section` | Fluent builder |
| UI | `Render\SectionRenderer`, `render/section.html.twig`, over the `Section` Twig component | Markup with `bk-section` classes. A renderer replaces a dedicated `SectionComponent`: it needs the tree position, the heading level and the slots |
| UI | Stimulus `bk-section` controller | Collapse, persistence, reveal on errors |

### Options
| Method | Effect |
|---|---|
| `description()`, `icon()` | Header content |
| `aside()` | Heading column beside the content; collapsing is ignored |
| `collapsible()`, `collapsed()` | Header toggle |
| `persistCollapsed()` | Remember in browser storage; requires an explicit key |
| `compact()`, `contained()`, `divided()`, `secondary()` | Visual variants |
| `columns()` | Inner grid, one column by default |
| `afterHeader()`, `footer()` | Named child slots |
| `beforeLabel()`, `afterLabel()`, `aboveContent()`, `belowContent()` | Slots around the card |

Slots will accept any component that implements the contract, so Action buttons can be placed there.

### Accessibility
The `section` element will be labelled by its heading. The toggle will carry a translated name, `aria-expanded` and `aria-controls`. Heading level will follow [keys and hierarchy](keys-and-hierarchy.md). A section containing an invalid field will open itself.

## Usage
```php
Section::make('Rate limiting')
    ->key('rate-limiting')
    ->description('Prevent abuse by limiting requests per period.')
    ->aside()
    ->schema([TextInput::make('rate')->integer()]);

Section::make('Advanced')->key('advanced')->collapsed()->persistCollapsed()->compact();
```

```twig
<section class="bk-section" data-controller="bk-section"
         data-bk-section-collapsed-value="{{ section.collapsed ? 'true' : 'false' }}"
         aria-labelledby="{{ section.headingId }}">
    <header class="bk-section-header">
        <h{{ section.level }} id="{{ section.headingId }}" class="bk-section-heading">
            {{ section.heading }}
        </h{{ section.level }}>
    </header>
    <div class="bk-section-content">{% block content %}{% endblock %}</div>
</section>
```

## Differences and gaps
- `headerActions()` and `footerActions()` will not be Schema methods that know actions. Action components go into `afterHeader()` and `footer()`.
- The key will not default to a slug of the heading.
- A single array argument to `make()` as a heading-less section will be kept only if it stays type safe; undecided.
- Binding a related object to a section moves to [form compile](../form/form-compile.md).
- Collapse state must survive a LiveComponent re-render. How the DOM patching treats it is unverified.
- Built in 0.3: `Builder\Section` and `SectionDefinition` with heading, description, `columns()` (as for `Grid`), `aside()`, `persistCollapsed()`, `compact()`, `contained()`, `divided()`, `secondary()` and the `schema()`, `afterHeader()` and `footer()` slots, rendered by `SectionRenderer`: a heading at the current level (h2 to h6, then `p`; children one level down), the section labelled by its heading, description, the header slot beside them, then the content and footer. `collapsible()` and `collapsed()` (bool or closure) render the heading as a real `button` with `aria-expanded` and `aria-controls`, and the content with the `hidden` attribute; the `bk-section` Stimulus controller toggles it, opens on `bk:reveal`, resets on `bk:state-reset` and, with `persistCollapsed()` (which throws without an explicit `key()`), remembers the state in `localStorage` under `beacon:section:<id>`. A section without a heading, or with `aside()`, is never collapsible. Hidden sections render nothing. The heading is a `Label` or closure and never feeds the key. Also built: `icon()` (an icon name or a Shared `Icon`, drawn by the `Icon` component before the heading, only when there is a heading) and the outer slots `beforeLabel()` and `afterLabel()` (in a row with the heading), `aboveContent()` and `belowContent()` (above and below the columns). They are free slots of the definition (`before-label`, `after-label`, `above-content`, `below-content`, constants on `SectionDefinition`), so keys, visibility and lookup treat them like any child. The section's inner columns are inherited by child schemas. Not built (later): a translated name for the toggle (the heading is its name; phase 2, with the Form catalogue pass) and persistence that survives a LiveComponent re-render (phase 2, with reactivity, which decides how client state survives a patch).

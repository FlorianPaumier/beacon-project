# Layout

Context: Schema · Phase: 1 · Status: partly built

## Filament concept
Responsive grids, flex rows, fieldsets, invisible groups and fused control groups arrange components. Sources: `forms/layout-components.md`, `forms/fused-group.md`, `forms/schemas-overview.md`.

## Laravel mechanics
Every schema is a CSS grid. Blade and PHP-rendered HTML wrap each child with Livewire and Alpine attributes. Extra components embed Livewire components, tables, render hooks or other schemas.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `Breakpoint`, `ResponsiveValue` | `default`, `sm` to `2xl`, and container breakpoints |
| Domain | `GridPlacement` | Span, start and order per breakpoint |
| Domain | `Alignment`, `Width` | Closed enums |
| Domain | `GridDefinition`, `FlexDefinition`, `FieldsetDefinition`, `GroupDefinition`, `FusedGroupDefinition` | Immutable layouts |
| UI | `Builder\Grid`, `Flex`, `Fieldset`, `Group`, `FusedGroup`, `Html`, `View`, `EmbeddedSchema` | Fluent builders |
| UI | `Twig\GridComponent` and one per layout | Rendering with `bk-` classes |

### Grid rules
- `columns(2)` will mean two columns from `lg` up and one below. An array sets each breakpoint.
- Child schemas will inherit the parent's columns.
- `columnSpan()`, `columnSpanFull()`, `columnStart()` and `columnOrder()` will place a child in the parent grid.
- Templates will receive data attributes or CSS custom properties; they will not assemble utility class names.

### Layouts
| Builder | Behaviour |
|---|---|
| `Grid` | Plain grid |
| `Group` | Invisible wrapper to share a state path, condition or span |
| `Fieldset` | `fieldset` with legend, two columns by default, optional border and required mark |
| `Flex` | Row from a chosen breakpoint; children grow unless `grow(false)` |
| `FusedGroup` | Joined controls sharing one label, help text and error area |
| `Html` | Developer HTML, passed through `HtmlSanitizer` |
| `View` | A Twig template with declared data |
| `EmbeddedSchema` | Another named schema of the same host |

## Usage
```php
Grid::make(['default' => 1, 'lg' => 3])->schema([
    Section::make('Details')->columnSpan(['lg' => 2])->columns(2),
    Section::make('Meta')->collapsible(),
]);

Flex::make([$main, $aside->grow(false)])->from(Breakpoint::Medium);

FusedGroup::make([
    TextInput::make('amount')->numeric(),
    Select::make('currency')->options(['EUR' => 'Euro', 'USD' => 'US dollar']),
])->label('Price')->helperText('Excl. VAT')->columns(2);
```

## Differences and gaps
- `Html` content will be sanitised by default, unlike Filament. An opt-out is not planned.
- `FusedGroup` will take errors from its direct field children through a render contract; Schema will not depend on Form. Children will need accessible names, since their own labels are not shown.
- The `Form` layout component is dropped: the root form comes from the compile step. Nested HTML forms are invalid.
- The `Actions` row belongs to [Action](../action/index.md), which implements the component contract. Sticky positioning is its concern.
- Render hook components belong to Panel; embedded tables to Table. Each can implement the component contract.
- Embedding another LiveComponent will be a `View` template that renders it with serializable props. The child will reload and authorize its own records.
- Container queries and their fallback syntax are planned but unverified with the chosen Tailwind setup.
- Rendering outside a grid cell (`liberatedFromContainerGrid()`) is deferred.
- Built in 0.3: `Grid`, `Group`, `Fieldset`, `Flex` and `FusedGroup` with their definitions, rendered by `GridRenderer`, `GroupRenderer`, `FieldsetRenderer`, `FlexRenderer` and `FusedGroupRenderer`, each with an id from its absolute key. `Breakpoint` (`default`, `sm` to `2xl`) and `ResponsiveValue` carry columns: `columns(2)` is one column below `lg` and two from `lg` up, an array sets each breakpoint, and the values reach the stylesheet as inline `--bk-columns-lg` style properties, never as class names. `GridPlacement` and the `Placeable` interface hold `columnSpan()`, `columnSpanFull()`, `columnStart()`, `columnOrder()` and `grow()`; a placed child is wrapped in a `bk-cell`, and every child of a `Flex` in a `bk-flex-item`. `Fieldset` has a legend, a border switch, a required mark and two columns by default; `Flex` is a row from `from(Breakpoint)`; `FusedGroup` shares one label and help text (`aria-describedby`). Not built: `Alignment` and `Width` enums, container breakpoints, columns inherited by child schemas, `FusedGroup` error collection (needs the Form render contract), `Html`, `View` and `EmbeddedSchema` (with custom components).

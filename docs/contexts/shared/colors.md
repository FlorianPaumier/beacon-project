# Colors

Context: Shared · Phase: 1 · Status: built (0.3)

## Filament concept
Colors are named palettes of eleven shades (50 to 950) in OKLCH. Components refer to a name such as `primary` or `danger`; shades are picked to meet WCAG contrast. Sources: `core/colors.md`.

## Laravel mechanics
`ColorManager`, behind the `FilamentColor` facade, merges defaults with registrations made in service providers. The asset manager prints CSS variables. Per-component color maps compute `fi-bg-color-*` classes from contrast ratios; the Blade attribute bag applies them.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `Color` | Reference to a registered name, validated as a CSS-safe identifier |
| Domain | `Palette` | Immutable map of the eleven shades |
| Domain | `ColorRegistry` | Defaults merged with configured palettes; immutable once built |
| Domain | `PaletteSeed` | One validated hex, `rgb()` or `oklch()` value, or all eleven shades |
| Domain | `PaletteGenerator` | Build a palette from a `PaletteSeed` |
| Domain | `Contrast` | WCAG ratio and shade search |
| Domain | `CssColor` | Parse and accept a single CSS color value, see [security](security.md) |
| UI | `Twig/ColorExtension` | Print palette variables; give the hook classes for a color |

### Defaults

| Name | Proposed palette |
|---|---|
| `primary` | Amber |
| `gray` | Zinc |
| `info` | Blue |
| `success` | Green |
| `warning` | Amber |
| `danger` | Red |

These mirror Filament. The Beacon brand color is not decided.

### Rendering
- Variables will be emitted as `--bk-{name}-{shade}` on `:root`.
- A component will carry `bk-color bk-color-{name}`. The `.bk-color-{name}` rule maps the palette to local variables `--bk-color-{shade}`, and each component's CSS chooses shades from those.
- `gray` will be the neutral style and needs no color class on most components.
- Custom names get their `.bk-color-{name}` rule generated with the variables.
- Palettes are fixed for a request. Per-panel palettes are configured through Panel's theme.

## Usage

```yaml
# config/packages/beacon_admin.yaml (proposed shape)
beacon_admin:
    colors:
        primary: '#6366f1'          # palette generated from one value
        brand:                      # or all eleven shades
            50: 'oklch(0.97 0.01 250)'
            # ... 950
```

```php
->color('danger')
->color(fn (InvoiceStatus $state) => $state->getColor())
```

```twig
<twig:Beacon:Badge color="success">Paid</twig:Beacon:Badge>
```

## Differences and gaps
- **Computed color maps are deferred.** v0.1 will fix shade choices in CSS. A unit test will check contrast for the default palettes. A user palette can therefore fail contrast; document this.
- **Ad hoc palette arrays on a component** are deferred. They need inline styles, which complicate a strict content security policy.
- Shade override, add and remove calls are dropped: they only serve the computed maps.
- Registration at runtime through a facade is replaced by configuration. An unknown color name will fail when the configuration or definition is validated where possible, and fall back to `gray` for values computed per record.
- Configured palettes are trusted input but will still be parsed with `CssColor`, because they are printed into a style block.
- The 26 named Tailwind palettes: shipping them as PHP data is optional. Copying the values requires keeping Tailwind's license notice.
- The OKLCH conversion and lightness curve must be verified against reference values; the Filament page notes its own contrast formula is an approximation. Beacon will use the exact sRGB formula.

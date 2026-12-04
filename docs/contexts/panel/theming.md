# Theming and branding

Context: Panel · Phase: 4 · Status: planned

## Filament concept

A panel sets colour palettes, fonts, brand name and logo, favicon, dark mode, a custom theme, icon replacements and content width. Source: `panels/theming-and-styling.md`.

## Laravel mechanics

Fluent panel methods feed Blade layouts and a colour registry. The default stylesheet is precompiled; custom themes are built with Tailwind through Vite. Icons are swapped by alias, fonts come from provider classes, and the theme mode is kept in the browser.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `Branding` | Name, logo, dark logo, logo height, favicon |
| Domain | `ThemeDefinition`, `ThemeMode` | Colours, fonts, mode (system, light, dark), forced flag, stylesheet |
| Application | `ResolveTheme` | Evaluates lazy values per request |
| Infrastructure | `CssVariableRenderer` | Writes validated custom properties |
| UI | `Builder/Theme` | `make()` and `toDefinition()` |
| UI | `Twig/Logo`, `Twig/ThemeSwitcher` | Chrome pieces |
| UI | TypeScript `theme` controller | Stores the choice and sets `data-bk-theme` |

`color()` registers a palette under a name; a `Color` only refers to such a name. `PaletteSeed`, `Color` and `Icon` come from Shared, which also owns the design-system components and the icon API (UX Icons).

## Usage

```php
Panel::make('admin')
    ->brandName('Acme Admin')
    ->brandLogo('images/logo.svg', dark: 'images/logo-dark.svg', height: '2rem')
    ->favicon('favicon.png')
    ->theme(
        Theme::make()
            ->color('primary', PaletteSeed::hex('#0ea5e9'))
            ->font('Inter', stylesheet: 'styles/fonts.css')
            ->defaultMode(ThemeMode::System)
            ->stylesheet('styles/admin.css'),
    )
    ->maxContentWidth(ContentWidth::Full);
```

```css
/* assets/styles/admin.css */
.bk-sidebar { background: var(--bk-color-gray-50); }
```

## Behaviour

- Colour names (`primary`, `danger`, `gray`, `info`, `success`, `warning`, plus custom) become CSS custom properties. Shades will be derived in CSS or PHP; the method and its contrast guarantees are undecided.
- The user's mode is stored in `localStorage` and applied before first paint.
- Brand name, favicon and logo come from the definition on every layout, including login. No template hardcodes them.
- Login and other simple pages have their own width setting.

## Security

- Colour values and CSS variables are validated against a strict colour grammar before output.
- Logo and stylesheet paths are developer configuration, resolved through AssetMapper. A user-controlled value needs host validation.
- Inline SVG logos are trusted templates only.
- Fonts are self-hosted by default. A remote font provider is an explicit choice, for privacy.

## Differences and gaps

- There is no theme generator that edits the build configuration. A theme is a stylesheet in the host's asset map.
- How host Tailwind classes would be compiled (`symfonycasts/tailwind-bundle`) is open.
- Per-alias icon replacement will be an icon map on the theme; its shape belongs to Shared.
- Template overrides are possible through Symfony's bundle override paths but couple the host to internals.
- Overriding component shade selection is not planned.

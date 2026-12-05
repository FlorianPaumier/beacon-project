# Callouts and static content

Context: Schema · Phase: 1 · Status: partly built

## Filament concept
Static blocks usable anywhere in a schema: status callout, empty state, text, icon, image and list. Sources: `forms/callout-and-empty-state.md`, `forms/prime-components.md`.

## Laravel mechanics
Components render HTML from PHP. Colors and icons resolve through facades. Tooltips and copy buttons use inline Alpine, and `Text::js()` evaluates a string in the browser.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `CalloutDefinition`, `CalloutStatus` | `info`, `success`, `warning`, `danger`, or custom color |
| Domain | `EmptyStateDefinition` | Required heading, icon, description |
| Domain | `TextDefinition`, `IconDefinition`, `ImageDefinition`, `ListDefinition` | Primes |
| Shared Domain | `Label`, `Color`, `Icon` | Text and visuals |
| UI | `Builder\Callout`, `EmptyState`, `Text`, `Icon`, `Image`, `UnorderedList` | Fluent builders |
| UI | One Twig component each | Markup with `bk-` classes |
| UI | Stimulus `bk-copy` controller | Copy to clipboard |

### Callout
Heading, description, status icon and color, a `footer()` slot and a `controls()` slot. A custom `color()` will keep the status icon. A translated screen-reader prefix will announce the status. Callouts revealed after an update will need an explicit `role="status"` or `role="alert"`.

### Empty state
Heading is required. Options: `description()`, `icon()`, `footer()`, `compact()`, `contained(false)`.

### Primes
- `Text`: escaped content, color, weight, size, font family, badge variant, tooltip, `copyable()`.
- `Icon`: decorative by default; give it a label when it carries meaning.
- `Image`: URL and alt text both required; size options.
- `UnorderedList`: strings or components, one per item.

## Usage
```php
Callout::make('Your trial ends in 3 days')
    ->description('Upgrade to keep your data.')
    ->status(CalloutStatus::Warning);

EmptyState::make('No projects yet')
    ->icon('lucide:folder')
    ->description('Create your first project to get started.');

Text::make(fn (Product $product): string => $product->getSku())->copyable();

Image::make(url: '/images/logo.svg', alt: 'Company logo')->size('4rem');
```

```twig
<div class="bk-callout bk-callout--warning">
    <span class="bk-sr-only">{{ 'schema.callout.warning'|trans({}, 'BeaconAdmin') }}</span>
    <h4 class="bk-callout-heading">{{ callout.heading }}</h4>
</div>
```
Icon names assume `symfony/ux-icons`; the translation domain is a proposal.

## Differences and gaps
- `Text::js()` is dropped: no string evaluation in the browser.
- `Text` will accept strings and translatable labels. Rich markup goes through `Html` and its sanitiser ([layout](layout.md)).
- Image URLs will be restricted to relative, `http` and `https` addresses. Filament does not sanitise them.
- Image paths passed as icons are dropped; use `Image`.
- Footer and control buttons are Action components placed in the slots; Schema will not offer `actions()` shortcuts.
- Badges and buttons are design-system components of Shared.
- Tooltip behaviour will come from a Shared controller (not designed here).
- Built in 0.3: `Callout` (`CalloutStatus`, color override, `controls()` in the header slot and `footer()`), `EmptyState` (heading required; `compact()`, `contained()`, `footer()`), `Text` (color, `TextWeight`, `TextSize`, `badge()`), `Icon`, `Image` and `UnorderedList`, each with a definition, a renderer and a `bk-` template reusing the 0.2 Twig components. Text is always escaped: there is no `HtmlSanitizer` yet, so no rich markup. `Image` takes a URL through `ValueScope::url()` and refuses `mailto:` and `tel:`; its alt text must be non-empty and its size a plain length (`4rem`, `50%`), checked in the definition. `UnorderedList` takes text items, plus components through `schema()` (one item each, listed after the text). Icon names are stored but not drawn (no icon support yet; `Icon` renders an empty frame with `aria-hidden`, or `role="img"` and `aria-label` when labelled). Not built: the screen-reader status prefix (no translation catalogue), `role="status"` and `role="alert"`, `Text::copyable()` and `tooltip()`, the `bk-copy` controller, and `Callout` and `EmptyState` icons.

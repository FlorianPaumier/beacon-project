# Callouts and static content

Context: Schema · Phase: 1 · Status: built in 0.3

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
| UI | One renderer each in `Render\`, over the 0.2 Twig components | Markup with `bk-` classes. Renderers replace one Twig component per type: they need visibility, ids and the tree position |
| UI | Stimulus `copy` controller (`@devgeek/beacon-admin/copy`) | Copy to clipboard |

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
- Built in 0.3: `Callout` (`CalloutStatus`, color override, `controls()` in the header slot and `footer()`), `EmptyState` (heading required; `compact()`, `contained()`, `footer()`), `Text` (color, `TextWeight`, `TextSize`, `badge()`), `Icon`, `Image` and `UnorderedList`, each with a definition, a renderer and a `bk-` template reusing the 0.2 Twig components. Text is always escaped; rich markup goes through `Html`. `Image` takes a URL through `ValueScope::url()` and refuses `mailto:` and `tel:`; its alt text must be non-empty and its size a plain length (`4rem`, `50%`), checked in the definition. `UnorderedList` takes text items, plus components through `schema()` (one item each, listed after the text). `Icon` draws its name with the Shared `Icon` component (symfony/ux-icons; without it the frame stays empty), inside a frame with `aria-hidden`, or `role="img"` and `aria-label` when labelled. Also built: a screen-reader status prefix on every `Callout` (`callout.info`, `.success`, `.warning`, `.danger` of the `beacon_admin` catalogue, English and French, in a `bk-sr-only` span before the heading; a custom `color()` keeps it); `Callout::role()` (`CalloutRole::Status` or `Alert`, or the strings `status` and `alert`), which stays unset by default because a callout present at load needs none; `Text::copyable()`, `copyableState()`, `copyMessage()` and `copyMessageDuration()` (from `CanBeCopied`) and `Text::tooltip()` (from `CanSetTooltip`). A copyable text gets a translated `Copy` button, and the `copy` controller writes the server-rendered, escaped value to the clipboard and announces `Copied` (or the message) in a `role="status"` region; without JavaScript the button does nothing. The tooltip is plain text, shown with CSS on hover and focus, and tied to the text with `aria-describedby` (the text takes `tabindex="0"`). `Callout::icon()` and `EmptyState::icon()` take an icon name (validated as `set:name`, an invalid one throws `InvalidArgumentException`) and draw it in the content, before the description. Nothing is left unbuilt on this page.

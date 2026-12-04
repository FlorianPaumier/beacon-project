# Infolist frontend

Context: Infolist · Phase: 3 · Status: planned

## Filament concept

Each entry sits in a wrapper with label and content columns and slots. Styling is CSS only, with a few shared behaviours for copying, tooltips and list expansion.
Sources: `display/infolists-frontend.md`.

## Laravel mechanics

One Blade wrapper, per-entry embedded HTML, `fi-in-` classes, color map classes for contrast, and Alpine components from the support package. The package ships no JavaScript of its own.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | none | No browser concern |
| Application | none | No browser concern |
| Infrastructure | none | No browser concern |
| UI | `Twig\EntryWrapper` | Label, slots, content as link, button or block |
| UI | Entry Twig components | Content markup |
| UI | `assets/styles/infolist.css` | `bk-in-` classes (path proposed) |
| UI | Shared Stimulus controllers | Copy, tooltip, expandable list |
| UI | `translations/` | Expand, collapse, yes, no, key, value, empty |

## Wrapper structure

```twig
<div class="bk-in-entry">
    <div class="bk-in-entry-label-col">
        <div class="bk-in-entry-label" role="term">{{ entry.label|trans }}</div>
    </div>
    <div class="bk-in-entry-content-col" role="definition">
        {% block content %}{% endblock %}
    </div>
</div>
```

Real markup should prefer `dl`, `dt` and `dd` where the layout allows it.

## Usage

```php
TextEntry::make('email')->extraAttributes(['data-testid' => 'email'])->copyable();
```

## Accessibility

- Hidden labels stay available to screen readers.
- Color is never the only carrier of meaning; icon entries have text alternatives.
- Text and icon colors target WCAG 2.2 AA in light and dark themes, checked once in Shared.
- Expand and collapse controls are keyboard operable and expose `aria-expanded`. They must not be nested inside a link or button wrapper.

## Differences and gaps

- Filament uses focus-less `div` toggles to avoid invalid nesting. Beacon will move the toggle outside the clickable wrapper and use a real button.
- Tooltips will not allow HTML.
- Table-mode repeatables switch to cards with container queries.
- Overrides use Twig template overrides and `bk-in-` classes.
- No Tailwind classes in Twig.
- Contrast helpers for arbitrary host colors are not designed.

# Text entry

Context: Infolist · Phase: 3 · Status: planned

## Filament concept

`TextEntry` shows text, numbers, money, dates, enums, badges, lists, Markdown and HTML, with affix actions, copy and relation aggregates.
Sources: `display/infolist-entries-text.md`.

## Laravel mechanics

Formatting uses Carbon, the `Number` helper, `Str` limits and a sanitizer. Aggregates call Eloquent `loadCount` and `loadSum` on the record. Expandable lists and copying use Alpine.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `TextEntryOptions` | Badge, list, limits, typography, copy, format, aggregate |
| Application | `Query\BuildInfolistView` | Format and sanitise |
| Application | Shared's `ValueFormatter` | Dates, numbers, money, relative time |
| Application | `Port\RelatedStateProvider` | Count, sum, average, min, max |
| Infrastructure | `Doctrine\DoctrineRelatedStateProvider` | Aggregate queries |
| UI | `Builder\TextEntry` | Fluent API |
| UI | `Twig\TextEntry` | Uses Shared badge and icon |

## Usage

```php
use Devgeek\BeaconAdmin\Infolist\UI\Builder\TextEntry;

TextEntry::make('status')->badge()->color(fn (PostStatus $state) => $state->color());
TextEntry::make('price')->money('EUR', divideBy: 100)->weight('bold');
TextEntry::make('createdAt')->dateTime()->sinceTooltip();
TextEntry::make('tags.name')->badge()->limitList(3)->listWithLineBreaks()->expandableLimitedList();
TextEntry::make('description')->markdown()->prose();
TextEntry::make('email')->copyable()->suffixAction($mailAction);
TextEntry::make('ratingAverage')->avg('reviews', 'rating');
```

## Formatting order

1. `formatStateUsing` or the built-in format.
2. Arrays shown as JSON text.
3. Markdown conversion, then sanitising for Markdown and HTML.
4. Enum label.
5. Character or word limit on plain text.
6. Prefix and suffix.

This order will be the same as in table text columns, and values will go through Shared's `ValueFormatter`.

## Options

| Option | Note |
|---|---|
| `badge`, `bulleted`, `listWithLineBreaks`, `limitList`, `expandableLimitedList` | Expansion needs line breaks |
| `size`, `weight`, `fontFamily`, `lineClamp`, `wrap`, `prose` | Wrapping on by default |
| `color`, `icon`, `iconColor`, `iconPosition` | Enums may supply color and icon |
| `copyable`, `copyableState`, `copyMessage` | Secure context needed |
| `prefix`, `suffix`, `prefixAction`, `suffixAction` | Small icon buttons |
| `counts`, `sum`, `avg`, `min`, `max` | Computed through the provider |

## Differences and gaps

- ISO format variants are dropped; dates use intl styles or ICU patterns.
- Markup returned by `formatStateUsing` is still sanitized. Trusted raw HTML requires a custom template.
- Sanitising removes inline `style` by default.
- Markdown needs optional packages and fails clearly without them.
- Relation lists are read with a hard cap; the "and more" count comes from a count query.
- Aggregates are limited to paths the Doctrine adapter can map; support is unverified.

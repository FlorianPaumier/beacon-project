# Text columns

Context: Table · Phase: 3 · Status: planned

## Filament concept

`TextColumn` shows text, badges, lists, dates, numbers, money, Markdown or HTML. `BadgeColumn` and `TagsColumn` are deprecated variants of it.
Sources: `tables/columns-text.md`.

## Laravel mechanics

Formatting uses Carbon, the `Number` helper, `Str` limits, CommonMark and an HTML sanitizer. Table-wide defaults give date formats, currency and locale. Cells are built as PHP strings, with an Alpine component for copying.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `TextColumnOptions` | Badge, list, limit, size, weight, font, wrap, copy, format |
| Application | `Query\BuildRowViews` | Apply formatting in a fixed order |
| Application | Shared's `ValueFormatter`, `HtmlSanitizer` ports | Intl formatting, sanitising |
| Infrastructure | none in Table | Shared supplies the adapters |
| UI | `Builder\TextColumn` | Fluent API |
| UI | `Twig\TextCell` | Uses Shared badge and icon components |

Infolist needs the same value formats (date, money, number, relative time), so they sit behind Shared's `ValueFormatter`; Table and Infolist may not depend on each other.

## Usage

```php
use Devgeek\BeaconAdmin\Table\UI\Builder\TextColumn;

TextColumn::make('status')->badge()->color(fn (PostStatus $state) => $state->color());
TextColumn::make('price')->money('EUR', divideBy: 100)->sortable()->alignEnd();
TextColumn::make('tags.name')->badge()->limitList(3)->expandableLimitedList();
TextColumn::make('title')->description(fn (Post $record) => $record->getSlug())->lineClamp(2);
TextColumn::make('email')->copyable()->copyMessage('Copied');
TextColumn::make('createdAt')->since()->dateTimeTooltip();
TextColumn::make('position')->rowIndex();
```

## Formatting order

1. `formatStateUsing` or the built-in date, number or money format.
2. Arrays encoded as JSON text.
3. Markdown conversion, then sanitising for Markdown and HTML.
4. Enum label, when the enum offers one.
5. Character or word limit (plain text only).
6. Prefix and suffix.

## Options

| Option | Note |
|---|---|
| `badge`, `bulleted`, `listWithLineBreaks` | List presentation |
| `limitList`, `expandableLimitedList` | Hidden items are already in the page; the toggle is a Stimulus controller |
| `description`, `color`, `icon`, `iconPosition`, `iconColor` | Shared `Color` and `Icon` |
| `size`, `weight`, `fontFamily`, `lineClamp`, `wrap` | Enums mapped to `bk-` classes |
| `copyable`, `copyableState`, `copyMessage` | Needs a secure context in the browser |
| `rowIndex` | Continues across pages |

## Differences and gaps

- `BadgeColumn` and `TagsColumn` will be dropped; use `badge()`.
- `isoDate`, `isoDateTime` and `isoTime` will be dropped. Dates will use ICU patterns or intl styles, so PHP `date()` style format strings will not carry over unchanged.
- Money and numbers will use `ext-intl` through Shared's `ValueFormatter`; custom separators are not planned.
- HTML and Markdown will always be sanitized, with inline `style` removed by default. Returning markup from `formatStateUsing` will not bypass sanitising.
- Markdown needs the optional `twig/markdown-extra` and `league/commonmark` packages and will fail clearly when they are missing.
- Relation lists will be capped by the data source, not only visually.

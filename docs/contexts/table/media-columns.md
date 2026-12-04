# Icon, image and color columns

Context: Table · Phase: 3 · Status: planned

## Filament concept

`IconColumn` maps state or booleans to icons, `ImageColumn` shows one or stacked images, `ColorColumn` shows color swatches. `BooleanColumn` is deprecated.
Sources: `tables/columns-media.md`.

## Laravel mechanics

Boolean mode is detected from Eloquent casts. Images are resolved from a Laravel filesystem disk, with existence checks and temporary URLs for private files. CSS colors are sanitized before they reach a `style` attribute.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `IconColumnOptions`, `ImageColumnOptions`, `ColorColumnOptions` | Typed settings |
| Domain | `CssColor` rule (proposed for Shared) | Accept only safe color syntax |
| Application | `Query\BuildRowViews` | Resolve icons and image URLs |
| Application | `FileUrlResolver` (proposed, Shared) | Public or temporary URL for a stored path |
| Infrastructure | Resolver adapters | Local filesystem; Flysystem |
| UI | `Builder\IconColumn`, `ImageColumn`, `ColorColumn` | Fluent API |
| UI | `Twig\IconCell`, `ImageCell`, `ColorCell` | `bk-ta-icon`, `bk-ta-image`, `bk-ta-color` |

## Usage

```php
use Devgeek\BeaconAdmin\Table\UI\Builder\ColorColumn;
use Devgeek\BeaconAdmin\Table\UI\Builder\IconColumn;
use Devgeek\BeaconAdmin\Table\UI\Builder\ImageColumn;

IconColumn::make('featured')->boolean()->falseColor('gray');

ImageColumn::make('avatar')->circular()->imageSize(40)->alt(fn (User $record) => $record->getName());

ImageColumn::make('photos')->stacked()->limit(3)->limitedRemainingText()->visibility('private');

ColorColumn::make('brandColor')->copyable();
```

## Options

| Column | Options |
|---|---|
| Icon | `boolean`, `trueIcon`, `falseIcon`, `trueColor`, `falseColor`, `icons`, `colors`, `size`, `wrap` |
| Image | `disk`, `visibility`, `imageHeight`, `imageWidth`, `circular`, `square`, `stacked`, `ring`, `overlap`, `limit`, `defaultImageUrl`, `alt` |
| Color | `copyable`, `copyMessage`, `wrap` |

## Differences and gaps

- Boolean mode will be explicit through `boolean()`. Detection from the Doctrine field type may come later.
- `BooleanColumn` will be dropped.
- Existence checks will be off by default to avoid one storage call per image.
- A private file will never fall back to a public URL. Without temporary URL support, a Beacon controller behind the firewall with a voter will serve it.
- Table may use Form's `FileStorage`, but Infolist may not. A Shared resolver avoids two URL rules.
- `limit` will default to a finite number of images per cell.
- External image URLs will follow the URL scheme rule; `data:` URIs will be limited to image types.
- Every icon will have screen-reader text; invalid colors will render no swatch.
- Thumbnails (`liip/imagine-bundle`) are optional and not designed here.

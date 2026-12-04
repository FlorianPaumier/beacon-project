# Icon, image and color entries

Context: Infolist · Phase: 3 · Status: planned

## Filament concept

`IconEntry` turns state or booleans into icons, `ImageEntry` shows one or stacked images, and `ColorEntry` shows swatches that can be copied.
Sources: `display/infolist-entries-media.md`, `display/infolist-entries.md`.

## Laravel mechanics

Boolean mode is detected from Eloquent casts. Images are resolved from a filesystem disk with temporary URLs for private files. Colors are sanitized before reaching a `style` attribute.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `IconEntryOptions`, `ImageEntryOptions`, `ColorEntryOptions` | Typed settings |
| Application | `Query\BuildInfolistView` | Resolve icons, colors and URLs |
| Application | `FileUrlResolver` (proposed, Shared) | Public or temporary file URL |
| Infrastructure | Shared resolver adapters | Local filesystem; Flysystem |
| UI | `Builder\IconEntry`, `ImageEntry`, `ColorEntry` | Fluent API |
| UI | `Twig\IconEntry`, `ImageEntry`, `ColorEntry` | `bk-in-` markup |

## Usage

```php
use Devgeek\BeaconAdmin\Infolist\UI\Builder\ColorEntry;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\IconEntry;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\ImageEntry;

IconEntry::make('featured')->boolean()->trueColor('warning');

ImageEntry::make('attendees.avatar')->circular()->stacked()->limit(3)->limitedRemainingText();

ImageEntry::make('photo')->visibility('private')->alt('Product photo');

ColorEntry::make('color')->copyable()->tooltip('Brand color');
```

## Options

| Entry | Options |
|---|---|
| Icon | `boolean`, `trueIcon`, `falseIcon`, `trueColor`, `falseColor`, `icons`, `colors`, `size`, `listWithLineBreaks` |
| Image | `disk`, `visibility`, `imageHeight`, `imageWidth`, `circular`, `square`, `stacked`, `ring`, `overlap`, `limit`, `limitedRemainingText`, `defaultImageUrl`, `alt`, `checkFileExistence` |
| Color | `copyable`, `copyMessage`, `wrap` |

## Differences and gaps

- Infolist may not use Form's `FileStorage`, hence the proposed Shared resolver.
- Private files never fall back to a public URL. A controller behind the firewall with a voter will serve them when temporary URLs are unavailable.
- Existence checks will be off by default.
- Images from a to-many relation are read through `RelatedStateProvider` with a finite default limit.
- Boolean mode is explicit through `boolean()`.
- Deprecated `height`, `width` and `size` aliases are dropped.
- Icons need screen-reader text; swatches need a name; invalid colors render nothing.
- Extra image attributes are escaped.
- Color validation should be one Shared rule used by Table too.

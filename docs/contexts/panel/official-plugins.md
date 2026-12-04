# Official plugins

Context: Panel · Phase: deferred · Status: deferred

## Filament concept

First-party packages connect Filament to third-party libraries: media library, tags, settings pages, Google Fonts and Spark billing. Sources: `core/official-plugins.md`, `core/official-plugins-media-library.md`.

## Laravel mechanics

Each wraps a Spatie package or Laravel Spark and adds fields, columns, entries, a settings page base class, a font provider or a billing provider. The media library stores files as model-linked records with conversions and responsive images.

## Beacon design

Beacon will ship none of these in the first releases. The table shows where each need would go.

| Layer | Class | Role |
|---|---|---|
| Application | `FileStorage` (Form port) | Uploads, in place of a media library |
| Infrastructure | Flysystem adapter | Local or remote disks |
| Application | `OptionsProvider` (Form port) | Tag suggestions |
| UI | `AbstractPage` with a form | Settings screen |
| UI | `Theme::font()` | Self-hosted fonts |

## Mapping

| Filament package | Beacon answer | Decision |
|---|---|---|
| Media library | Upload field over `FileStorage`; thumbnails with `liip/imagine-bundle` (optional) | A media entity with collections is deferred |
| Tags | Doctrine many-to-many with an autocomplete field | Recipe, no plugin |
| Settings | [Custom page](custom-pages.md) that loads and saves a settings object | Recipe, no plugin |
| Google Fonts | Self-hosted font files in the asset map | Dropped as a package |
| Spark billing | No equivalent | Dropped |

## Usage

```php
final class FooterSettingsPage extends AbstractPage
{
    public function configure(): Page
    {
        return Page::make('footer')->title('Footer')->requires('ROLE_ADMIN');
    }

    public function schema(): Schema
    {
        return Schema::make()->components([
            TextInput::make('copyright')->required(),
        ]);
    }
}
```

Form builder names are placeholders until the Form pages fix them.

## Rules to keep from these packages

- A tag input must be limited to its tag type on the server. An unscoped input would let a user attach a tag that carries meaning elsewhere.
- Tags are never a privilege namespace.
- A settings page that only blocks saving still shows values. Viewing sensitive settings needs the page ability.
- Private files need authorization on download; a visibility flag used for URLs does not set storage permissions.
- Orphaned files must be removed only after the record is saved, and only inside the field's own scope.

## Differences and gaps

- No media conversions, responsive images or media reordering.
- No rich editor attachment provider; that belongs to Form if the editor is built.
- Billing and subscription gates are out of scope.
- Each recipe is a proposal; none has been tried.

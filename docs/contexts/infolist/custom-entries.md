# Custom entries

Context: Infolist · Phase: 3 · Status: planned

## Filament concept

Hosts write their own entry class and view, or point a view entry at a template. Entry methods can be exposed to browser code, and the wrapper can be replaced.
Sources: `display/infolist-repeatable-custom.md`, `display/infolist-entries.md`.

## Laravel mechanics

`ViewEntry` renders a Blade view with state helpers. Public methods become callable view variables. Methods marked as exposed can be called from Alpine through Livewire.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `EntryDefinition` | Template name and options |
| Application | `Query\BuildInfolistView` | Builds the same `EntryView` as built-in entries |
| Infrastructure | none | Twig renders |
| UI | `Builder\ViewEntry` | Template without a class |
| UI | `Builder\Entry` | Base class for host subclasses |
| UI | `Twig\EntryWrapper` | Reusable wrapper |

## Usage

```php
use Devgeek\BeaconAdmin\Infolist\UI\Builder\Entry;

class AudioEntry extends Entry
{
    protected string $template = 'admin/entries/audio.html.twig';
    private float $speed = 1.0;

    public function speed(float $speed): static
    {
        $this->speed = $speed;

        return $this;
    }

    protected function templateData(): array
    {
        return ['speed' => $this->speed];
    }
}
```

```twig
<twig:Beacon:EntryWrapper :entry="entry">
    <audio controls src="{{ entry.state }}" data-speed="{{ options.speed }}"></audio>
</twig:Beacon:EntryWrapper>
```

```php
ViewEntry::make('waveform')->template('admin/entries/waveform.html.twig');
AudioEntry::make('recordingUrl')->speed(1.5)->wrapperTemplate('admin/entries/bare.html.twig');
```

## Differences and gaps

- Templates receive `entry`, `record` and `options`. They do not call builder methods.
- Calling arbitrary entry methods from the browser is dropped. A host that needs data will add its own authorized endpoint or `LiveAction`.
- Browser behaviour uses Stimulus.
- Wrapper replacement is a template name on the entry or infolist.
- Twig escapes output. Using `raw` on state is the host's responsibility, and URLs placed in `src` or `href` by a template must be checked there.
- Domain definitions stay immutable; subclasses change builder behaviour only (see [ADR 0003](../../architecture/decisions/0003-domain-ui-split.md)).

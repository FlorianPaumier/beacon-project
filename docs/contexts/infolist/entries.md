# Infolists and entries

Context: Infolist · Phase: 3 · Status: planned

## Filament concept

An infolist is a schema of read-only entries bound to a record or constant data. Every entry shares label, state, slots around label and content, hints, links and actions.
Sources: `display/infolists.md`, `display/README.md`.

## Laravel mechanics

Entries are schema components reading Eloquent attributes and relations by dot notation. A Livewire host exposes the schema; a record held in a public property is not re-authorized automatically. Entries render embedded HTML inside a Blade wrapper.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `EntryDefinition` | Name, state path, label, typed options, slots |
| Domain | `InfolistDefinition`, `EntryView` | Component tree; resolved values |
| Application | `Query\BuildInfolistView` | Authorize, resolve state, evaluate closures |
| Application | `Port\RelatedStateProvider` | Related data with a limit |
| Infrastructure | `Doctrine\DoctrineRelatedStateProvider` | Bounded association queries |
| UI | `Builder\Entry` and subclasses | Implement the Schema component contract |
| UI | `Twig\Infolist`, `Twig\EntryWrapper` | Rendering |

State is resolved in this order: explicit `state()`, then the record or constant data by path, then `separator` splitting, then `default`.

## Usage

```php
use Devgeek\BeaconAdmin\Infolist\UI\Builder\Infolist;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\TextEntry;

$infolist = Infolist::make('product')
    ->schema([
        TextEntry::make('name')->label('Full name')->inlineLabel()->placeholder('Untitled'),
        TextEntry::make('category.name')->helperText('Main category'),
    ])
    ->columns(2)
    ->toDefinition();
```

```twig
<twig:Beacon:Infolist :view="infolistView" />
```

## Common options

| Group | Options |
|---|---|
| Label | `label`, `hiddenLabel`, `inlineLabel` |
| State | `state`, `default`, `placeholder`, `separator`, `distinctList` |
| Slots | above, below, before and after label or content; `hint`, `hintIcon`, `helperText` |
| Interaction | `url`, `openUrlInNewTab`, `action`, `tooltip` |
| Layout | `columnSpan`, `grow`, alignment, extra attributes |
| Visibility | `visible`, `hidden` |

Layout containers come from Schema. Action buttons in slots are Action components, which implement the Schema contract.

## Differences and gaps

- The caller will pass a record loaded through its scoped query. Infolist will still check view permission, and actions reload and re-check.
- Infolist will be a Twig component. Interactive parts (actions) belong to the page's root LiveComponent.
- A hidden entry will resolve no state and send nothing to the browser.
- Name must be non-empty; a blank name throws.
- URLs allow only safe schemes. Extra attribute values are escaped.
- Client-side visibility expressions written as JavaScript strings are dropped.
- Operation-based visibility (`hiddenOn`) depends on whether Schema keeps operations.
- Legacy infolist action methods are dropped.
- Rich-content attributes are deferred with the rich editor.
- Date, money and number defaults come from Shared formatting settings.

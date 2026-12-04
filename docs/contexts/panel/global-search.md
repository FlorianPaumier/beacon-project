# Global search

Context: Panel · Phase: 4 · Status: planned

## Filament concept

One search field returns grouped results from all searchable resources, with titles, detail lines and quick actions. A custom provider can replace the default. Source: `panels/global-search.md`.

## Laravel mechanics

A Livewire component calls a provider. The default provider asks each resource for its searchable attributes, builds Eloquent queries (relations through `whereHas`) and formats results. Alpine handles keyboard navigation and shortcuts.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `SearchTerm` | Trimmed, length-limited, split into words |
| Domain | `SearchResult`, `SearchResultGroup` | Title, URL, details, action links |
| Application | `GlobalSearchProvider` (port) | `search(SearchTerm, PanelId)` returning groups |
| Application | `RunGlobalSearch` | Calls providers, drops unauthorized results, limits and orders |
| Infrastructure | `TaggedSearchProviders` | Collects custom providers |
| UI | `Live/GlobalSearch` | Input with debounce |
| UI | TypeScript `global-search` controller | Arrow keys, Escape, shortcut, live region |

Panel cannot see resources. Resource will implement `GlobalSearchProvider` for them, with a Doctrine query that goes through the same scope as `RecordStore`.

## Usage

```php
// Resource side
public function configure(): Resource
{
    return Resource::make(Post::class)
        ->recordTitle('title')
        ->globallySearchable(['title', 'slug', 'author.name'])
        ->globalSearchDetails(fn (Post $record): array => ['Author' => $record->getAuthor()->getName()]);
}
```

```php
Panel::make('admin')
    ->globalSearch(debounceMs: 500, shortcuts: ['meta+k', 'ctrl+k']);
```

```twig
<twig:Beacon:Panel:GlobalSearch />
```

## Rules

- A resource is searchable only when it lists searchable fields or an explicit record title field. Beacon will never pick "the first string property": that could expose a token or password hash as a title.
- Without a title field or title callback, the resource is not searchable.
- Every query is bounded: a per-resource limit (50 by default) and a total limit.
- Terms are bound parameters, with `LIKE` wildcards escaped. Field paths come from definitions only.
- Results are filtered by view or edit ability per record. A result with no accessible target is dropped.
- Detail lines are plain text and escaped.
- The live component checks panel access on every request and is rate limited if the host configures a limiter.

## Differences and gaps

- Per-record filtering after a limited query can return fewer results than the limit. Scoping in the query is the preferred place for visibility rules.
- Case-insensitive matching depends on the database; the Doctrine adapter will lower both sides, with an index cost.
- Opt-in mode (resources invisible unless declared) is the only mode, because searchable fields must be listed or a title named.
- HTML result titles are not supported.
- Nested resources are not searched.
- Search engines can be plugged in as custom providers; they must apply their own visibility filter, and `RunGlobalSearch` still checks authorization.

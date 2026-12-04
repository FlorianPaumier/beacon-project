# Widgets on record and list pages

Context: Widget · Phase: 4 · Status: planned

## Filament concept

Any page can show widgets above or below its content. Widgets may receive properties, the current record, or the state of the list table.
Sources: `display/resource-page-widgets.md`.

## Laravel mechanics

Pages return widget classes and column counts. A record is restored into a widget property by Livewire without the resource scope or policies. A trait exposes the page's filtered table query as reactive properties by instantiating the page class.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `WidgetSlot` | Header or footer, columns, widget list |
| Domain | `WidgetContext` | Page key, record key, page filters, table state as raw scalar data |
| Application | `Port\WidgetPageContextProvider` (proposed) | Rebuild the scoped record from keys; no Table types |
| Application | `Port\WidgetTableStateProvider` (proposed) | Rebuild the page table and its normalized `TableState` |
| Application | Table's `Query\FetchTableRows`, `Authorizer` | Page figures; permission |
| Infrastructure | none in Widget | Resource implements both ports, Panel only `WidgetPageContextProvider` |
| UI | `Twig\WidgetSlot` | Grid in the page |
| UI | `Live\WidgetComponent` | Receives the context |

Widget does not know Resource, Panel, Form or Infolist. The host page passes keys and values; the provider turns them back into objects.

## Usage

In a Resource page (Resource may use Widget):

```php
protected function headerWidgets(): array
{
    return [ProductStats::class];
}

protected function footerWidgets(): array
{
    return [WidgetConfiguration::make(ProductChart::class)->with(['range' => 'month'])];
}
```

In the widget:

```php
public function __construct(private WidgetTableStateProvider $tables) {}

protected function stats(WidgetContext $context): array
{
    $table = $this->tables->pageTable($context);

    return [Stat::make('Total products', fn () => $table->count())];
}
```

`pageTable()` returns a bounded view: count, current page, and later aggregates. It never returns a raw query builder.

## Rules

- On every request the providers reload the record through the scoped query and checks permission on the page and the record.
- Record key, page key and parameters are signed and not writable.
- `TableState` is normalized against the table definition like any client state.
- Counts and page rows reuse the page's scope, search and filters. Aggregates over the filtered set wait for the Table `aggregate()` method.

## Differences and gaps

- No entity is serialized into a widget.
- Instantiating a page class from inside a widget is replaced by the providers.
- Both ports are proposals listed in [ports](../../architecture/ports.md). Without a provider, a widget needing page context or table state throws, as does table state on a Panel page.
- List tabs and relation parents are deferred with Resource features.
- Following table interactions needs parent to child updates in LiveComponent (unverified). Heavy widgets should stay lazy.
- Page widget methods and column counts are documented by Resource and Panel.

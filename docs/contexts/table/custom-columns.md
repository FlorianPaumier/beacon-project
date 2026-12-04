# Custom columns

Context: Table · Phase: 3 · Status: planned

## Filament concept

A host can render a cell with its own view, or write a column class with its own options and template.
Sources: `tables/columns-custom.md`.

## Laravel mechanics

`ViewColumn` points to a Blade view that receives state and record helpers. A generator command creates a `Column` subclass with a view property. Extra JavaScript is registered as lazy Alpine components.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ColumnDefinition` | Carries a template name and options |
| Application | `Query\BuildRowViews` | Builds the same `CellView` as built-in columns |
| Infrastructure | none | Twig renders |
| UI | `Builder\ViewColumn` | Column with a custom template |
| UI | `Builder\Column` | Base class for host subclasses |

## Usage

```php
use Devgeek\BeaconAdmin\Table\UI\Builder\ViewColumn;

ViewColumn::make('status')->template('admin/columns/status.html.twig', ['accent' => 'primary']);
```

```php
use Devgeek\BeaconAdmin\Table\UI\Builder\Column;

class RatingColumn extends Column
{
    protected string $template = 'admin/columns/rating.html.twig';
    private int $max = 5;

    public function max(int $max): static
    {
        $this->max = $max;

        return $this;
    }

    protected function templateData(): array
    {
        return ['max' => $this->max];
    }
}
```

```twig
{# admin/columns/rating.html.twig #}
<span class="bk-ta-rating">{{ cell.state }} / {{ options.max }}</span>
```

## Template contract

| Variable | Content |
|---|---|
| `cell` | The `CellView`: state, formatted value, URL, tooltip |
| `record` | The current record |
| `options` | Data from the builder |

## Differences and gaps

- Templates will not call methods on the builder. All data is passed explicitly.
- Browser behaviour will use Stimulus controllers shipped by the host, not inline scripts.
- Per-row live state should be avoided on large pages.
- Custom editable columns will extend the editable base so they reuse `UpdateCellHandler`. A template must never write on its own.
- Output is escaped by Twig; `raw` in a host template is the host's responsibility.
- A `make:beacon:column` generator would belong to Resource, which owns makers.
- Custom layout views and full content replacement are covered in [layout](layout-and-empty-state.md).

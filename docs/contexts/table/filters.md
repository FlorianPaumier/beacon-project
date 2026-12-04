# Filters

Context: Table · Phase: 3 · Status: planned

## Filament concept

Each filter is a small form whose state narrows the rows and shows as a removable indicator. Types are toggle, select, ternary, soft delete and custom forms.
Sources: `tables/filters.md`.

## Laravel mechanics

Filter state is a Livewire array. Query closures add Eloquent `where` clauses inside one group; relationship selects use `whereHas`. The soft delete filter removes a global scope. Form fields come from the Filament forms package.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `FilterDefinition`, `Indicator` | Key, type, default, criteria factory, badges |
| Domain | `FilterState` | Values keyed by filter key; the only definition, used for draft and applied state |
| Domain | `Criteria\*` | Conditions produced from state |
| Application | `Query\BuildFilterCriteria` | Validate state, collect criteria in one AND group |
| Application | `OptionsProvider` (Form) | Paginated options with explicit labels |
| Infrastructure | `Doctrine\DoctrineTableDataSource` | Translate criteria |
| UI | `Builder\Filter`, `SelectFilter`, `TernaryFilter`, `TrashedFilter` | Fluent API |
| UI | `FormType\FiltersFormType` | One Symfony Form built from filter fields, using Form definitions |

## Usage

```php
use Devgeek\BeaconAdmin\Table\Domain\Criteria\Comparison;
use Devgeek\BeaconAdmin\Table\UI\Builder\Filter;
use Devgeek\BeaconAdmin\Table\UI\Builder\SelectFilter;
use Devgeek\BeaconAdmin\Table\UI\Builder\TernaryFilter;

Filter::make('featured')->label('Featured')->toggle()
    ->criteria(fn () => Comparison::equals('featured', true));

SelectFilter::make('status')->multiple()->options(['draft' => 'Draft', 'live' => 'Live']);

SelectFilter::make('author')->relationship('author', labelField: 'fullName')->searchable();

TernaryFilter::make('verifiedAt')->nullable()->trueLabel('Verified')->falseLabel('Unverified');
```

## Option labels

- Options are a value to label map, an enum with a label method, or a relation with a named label field or label closure.
- Beacon will not guess a label from an enum case name or from `__toString()`. A missing label will throw.
- Relation options will be paginated (limit 50) and searched with escaped `LIKE` patterns.
- Submitted values must be among allowed options, resolved server side.
- Indicator text uses the same labels.

## Common options

| Option | Behaviour |
|---|---|
| `default`, `resetState` | Initial and cleared state |
| `attribute` | Field to filter when it differs from the key |
| `form` | Custom fields; state is passed to `criteria` |
| `indicator`, `indicateUsing` | Badge text; a badge may clear one field |
| `visible`, `hidden` | Hidden filters are not applied |
| `columns`, `columnSpan` | Position in the filter form |
| `static` | Field only, no automatic condition |

## Differences and gaps

- Query closures become criteria factories. A `baseQuery` equivalent that removes scopes is not offered to filters.
- Filters are client-controlled and must never be the only ownership or tenant restriction. Mandatory scope belongs to the data source.
- Excluding a filter when reloading one record will be explicit (`excludeWhenResolvingRecord`).
- `MultiSelectFilter` is replaced by `multiple()`.
- A multiple selection will have a maximum number of values.
- `TrashedFilter` needs a soft delete convention (`stof/doctrine-extensions-bundle`, optional). It will be deferred until Resource defines restore rules.
- The empty relation option ("None") maps to a "relation is missing" criterion.
- Custom filter forms rely on the Form compile step, proven by the Phase 0 spike.

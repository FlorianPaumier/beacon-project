# Query builder filter

Context: Table · Phase: deferred · Status: deferred

## Filament concept

End users compose nested AND and OR rules from constraints such as text, number, date, boolean, select and relationship, each with direct and inverse operators.
Sources: `tables/query-builder.md`, `tables/query-builder-constraints.md`.

## Laravel mechanics

A separate package turns a rule tree into nested Eloquent conditions, using `whereHas` for relations and correlated subqueries for aggregates. The editor is built from the forms block builder and repeater. Rule and depth limits are optional and unset by default.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `QueryBuilder\ConstraintDefinition`, `OperatorDefinition`, `RuleTree`, `RuleLimits` | Model of rules |
| Application | `Query\CompileRuleTree` | Validate and turn rules into `Criteria` |
| Application | `OptionsProvider` (Form) | Select and relation options |
| Infrastructure | `Doctrine\DoctrineTableDataSource` | Translate criteria, subqueries |
| UI | `Builder\QueryBuilderFilter`, `Builder\Constraint\*` | Fluent API |
| UI | `FormType\RuleTreeType` | Nested rule editor |

## Usage

```php
QueryBuilderFilter::make()
    ->maxRules(50)
    ->maxNestingDepth(4)
    ->constraints([
        TextConstraint::make('title'),
        NumberConstraint::make('reviews.rating')->integer(),
        DateConstraint::make('publishedAt')->nullable(),
        SelectConstraint::make('status')->options(['draft' => 'Draft', 'live' => 'Live']),
    ]);
```

## Constraint catalogue to port

| Constraint | Operators |
|---|---|
| Text | contains, starts with, ends with, equals, is filled |
| Number | minimum, maximum, equals, with relation aggregates |
| Date | after, before, on, month, year; absolute or rolling window |
| Boolean | is true, is filled |
| Select | is |
| Relationship | has minimum, has maximum, count equals, is empty, is related to |

## Rules

- Limits will be on by default (proposed 50 rules, depth 4) and checked on the server. An over-limit tree must not widen results: the request is rejected with an error.
- Text operators escape `LIKE` wildcards.
- Operator and constraint names are whitelisted; malformed settings invalidate the rule visibly.
- Option labels are explicit.

## Differences and gaps

- Filament silently ignores over-limit or invalid rules, which can show more rows than the user asked for. Beacon will refuse instead, notably before any bulk action.
- Needs nested repeaters, which are deferred beyond v0.1. This blocks the feature.
- Applying a stored rule tree outside a table will go through `CompileRuleTree`.
- Aggregate casts and date range rewrites depend on the database platform and are unverified.

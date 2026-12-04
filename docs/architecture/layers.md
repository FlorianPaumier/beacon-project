# Layers

| Layer | Holds | May use |
|---|---|---|
| Domain | `final readonly` definitions, value objects, enums, domain rules | PHP only |
| Application | Use cases, commands and queries, ports (interfaces) | Domain |
| Infrastructure | Port adapters | Application, Domain, Symfony, Doctrine, Twig, third-party libraries behind ports (Flysystem, OpenSpout, Mercure...) |
| UI | Fluent builders, Live components, Twig components, controllers, form types, console commands | Application, Domain, Symfony, Twig |

- UI never references Infrastructure. Wiring binds ports to adapters.
- An adapter that needs Symfony Form or a UI-side registry lives in UI (`ValueValidator`, `ModalFormFactory`).
- Across contexts, the layer rule and the [context graph](contexts.md) both apply.
- A context's Infrastructure must not use another context's Infrastructure. Review checks this.

## Example: Table

```
Table/Domain/ColumnDefinition, TableDefinition, SortDirection, PageRequest
Table/Application/Query/FetchTableRows, FetchTableRowsHandler
Table/Application/Port/TableDataSource
Table/Infrastructure/Doctrine/DoctrineTableDataSource
Table/Infrastructure/Array/ArrayTableDataSource
Table/UI/Builder/TextColumn            TextColumn::make('email')->toDefinition()
Table/UI/Live/TableComponent
```

## Builders and definitions

```php
// UI: fluent, mutable, subclassable
$column = TextColumn::make('email')->sortable();

// Domain: immutable result
$definition = $column->toDefinition(); // final readonly ColumnDefinition
```

Definitions may hold closures for lazy values. The `ValueEvaluator` port (Shared) resolves them, by parameter type then by name. An unresolvable parameter throws.

A definition holding a closure is only shallowly immutable: the closure can capture mutable objects. Stored closures must be `static` where practical, and must not mutate captured state. Nothing enforces this yet.

PHP 8.4 has no `clone with`, so definitions that need variants provide explicit `withX()` methods.

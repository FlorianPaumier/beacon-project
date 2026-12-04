# Glossary: Laravel and Filament to Symfony and Beacon

## Framework

| Laravel / Filament | Symfony / Beacon |
|---|---|
| Service container, `app()` | Constructor injection |
| Service provider | `AbstractBundle::configure()` and `loadExtension()`, `config/services/<context>.php` |
| Facade | Injected service |
| `config/*.php` | Bundle configuration tree |
| Route facade | Route attributes and a route loader driven by definitions |
| Middleware | Firewall, kernel event subscribers |
| Eloquent model | Doctrine entity |
| Eloquent query builder | Doctrine repository or `QueryBuilder`, behind a port |
| Eloquent relation | Doctrine association |
| Eloquent global scope | Scoped query in `RecordStore`; Doctrine filter |
| Migration | Doctrine Migrations |
| Model factory | Foundry factory |
| Policy, Gate | Voter, behind `Authorizer` |
| Validation rules | Validator constraints |
| Job, queue | Messenger message and handler |
| Event, listener | EventDispatcher event, subscriber |
| Notification, broadcast | Notifier, Mercure |
| Storage disk | Flysystem or local adapter behind `FileStorage` |
| `__()` | Translator; `Label` value object in Domain |
| Session flash | Session flash bag |
| Artisan command | Console command |
| `make:` generators | MakerBundle `make:beacon:*` |
| Vite | AssetMapper, with TypeScript compiled in the bundle (proposed) |
| Composer package discovery | Symfony Flex recipe |

## Frontend

| Laravel / Filament | Symfony / Beacon |
|---|---|
| Livewire component | LiveComponent |
| Public property | `#[LiveProp]` |
| Public method called from the view | `#[LiveAction]` |
| `wire:model` | `data-model` |
| `wire:navigate` | Turbo Drive |
| Alpine.js component | Stimulus controller in TypeScript |
| Blade view | Twig template |
| Blade component | Twig component |
| `fi-` CSS classes | `bk-` CSS classes |

## Filament concepts

| Filament | Beacon |
|---|---|
| Panel provider | Panel configuration |
| Resource | Resource |
| Schema | Schema |
| Component | Builder (UI) plus definition (Domain) |
| Utility injection | `ValueEvaluator` |
| Action | Action definition plus execution use case |
| Infolist | Infolist |
| Widget | Widget |
| Plugin | Bundle or tagged service extending a panel |

## Concepts added by context pages

| Filament | Beacon |
|---|---|
| `$get`, `$set` | `StateReader`, `StateWriter` |
| State casts | Data transformers |
| `live()` | `data-model` modifiers |
| `visibleJs()` | `ClientCondition` |
| `FilamentColor`, `FilamentIcon` | `ColorRegistry`, `IconRegistry` |
| Macros, `configureUsing()` | Builder subclasses; tagged configurators (deferred) |
| Builder field | `BlockList` |
| Mounted actions | Action stack held as a `LiveProp` |
| Bulk action | `BulkActionDefinition` with `SelectionResolver` |
| Notification action | `NotificationLink` |
| Importer, exporter | Transfer contracts |
| Signed route | `UriSigner`, in addition to authorization |
| `fi-` context prefixes | `bk-` equivalents |

## Testing

| Laravel / Filament | Symfony / Beacon |
|---|---|
| Pest, PHPUnit | PHPUnit with ParaTest |
| Livewire test helpers | LiveComponent test helper |
| Database refresh trait | DAMA DoctrineTestBundle |
| Browser tests | Panther |

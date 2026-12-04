# Infolist generators and test helpers

Context: Infolist · Phase: 5 · Status: planned

## Filament concept

Commands generate custom entry classes and whole infolists from a model. Testing macros drive actions placed inside entries.
Sources: `display/infolists-cli-testing.md`.

## Laravel mechanics

Artisan commands write a class and Blade stub. Panel generators read database column types to choose entries. Test macros are mixed into the Livewire test object.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | none | Nothing to model |
| Application | none | Nothing to run |
| Infrastructure | none | Makers live in other contexts |
| UI | `make:beacon:entry` | Entry class and Twig template; owned by Resource, which holds makers |
| UI | Infolist generation | Part of Resource makers, from Doctrine metadata |
| UI | Entry action assertions | Public helpers in the Testing context |

This page records requirements for those contexts. Infolist itself will add no generator or test class.

## Usage

```console
bin/console make:beacon:entry AudioEntry
```

Proposed test style, with names owned by Testing:

```php
$this->infolist($component, 'product')
    ->assertActionVisible('name', 'regenerate')
    ->callAction('name', 'regenerate');
```

## Generation rules to keep

| Field | Entry |
|---|---|
| Identifier, JSON, token and password fields | Skipped |
| To-one association | `TextEntry` on a title field, chosen explicitly |
| Boolean | `IconEntry` with `boolean()` |
| Image-like names | `ImageEntry` |
| Enum | Badge |
| Date and time types | Matching date format |
| Numbers | `numeric()`, or `money()` for price-like names with an explicit currency |
| Nullable | Placeholder |
| Long text | Full width |

## Differences and gaps

- Skip lists must also cover secrets such as password hashes and recovery codes; generated output needs review.
- Soft delete visibility rules wait for a soft delete convention.
- The legacy infolist-named test macros are dropped in favour of one action testing style for all schemas.
- MakerBundle is optional (`suggest`).
- The test helper API depends on the LiveComponent test helper and is unverified.
- A view-only entity page needs no entry-specific test support beyond HTML assertions.

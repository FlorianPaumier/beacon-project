# Generators

Context: Form · Phase: 5 · Status: planned

## Filament concept
Commands generate custom fields, form classes (optionally from a model), interactive form components and rich editor blocks. Sources: `forms/forms-commands.md`.

## Laravel mechanics
Artisan commands write PHP classes and Blade views. With a model, fields are guessed from database columns and names. The service provider also registers assets, test macros and faker methods.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Application | `DescribeEntityFields` | Turns metadata into a proposed field list |
| Application | `EntityFieldMetadata` (**proposed port**) | Names, types, nullability, associations |
| Infrastructure | `Doctrine\DoctrineFieldMetadata` | Reads Doctrine class metadata |
| UI (console) | `MakeFieldCommand` | `make:beacon:field` |
| UI (console) | `MakeFormCommand` | `make:beacon:form`, optionally from an entity |
| Wiring | `config/services/form.php` | Services, compiler tags, theme registration |

The generators will be available only when MakerBundle is installed.

### Mapping from entity metadata
| Doctrine type | Field |
|---|---|
| `boolean` | `Toggle` |
| date, time, datetime | Matching picker |
| `text` | `Textarea` |
| enum | `Select`; labels left to be written |
| to-one association | `Select` with `optionLabel()` left to be written |
| other scalar | `TextInput`, with length and required rules |

Generated option fields will not guess a title property. The generated code will contain a placeholder that throws until the author writes the label, and every query will carry a limit. Identifiers and timestamps will be skipped, and unsupported properties listed.

## Usage
```bash
bin/console make:beacon:field Rating
bin/console make:beacon:form ProductForm --entity=Product
```

```php
Select::make('category')
    ->entity(Category::class)
    ->optionLabel(fn (Category $category): string => throw new \LogicException('Write the category label.'))
    ->limit(25);
```

## Differences and gaps
- Guessing input kinds from property names (email, password, phone, URL, image) will only be a suggestion in a comment; no password or upload field will be enabled by guess.
- The generator for a standalone interactive form component is deferred; pages belong to Panel and Resource, and the roadmap places makers with Resource. Confirm which context owns form makers.
- Custom editor block generators are deferred with the [editors](editors.md).
- Test helpers (`fillForm`, form assertions, field action assertions) belong to Testing, built on the LiveComponent test helper.
- Icon alias registries are dropped; icons are configured through Shared.

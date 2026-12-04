# Block builder

Context: Form · Phase: deferred · Status: deferred

## Filament concept
A repeater of typed blocks: each row has a type and its data, chosen from a picker, with optional previews. Sources: `forms/builder.md`, `forms/repeater-builder.md`.

## Laravel mechanics
State is a JSON column of `type` and `data` pairs. Each block has its own child schema; Alpine drives the picker and Livewire actions edit rows.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `BlockBuilderDefinition`, `BlockDefinition` | Allowed block types, per-type limits |
| Domain | `BlockItem` | Identifier, type, data |
| Application | `ChangeBlockItems` | Add, remove, move with type checks |
| UI | `Builder\BlockList`, `Builder\Block` | Fluent builders |
| UI | `FormType\BlockListType` | One sub-form per row, chosen by type |
| UI | Stimulus `bk-block-picker` | Search and keyboard use |

The name `BlockList` avoids confusion with the fluent builders in `UI/Builder`. It is a proposal.

### Intended rules
- Data will be stored as JSON through a Doctrine JSON column.
- The type of each submitted row will be checked on the server against the allowed list, including per-type limits. Hiding a block in the picker is not authorization.
- Unknown types in stored data will be preserved and reported, not silently dropped (Filament filters them out).
- Row identity, limits, accessibility and the row ceiling will follow the [repeater](repeater.md).

## Usage
```php
BlockList::make('content')->blocks([
    Block::make('heading')->label('Heading')->schema([
        TextInput::make('text')->required(),
    ])->maxItems(3),
    Block::make('quote')->label('Quote')->schema([
        Textarea::make('body'),
    ]),
])->minItems(1);
```

```twig
{% for item in content %}
    {% include 'blocks/' ~ item.type ~ '.html.twig' with item.data only %}
{% endfor %}
```
Only include templates for types in a known list.

## Differences and gaps
- Deferred: it depends on the repeater spike and on changing a sub-form by submitted type, which is unverified with `LiveCollectionType`.
- Previews, preview editing in a modal, grouped multi-column picker and block icons are deferred with it.
- Nested use inside a repeater is excluded with nested repeaters.

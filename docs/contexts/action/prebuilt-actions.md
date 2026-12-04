# Prebuilt actions

Context: Action · Phase: 4 · Status: planned

## Filament concept
Ready-made create, edit, view, delete, force delete, restore, replicate and relation actions, with labels, icons, modals and notifications preset, plus bulk variants. Source: `actions/prebuilt-actions.md`.

## Laravel mechanics
Each subclass configures itself in `setUp()` and works directly on Eloquent models and relations. Resource pages and relation managers supply the record, model, schema and policy checks. Soft deletion is detected on the model.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `RecordOperation` | Enum: create, update, delete, force delete, restore, replicate |
| Domain | `ReplicationRules` | Excluded properties |
| Application | `PerformRecordOperationHandler` | Default handler for the actions below |
| Application | `Port\RecordMutator` (proposed) | Apply an operation; report whether a record is trashed. Implemented by Resource over `RecordStore` |
| Application | `Port\ActionRecordResolver` (proposed) | Reload the target, including trashed ones where the operation needs it |
| UI | `Builder\CreateAction`, `EditAction`, `ViewAction`, `DeleteAction`, `ForceDeleteAction`, `RestoreAction`, `ReplicateAction` | Preset builders |
| UI | `Builder\DeleteBulkAction`, `ForceDeleteBulkAction`, `RestoreBulkAction` | Preset bulk builders |

### Presets
| Builder | Default name | Colour | Modal | Ability | Extras |
|---|---|---|---|---|---|
| `CreateAction` | `create` | primary | form | `Create`, on the class | `createAnother`, `preserveFormDataWhenCreatingAnother` |
| `EditAction` | `edit` | primary | filled form | `Update` | `mutateRecordDataUsing` |
| `ViewAction` | `view` | gray | read-only, close only | `View` | `mutateRecordDataUsing` |
| `DeleteAction` | `delete` | danger | confirmation | `Delete` | key binding `mod+d`; hidden when trashed |
| `ForceDeleteAction` | `forceDelete` | danger | confirmation | `ForceDelete` | only when trashed |
| `RestoreAction` | `restore` | gray | confirmation | `Restore` | only when trashed |
| `ReplicateAction` | `replicate` | default | optional form | `Replicate` | `excludeAttributes`, `beforeReplicaSaved` |

Each preset will declare its ability itself, so the compile rule is met. All accept `using()` to replace the default operation. Abilities are cases of Shared's `RecordAbility`. Bulk presets declare `DeleteAny`, `ForceDeleteAny` or `RestoreAny`, plus the matching per-record case. Presets belong to Action, wherever they are used.

## Usage
```php
EditAction::make()
    ->schema([TextInput::make('title')->required()]);

DeleteAction::make()
    ->before(function (Post $record, ActionRun $run): void {
        if ($record->isLocked()) {
            $run->cancel();
        }
    });

ReplicateAction::make()->excludeAttributes(['slug']);
```

## Differences and gaps
| Topic | Beacon |
|---|---|
| Authorization supplied by the host | Declared by the preset and checked on every call |
| Direct model calls | Through `RecordMutator` |
| Mass fill of submitted data | Form data mapping onto the entity; only declared fields are written |
| Copying all attributes on replicate | Needs explicit Doctrine handling of identifiers and associations |
| Soft delete | Optional package (`stof/doctrine-extensions-bundle`); restore and force delete are hidden without it |
| Translatable content drivers | Dropped |
| Icon alias overrides | Override through bundle configuration; mechanism belongs to Shared icons |

### Relation actions: deferred
`AttachAction`, `AssociateAction`, `DetachAction`, `DissociateAction` and their bulk forms are deferred with relation managers (after v0.2). They will need:
- a record picker with explicit labels. It is a Form field (`OptionsProvider`), so the host context must build it: Action cannot use Form;
- a scoped query for candidates, rechecked on submit, since a submitted key is untrusted;
- authorization on both the owner and the related record;
- a relation port, and Doctrine adders and removers.

### Other points
- `using()` replaces the whole operation, so authorization stays in the pipeline, not in the operation.
- "Create another" reruns the full pipeline each time.
- Import and export actions belong to [Transfer](../transfer/index.md).
- Whether a trashed record can be found by a scoped resolver depends on the Doctrine filter setup (unverified).

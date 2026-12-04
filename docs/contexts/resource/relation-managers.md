# Relation managers

Context: Resource · Phase: deferred · Status: deferred

## Filament concept

A table of related records inside a record's edit or view page, or on its own page, with create, edit, attach, detach, associate and dissociate operations. Source: `panels/relation-managers.md`.

## Laravel mechanics

A Livewire component bound to an Eloquent relationship method on the owner record, optionally reusing another resource. The owner model is restored by Livewire without resource scopes. Managers are read-only on view pages by default.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `RelationDefinition`, `RelationGroupDefinition` | Association name, kind, labels, read-only rule |
| Domain | `RelationAbility` | `Attach`, `Detach`, `Associate`, `Dissociate` beside resource abilities |
| Application | `AttachRelated`, `DetachRelated`, `ListRelated` | Authorize owner and related record, then persist |
| Infrastructure | `DoctrineRelationStore` | Uses association metadata, adders and removers |
| UI | `AbstractRelationManager`, `Builder/Relation` | Host class and builder |
| UI | `Live/RelationManagerComponent` | Table scoped to the owner |

A `RelationStore` port may be needed, or `RecordStore` may grow; undecided.

## Usage

```php
final class LessonsRelationManager extends AbstractRelationManager
{
    public function configure(): Relation
    {
        return Relation::make('lessons')->resource(LessonResource::class)->recordTitle('title');
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')]);
    }
}
```

```twig
<twig:Beacon:Resource:RelationManager relation="lessons" :ownerId="ownerId" />
```

## Rules

- The owner is reloaded through the owner resource's scope and checked on every request.
- Related records are restricted to the association and also to the related resource's scope. Reusing a resource always applies its scope.
- Attach and associate candidates come from a bounded, scoped `OptionsProvider` with an explicit label.
- A submitted candidate identifier is checked against that provider again.
- On view pages the manager is read-only unless the resource says otherwise, and read-only is enforced on the server.
- Detaching, dissociating and deleting are distinct operations with distinct abilities.

## Doctrine concerns

Owning and inverse sides must both be updated. `orphanRemoval` is used only where the mapping intends deletion. Many-to-many with extra columns is modelled as an entity.

## Differences and gaps

- Deferred beyond v0.1, though it is a frequent need; reconsider its priority after Phase 4.
- Standalone related-record pages, grouped tabs, badges and lazy loading come with or after the base feature.
- Polymorphic relations have no direct Doctrine equivalent.
- Whether a relation table can be a second live component beside the form depends on the spike.
- Until then, hosts can use a repeater in the form for small collections.

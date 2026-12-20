# Makers and commands

Context: Resource · Phase: 4 · Status: basic resource, panel and page makers available

## Filament concept

Generator commands scaffold panels, resources, pages, relation managers, clusters, themes and users. Maintenance commands publish assets, cache components and report versions. Source: `panels/artisan-commands.md`.

## Laravel mechanics

Artisan commands with interactive prompts and publishable stubs. A resource generator can derive fields from database columns. Deploy commands copy assets and cache discovery.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `GuessedField` | Field and column suggestion for a property |
| Application | `InspectEntity` | Use case reading an entity description through the proposed `EntityInspector` port |
| Infrastructure | `DoctrineEntityInspector` | Reads Doctrine metadata |
| UI | `Maker/MakeResource`, `MakeResourcePage`, `MakePanelPage`, `MakeResourceVoter` | MakerBundle makers |

MakerBundle is optional (`suggest`); the makers are registered only when it is installed.

## Usage

Run `php bin/console make:beacon:resource Customer` to create `config/beacon/customer.php`. See the [integration guide](../../integration.md#generate-a-resource).

Run `php bin/console make:beacon:panel Staff` and `php bin/console make:beacon:page Settings` to [generate a panel and page](../../integration.md#generate-a-panel-and-page).

## Planned commands and options

```bash
php bin/console make:beacon:resource Customer --generate --view
php bin/console make:beacon:voter Customer
```

## Generator rules

- A generated resource includes table columns as well as form fields, so the list is not empty.
- The menu entry appears through the resource's definition; no extra file to edit.
- Namespaces follow the target directory and MakerBundle's root namespace; nothing assumes `App\`.
- Associations become relation fields with an explicit label field, asked for if unknown. Enums become enum fields.
- Properties that look secret (password, token, secret, key) are left out.
- A voter is generated beside the resource and denies everything until edited.
- Existing files are not overwritten without a flag.

## Command mapping

| Filament command | Beacon |
|---|---|
| Resource, page | `make:beacon:resource`, `make:beacon:page` |
| Panel | `make:beacon:panel` |
| Relation manager, cluster | Deferred with the feature |
| Theme | Recipe in [theming](../panel/theming.md) |
| User | Use Symfony's `make:user` and a host command |
| Publish assets | `asset-map:compile` |
| Cache and clear components | Not needed; `cache:clear` |
| Install | Symfony Flex recipe (proposed) |
| Version report | `bin/console about` section (unverified) |
| Translation check | `debug:translation` |
| Security check | `beacon:panel:check`, see [routing](../panel/routing-and-security.md) |

Makers for fields, columns, widgets, exporters and importers belong to their contexts.

## Differences and gaps

- No simple, nested, cluster or soft-delete flags until those features exist.
- Migrations and factories stay with Doctrine and Foundry makers.
- Stub publishing is replaced by overriding maker templates, if supported cleanly (unverified).
- Generators need tests that compile the output in a temporary project.
- `EntityInspector` is a new port, needed because Application cannot use Doctrine.
- Panel generation by a Resource maker is acceptable under the context graph, since Resource may use Panel.

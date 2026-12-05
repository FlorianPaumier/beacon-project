# Installation and tooling

Context: Shared · Phase: 1 · Status: built (0.3)

## Filament concept
Install packages, run one installer, adjust one config file, generate classes with commands, and build and test a monorepo of split packages. Sources: `core/installation.md`, `core/config-reference.md`, `core/support-commands.md`, `core/stubs-and-generators.md`, `core/monorepo-and-build.md`, `core/ai-integration.md`.

## Laravel mechanics
A service provider registers commands and publishes `config/filament.php`. `filament:install` copies stubs and edits Composer scripts and `.gitignore`. Generators build classes with `nette/php-generator`. The repository uses a monorepo builder, Pest, Pint, Rector, Larastan and GitHub Actions. Laravel Boost ships an agent skill.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Wiring | `BeaconAdminBundle` | Configuration tree and extension loading |
| Wiring | `config/services/<context>.php` | Service definitions and port bindings per context |

Shared adds no class for this page. Wiring is allowed to use every context.

Built: `config/services/shared.php`, `panel.php` and `schema.php`. Each returns a closure `(ContainerConfigurator, ContainerBuilder, array $settings)`; `BeaconAdminBundle::loadExtension()` validates the configuration, builds `$settings` and calls the files in turn. A context adds its own file to the list in the bundle class. The `config/` folder ships with the package.

### Requirements
PHP 8.4 or later with `ext-intl`, Symfony 7.4 or 8, Doctrine ORM 3.6, Twig. Packages and tiers are listed in [dependencies](../../dependencies.md); `composer.json` holds only what theming uses.

### Installation (proposed)
1. `composer require devgeek/beacon-admin`
2. A Flex recipe registers the bundle and copies a default `config/packages/beacon_admin.yaml`. The recipe is written in `recipe/devgeek/beacon-admin/0.3/` but not published; it adds no routes, since no page exists yet.
3. Enable AssetMapper and StimulusBundle, then import the styles.

Existing 1.x releases on Packagist would rank above `0.1.0`; resolve this before publishing.

### Configuration
| Filament key | Beacon |
|---|---|
| `broadcasting.echo` | Mercure bundle configuration; optional |
| (polling) | `realtime.polling_interval`, default 30 s, `null` disables (not built, phase 5) |
| `default_filesystem_disk` | Form: storage adapter setting |
| `temporary_file_url_expiry_minutes` | Form |
| `assets_path` | Dropped: AssetMapper |
| `cache_store`, `cache_path` | Symfony cache pools and cache directory |
| `livewire_loading_delay` | Per-element loading delay in templates |
| `file_generation.flags` | Dropped: no older generator output to preserve |
| `system_route_prefix` | Panel route prefix; Transfer downloads |
| (new) | `colors`, `icons`, `closure_services` (injectable services for [evaluation](value-evaluation.md)), `images`, `toasts.max`, `theme.default` and `theme.stylesheets` |

### Commands
| Filament | Beacon |
|---|---|
| install, upgrade | Flex recipe; dropped |
| assets | `asset-map:compile` |
| optimize and clear | `cache:warmup`, `cache:clear` |
| about | `debug:config beacon_admin` |
| check translations | `debug:translation` |
| open an issue | Dropped |
| `make:filament-*` | `make:beacon:*` MakerBundle commands, owned by Resource and the context concerned |
| create user | The host owns its user class; Auth decides |

### Generated code
The `make:beacon:*` commands are later, with Resource (phase 4) and each context's first generated class; none exists. Makers will use MakerBundle's generator and templates, not static stubs copied over host files. A maker must never overwrite an existing file silently. Generator replacement hooks are deferred.

### Repository tooling
One bundle, split later. `make check` runs the quality gate: tests (ParaTest), PHPStan, Mago, PHP CS Fixer (not on PHP 8.6) and Deptrac. Rector, Twig CS Fixer and Panther browser tests are planned, not part of it. CI covers PHP 8.4, 8.5 and 8.6. Monorepo splitting, translation tooling, a demo playground and an issue template repository are deferred.

## Usage

```yaml
# config/packages/beacon_admin.yaml
beacon_admin:
    colors: { primary: '#6366f1' }
    closure_services: [App\Billing\TaxCalculator]
    theme: { default: dark }
```

```bash
php bin/console debug:config beacon_admin
php bin/console asset-map:compile
```

## Differences and gaps
- There is no installer that rewrites host files.
- Using components without a panel will work by design (one bundle), but unused features are not removable until the bundle is split. Optional features are guarded when their packages are absent.
- Module support needs nothing special: an application module is a bundle or a set of tagged services (Panel plugins).
- **AI tooling** is dropped for now: Filament's skill and its paid planning product are tied to its own framework. An agent guide for Beacon can be written once an API exists.
- Local PHP tuning advice and Filament's support policy are not carried over. Beacon needs its own release and security policy; none is written.
- Configuration keys for contexts not built yet (`realtime`, storage, panel prefixes) are proposals.

## Built in 0.3
- The bundle configuration tree (`images`, `toasts`, `icons`, `colors`, `closure_services`, `theme`), validated when the container compiles; `debug:config beacon_admin` works through the standard bundle extension. One services file per context in `config/services/`.
- The unpublished Flex recipe (`recipe/devgeek/beacon-admin/0.3/`): its manifest registers the bundle and copies a default configuration file. `RecipeTest` checks the manifest, the copied file and that every option it mentions is a known key.
- `make check`: ParaTest, PHPStan, Mago, PHP CS Fixer (not on PHP 8.6), Deptrac and the committed-assets check, on PHP 8.4, 8.5 and 8.6 in Docker; CI runs the same matrix with a final gate job.

### Not built
| Item | Phase | Reason |
|---|---|---|
| Publishing the recipe, and the Packagist 1.x ranking question | 4 | Done when the package is tagged for use with the panel (`v0.5.0`); the recipe adds no routes until a page exists |
| `make:beacon:*` commands | 4 | Resource owns the first generated class; each later context adds its own |
| `realtime.polling_interval`, Mercure configuration | 5 | `RealtimePublisher` arrives with real-time notifications |
| Form storage settings (`default_filesystem_disk`, temporary URL expiry) | 2 | Owned by Form's upload work |
| Rector, Twig CS Fixer, Panther browser tests in the gate | 4 | Panther needs the application shell; the others have no phase-1 need |
| Monorepo split, translation tooling, demo playground, issue template repository, an agent guide, a release and security policy | deferred | No owner before 1.0 |

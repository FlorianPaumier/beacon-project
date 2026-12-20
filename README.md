# Beacon Admin

![A lighthouse on a rocky coast at dusk](docs/images/hero.webp)

**Admin panel components for Symfony**, bringing the developer experience of fluent, server-driven admin builders to Symfony UX.

[![CI](https://github.com/FlorianPaumier/beacon-project/actions/workflows/ci.yml/badge.svg)](https://github.com/FlorianPaumier/beacon-project/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/php-8.4%20%7C%208.5%20%7C%208.6-777bb4.svg)](composer.json)
[![Symfony](https://img.shields.io/badge/symfony-7.4%20%7C%208-000000.svg)](composer.json)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

> **Early development.** The working tree includes panels, resources, forms, tables and optional extensions. Expect breaking changes before 1.0.

## Try the reference application

Run `sh sandbox/bin/start` and open [Beacon Supply](http://127.0.0.1:8196/login). See the [sandbox guide](sandbox/README.md) for demo accounts, ExFAT setup and browser tests.

## What works today

[Evaluation guide](docs/releases/0.49.0.md) · [Validation report](docs/releases/0.52.0.md) · [0.9.0 baseline](docs/releases/0.9.0.md) · [Roadmap to 1.0](docs/roadmap.md)

[Set up an admin panel](docs/integration.md) with scoped CRUD, search, dashboard widgets, account screens, transfers and an inbox.

- A base stylesheet with `bk-` component classes
- Light, dark and Monokai themes, plus your own
- One setting, `beacon_admin.theme`, and one Twig include
- Twig components such as `<twig:BeaconAdmin:Button>`, and live Modal, Tabs and Toasts

## Installation

PHP 8.4+ and Symfony 7.4 or 8, with AssetMapper and Twig. For this unreleased checkout, run these commands from a sibling Symfony application. Composer links the local bundle, including uncommitted changes.

```bash
composer config repositories.beacon path ../beacon-project
composer require 'devgeek/beacon-admin:*@dev'
```

Without Symfony Flex recipes, register the bundle yourself:

```php
// config/bundles.php
Devgeek\BeaconAdmin\BeaconAdminBundle::class => ['all' => true],
```

## Theming

```twig
{# in <head> #}
{% include '@BeaconAdmin/theme/stylesheets.html.twig' %}

{# on the body #}
<body class="bk" data-bk-theme="{{ beacon_theme.default }}">
    <button type="button" class="bk-btn">Save changes</button>
</body>
```

The include loads **one CSS file** with both the shared component styles and the selected theme colours. Choose `light` (default), `dark` or `monokai` in configuration.

```yaml
# config/packages/beacon_admin.yaml
beacon_admin:
    theme:
        default: dark
```

A registered panel theme overrides the default for that panel. Extra panel stylesheets still load after the theme. For a custom layout, pass `bk_theme_name` to the include and use the same name for `data-bk-theme`.

To add your own theme:

1. Copy `vendor/devgeek/beacon-admin/assets/styles/themes/light.css` to `ocean-colors.css` in your project root.
2. Rename `light` to `ocean` in its selectors and remove the `:where(:root),` line. Change the colours.
3. Bundle the base with your colours during your asset build. Repeat after upgrading Beacon or editing the colours.

```sh
mkdir -p assets/styles/themes
cat vendor/devgeek/beacon-admin/assets/styles/base.css ocean-colors.css > assets/styles/themes/ocean.css
```

4. Register the complete stylesheet. Existing custom themes and remote URLs must also include the base styles.

```yaml
# config/packages/beacon_admin.yaml
beacon_admin:
    theme:
        default: ocean
        stylesheets:
            ocean: styles/themes/ocean.css
```

- Your themes are added to the built-in ones. Using a built-in name replaces that theme.
- Names use lowercase letters, digits, `-` and `_`.
- `default` must be a fixed value; `%env()%` is not supported.
- A mistyped path is not reported: the browser gets a 404. `php bin/console debug:asset-map` lists the valid paths.
- Keep text at a contrast of 4.5:1 or more.

Density and corners are attributes too: `data-bk-density="compact|comfortable"` and `data-bk-shape="square|round"`. Tailwind users can import `assets/styles/tailwind.css` for utilities such as `bg-bk-surface`.

## Components

```twig
<twig:BeaconAdmin:Section title="Team">
    <twig:BeaconAdmin:Badge color="success">Active</twig:BeaconAdmin:Badge>
    <twig:BeaconAdmin:Button color="danger" size="sm">Remove</twig:BeaconAdmin:Button>
</twig:BeaconAdmin:Section>
```

- Layout: `Shell` (block `sidebar`), `Sidebar`, `NavItem`, `Section`, `Grid`, `Collapse`
- Actions: `Button`, `Link`, `Menu`, `MenuItem`, `Popover`, `Pagination` (`url="/users?page={page}"`)
- Forms: `Field`, `Input`, `Textarea`, `Checkbox`, `Toggle`
- Data: `Table` (block `head`), `Stats`, `Stat`, `Badge`, `Avatar`, `Lamp`
- Feedback: `Callout`, `EmptyState`, `Spinner`, `Skeleton`, `Progress`, `Tooltip`

Colors are `primary`, `success`, `warning`, `danger`, `info` and `gray`; sizes are `sm` and `md`. An unknown value throws.

### Live components

They need [Symfony UX LiveComponent](https://symfony.com/bundles/ux-live-component/current/index.html). Import its route under your admin path, so the same firewall covers it:

```yaml
# config/routes/ux_live_component.yaml
live_component:
    resource: '@LiveComponentBundle/config/routes.php'
    prefix: /admin/_components
```

```twig
<twig:BeaconAdmin:Modal name="help" title="Help" label="Open help" template="admin/_help.html.twig" />

<twig:BeaconAdmin:Tabs :tabs="[
    {key: 'profile', label: 'Profile', template: 'admin/_profile.html.twig', context: {id: user.id}},
    {key: 'security', label: 'Security', template: 'admin/_security.html.twig'},
]" />

<twig:BeaconAdmin:Toasts :initial="[{message: 'Saved', color: 'success'}]" />
```

- Three toasts stay visible and the oldest drops first. Change the number with `beacon_admin.toasts.max` (at least 1).
- Content comes from a template, not from blocks: a live re-render loses blocks. `context` takes scalar values.
- Those templates are rendered again on later requests: check permissions inside them.
- Another live component adds a toast with `$this->emit('beacon:toast', ['message' => 'Saved'])`, and opens a modal with `beacon:modal:open` and its `name`.
- Anyone who can reach the route can send those events: never put trust in a toast.
- UX protects actions against cross-site requests with a request header, without tokens. Do not allow other origins through CORS.
- Enable the `modal` and `tabs` Stimulus controllers of `@devgeek/beacon-admin` in `assets/controllers.json` (Flex does it).

## Replacing images

The bundle ships default images. Templates read them from `beacon_images`:

```twig
<img src="{{ asset(beacon_images.logo) }}" alt="">
```

No Beacon component displays them yet.

To replace one, put a file with the same path and name under `assets/beacon/images/` in your application (AssetMapper must map `assets/`). In production, run `cache:clear` afterwards. A file with another name or extension is ignored.

| Key | File |
|---|---|
| `logo`, `logo_dark`, `favicon` | `logo.png`, `logo-dark.png`, `favicon.png` |
| `avatar`, `placeholder` | `avatar.webp`, `placeholder.webp` |
| `empty_default`, `empty_search`, `empty_notifications`, `empty_chart` | `empty/default.webp`, `empty/search.webp`, `empty/notifications.webp`, `empty/chart.webp` |
| `error_403`, `error_404`, `error_500` | `error/403.webp`, `error/404.webp`, `error/500.webp` |
| `login_light`, `login_dark`, `maintenance` | `login-light.webp`, `login-dark.webp`, `maintenance.webp` |

Or set any asset path or URL, which wins over the folder:

```yaml
# config/packages/beacon_admin.yaml
beacon_admin:
    images:
        logo: images/my-logo.png
```

Paths are not checked: a path the AssetMapper does not know (it must be under a mapped folder such as `assets/`) is sent to the browser unchanged and ends in a 404.

## Architecture

| Topic | Direction |
|---|---|
| API | Fluent PHP components: `TextInput::make('email')->required()` |
| Reactivity | Symfony UX LiveComponent, with Turbo |
| Forms | Components built on Symfony Form and Validator |
| Frontend | Twig, Stimulus controllers in TypeScript, plain CSS with optional Tailwind |
| Data | Host repositories, DBAL or array sources |
| Real time | Inbox polling and an optional host publisher |

## Roadmap

1. **0.4.0** verifies the foundation, including the compiled Stimulus assets and the architecture gate.
2. **0.5.0** completes Shared, Schema and the basic testing helpers.
3. **0.6.0** adds record actions, form modals, notifications, repeaters and private upload staging.
4. **0.7.0** adds bounded tables and read-only infolists.
5. **0.8.0** adds panels, resources and dashboard widgets.
6. **0.9.0** adds account screens, transfer runs, an inbox, plugins and host test helpers.

See the [integration guide](docs/integration.md) for host application setup.

Details: [roadmap](docs/roadmap.md), [design documentation](docs/README.md), [feasibility report](docs/feasibility-report.md) and [dependency list](docs/dependencies.md).

## Developing

You need Docker and Make.

```bash
git clone https://github.com/FlorianPaumier/beacon-project.git
cd beacon-project
make check
```

| Command | Does |
|---|---|
| `make test` | ParaTest on PHP 8.4, 8.5 and 8.6 |
| `make check` | Tests, PHPStan, Mago, code style and Deptrac |
| `make push` | Pushes only a clean tree that passes `check` |
| `make mercure` | Starts a Mercure hub on `127.0.0.1:3000` |
| `make help` | Lists every command |

## Contributing

Help is welcome. Start with the [contributing guide](CONTRIBUTING.md), which explains how the project grows one context at a time, and the [architecture rules](RULE.md).

## Security

See the [security policy](SECURITY.md).

## License

[MIT](LICENSE).

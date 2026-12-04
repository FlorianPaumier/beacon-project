# Beacon Admin

**Admin panel components for Symfony**, bringing the developer experience of fluent, server-driven admin builders to Symfony UX.

[![CI](https://github.com/FlorianPaumier/beacon-project/actions/workflows/ci.yml/badge.svg)](https://github.com/FlorianPaumier/beacon-project/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/php-8.4%20%7C%208.5%20%7C%208.6-777bb4.svg)](composer.json)
[![Symfony](https://img.shields.io/badge/symfony-7.4%20%7C%208-000000.svg)](composer.json)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

> **Early development.** The first feature, theming, works. Panels, resources, forms and tables do not exist yet. Expect breaking changes before 1.0.

## What works today

- A base stylesheet with `bk-` component classes
- Light, dark and Monokai themes, plus your own
- One setting, `beacon_admin.theme`, and one Twig include

## Installation

PHP 8.4+ and Symfony 7.4 or 8, with AssetMapper and Twig. There is no release yet, so install from the repository:

```bash
composer config repositories.beacon vcs https://github.com/FlorianPaumier/beacon-project
```

```bash
composer require devgeek/beacon-admin:0.1.x-dev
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

Nothing else is needed for the built-in themes. To add your own:

1. Copy `vendor/devgeek/beacon-admin/assets/styles/themes/light.css` to `assets/styles/themes/ocean.css`.
2. Rename `light` to `ocean` in its selectors and remove the `:where(:root),` line. Change the colors.
3. Register it:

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

## Where this is going

| Topic | Direction |
|---|---|
| API | Fluent PHP components: `TextInput::make('email')->required()` |
| Reactivity | Symfony UX LiveComponent, with Turbo |
| Forms | Components built on Symfony Form and Validator (proposed) |
| Frontend | Twig, Stimulus controllers in TypeScript, plain CSS with optional Tailwind |
| Data | Doctrine ORM |
| Real time | Mercure when available, polling otherwise |

The API row shows the intended style. It does not exist yet.

## Roadmap

1. **Spike**: repeater, dependent select, modal action in a row, file upload, TypeScript build.
2. **v0.1**: styled component set (layout, core fields, basic table, buttons, badges, modal).
3. **Later**: resources and panel, authorization, relation managers, then import and export, multi-factor authentication and tenancy.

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
| `make check` | Tests, PHPStan, Mago and code style |
| `make push` | Pushes only a clean tree that passes `check` |
| `make mercure` | Starts a Mercure hub on `127.0.0.1:3000` |
| `make help` | Lists every command |

## Contributing

Help is welcome. Start with the [contributing guide](CONTRIBUTING.md), which explains how the project grows one context at a time, and the [architecture rules](RULE.md).

## Security

See the [security policy](SECURITY.md).

## License

[MIT](LICENSE).

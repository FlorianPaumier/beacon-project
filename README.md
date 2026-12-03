# Beacon Admin

**Admin panel components for Symfony**, bringing the developer experience of fluent, server-driven admin builders to Symfony UX.

[![CI](https://github.com/FlorianPaumier/beacon-project/actions/workflows/ci.yml/badge.svg)](https://github.com/FlorianPaumier/beacon-project/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/php-8.4%20%7C%208.5%20%7C%208.6-777bb4.svg)](composer.json)
[![Symfony](https://img.shields.io/badge/symfony-7.4%20%7C%208-000000.svg)](composer.json)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

> **Rewrite in progress.** `main` holds the skeleton of a new Beacon Admin. It has no usable features yet.
> The `1.x` releases are the previous implementation, with a different API. There is no upgrade path from them.

## Where this is going

| Topic | Direction |
|---|---|
| API | Fluent PHP components: `TextInput::make('email')->required()` |
| Reactivity | Symfony UX LiveComponent, with Turbo |
| Forms | Components built on Symfony Form and Validator (proposed) |
| Frontend | Twig, Stimulus controllers in TypeScript, Tailwind CSS |
| Data | Doctrine ORM |
| Real time | Mercure when available, polling otherwise |

The code sample shows the intended API. It does not exist yet.

## Roadmap

1. **Spike**: repeater, dependent select, modal action in a row, file upload, TypeScript build.
2. **v0.1**: styled component set (layout, core fields, basic table, buttons, badges, modal).
3. **Later**: resources and panel, authorization, relation managers, then import and export, multi-factor authentication and tenancy.

See the [feasibility report](docs/feasibility-report.md) and the [dependency list](docs/dependencies.md).

## Requirements

PHP 8.4+ and Symfony 7.4 or 8.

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

Read the [contributing guide](CONTRIBUTING.md) and the [architecture rules](RULE.md).

## Security

Please do not report vulnerabilities in a public issue. Use [GitHub private vulnerability reporting](https://github.com/FlorianPaumier/beacon-project/security/advisories/new).

## License

[MIT](LICENSE).

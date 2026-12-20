# Contributing to Beacon Admin

Beacon Admin is being rewritten. Open an issue before starting anything large.

## Setup

You need Docker and Make. PHP and Composer run inside the containers.

```bash
git clone https://github.com/FlorianPaumier/beacon-project.git
cd beacon-project
make check
```

The repository is mounted read-only in the containers, so tools there cannot rewrite your files.

## Checks

| Command | Tool |
|---|---|
| `make test` | ParaTest |
| `make stan` | PHPStan, level 6 |
| `make mago` | Mago linter and strict analyzer |
| `make cs` | PHP CS Fixer (PHP 8.4 and 8.5) |
| `make assets` | Compiles `assets/src/` into `assets/dist/`; commit both |
| `make deptrac` | Layer and context dependency rules |
| `make check` | All of the above |

If a Docker build fails with an `xattr ._...` error on macOS, run `dot_clean -m docker`.

## How the project grows

Beacon is built one bounded context at a time, in the order of the [roadmap](docs/roadmap.md). Nothing has to exist before it is needed.

1. Pick an item and open an issue to agree on the scope.
2. Read the context's pages under [docs/contexts](docs/README.md). They are proposals: if the code ends up different, update the page in the same pull request.
3. Put code in `src/<Context>/{Domain,Application,Infrastructure,UI}`, creating only the folders you use. [RULE.md](RULE.md) says which context may use which.
4. Add a package to `composer.json` together with the code that needs it, from the [dependency list](docs/dependencies.md).
5. Styles go in `assets/styles`, use `--bk-*` variables and never hard-code a theme color.

A new built-in theme is a file in `assets/styles/themes/`, an entry in `BeaconAdminBundle::THEMES` and its name in `ThemeStylesheetTest`, which checks variables and contrast.

## Pull requests

1. Branch from `v0.1`.
2. Add tests for what you change.
3. Run `make push`.
4. Open a pull request against `v0.1`. History is linear: it is squashed or rebased.

Follow [RULE.md](RULE.md) for architecture, naming and commit messages.

## Releases

Pushing a `v*` tag runs the full CI matrix and then creates the GitHub release. A tag containing `-` (such as `v0.1.0-alpha1`) is marked as a pre-release.

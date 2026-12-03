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
| `make check` | All of the above |

If a Docker build fails with an `xattr ._...` error on macOS, run `dot_clean -m docker`.

## Pull requests

1. Branch from `main`.
2. Add tests for what you change.
3. Run `make push`.
4. Open a pull request against `main`. History is linear: it is squashed or rebased.

Follow [RULE.md](RULE.md) for architecture, naming and commit messages.

## Releases

Pushing a `v*` tag runs the full CI matrix and then creates the GitHub release. A tag containing `-` (such as `v0.1.0-alpha1`) is marked as a pre-release.

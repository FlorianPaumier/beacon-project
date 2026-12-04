# Upgrade tooling

Context: Panel · Phase: deferred · Status: dropped

## Filament concept

A development package migrates code from version 3 to version 4 with automated rewrite rules, a directory restructuring command and a written upgrade guide. Source: `core/upgrade-tooling.md`.

## Laravel mechanics

Rector rules rename Filament classes and methods and adjust signatures; an Artisan command moves resource files; a script checks PHP, Laravel and plugin compatibility.

## Beacon design

There is nothing to port: Beacon 0.1 has no earlier supported version to migrate from. The Filament rules concern Filament's own API. Tools for converting a Filament application to Beacon are not planned.

| Layer | Class | Role |
|---|---|---|
| UI | none | No upgrade command |
| Infrastructure | none | No rewrite rules |

## Usage

Nothing to use today. A later breaking release would follow normal Symfony practice:

```php
trigger_deprecation(
    'devgeek/beacon-admin',
    '0.3',
    'Method "%s" is deprecated, use "%s" instead.',
    $old,
    $new,
);
```

```bash
vendor/bin/rector process src
```

## Policy for later releases (proposed)

| Need | Approach |
|---|---|
| Removing an API | Deprecate first through `symfony/deprecation-contracts` |
| Mechanical renames | Optional Rector rule set shipped with the release |
| Behaviour changes | Written upgrade notes with the way to restore the old behaviour, where safe |
| Moved configuration | Clear error at container compile time |
| Template or CSS hook renames | Listed in upgrade notes |
| Route name changes | Listed in upgrade notes, since external links may depend on them |

## Lessons worth keeping

- Stable component keys and route names reduce upgrade cost.
- Changed defaults hurt most. Secure defaults, such as private files and denied access, should be chosen before the first release.
- Upgrade scripts rewrite files in place, so notes must tell users to commit first.
- Plugins need their own compatibility statement.

## Differences and gaps

- Version 3 compatibility checks, directory restructuring and Tailwind migration are dropped.
- Whether Beacon needs any note for users of earlier releases of this package is a release question: older tags exist on Packagist, as the feasibility report records. It is not a Panel feature.
- The policy above is a proposal and should move to a project-level document if accepted.

# Concept page template

Every page under `contexts/` except `index.md` follows this structure. One page covers one concept and may merge several Filament pages.

```markdown
# <Concept>

Context: <Context> · Phase: <0-5 or deferred> · Status: planned | spike | deferred | dropped

## Filament concept
Two or three lines. Sources: `folder/page.md`, `folder/other.md`.

## Laravel mechanics
What Filament relies on (Livewire, Eloquent, Blade, policies...).

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | ... | ... |
| Application | ... | use case or port |
| Infrastructure | ... | adapter |
| UI | ... | builder, Live or Twig component |

## Usage
PHP builder sample, plus Twig when relevant.

## Differences and gaps
Dropped or changed behaviour, security rules, unverified points.
```

## Rules for writers

- Follow [layers](architecture/layers.md) and [contexts](architecture/contexts.md). A class may only reference its own context or an allowed one.
- Namespace: `Devgeek\BeaconAdmin\<Context>\<Layer>\...`.
- Domain classes are `final readonly`. Fluent builders live in `UI/Builder`, are not final or readonly, and expose `make()` and `toDefinition()`.
- Reuse the port names in [ports](architecture/ports.md). Propose a new port only when none fits.
- Laravel, Eloquent and Livewire names belong in "Filament concept" and "Laravel mechanics" only.
- Nothing is implemented yet: write "will", never "does". Mark any third-party API you did not verify as unverified.
- Keep a page between about 40 and 150 lines.
- An `index.md` lists the context's responsibility, allowed dependencies, ports, and a table of its pages with phase and status.

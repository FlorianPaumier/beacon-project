# Dependency list (for review)

`composer.json` holds only what the code uses today. Add a package from this list together with the feature that needs it. Mark each row in the **OK?** column: `y`, `n` or `?`.

- **Tier:** `require` (every user gets it), `suggest` (optional, feature switches on when installed), `dev` (our tooling only).
- **Latest:** newest stable release reported by Packagist or npm on 2026-12-03. Nothing was resolved together, so compatibility is unproven until `composer update` runs.
- **Source:** `old` = in the previous `composer.json` / `package.json`, `new` = proposed from the Filament gap analysis (kept outside this repository).

## 1. Core (`require`)

| Package | Constraint | Latest | Why | Source | OK? |
|---|---|---|---|---|---|
| symfony/config, dependency-injection, http-kernel | ^7.4\|^8.0 | | Bundle basics (already present) | old | |
| symfony/framework-bundle, http-foundation | ^7.4\|^8.0 | | Controllers, request handling | old | |
| symfony/event-dispatcher, deprecation-contracts | ^7.4\|^8.0, ^3.0 | | Events, deprecations | old | |
| symfony/property-access, string, uid | ^7.4\|^8.0 | | Record values, naming, IDs | old | |
| symfony/form, validator | ^7.4\|^8.0 | | Forms | old | |
| symfony/security-bundle | ^7.4\|^8.0 | | Auth, voters | old | |
| symfony/translation, intl | ^7.4\|^8.0 | | i18n | old | |
| symfony/twig-bundle, twig-bridge | ^7.4\|^8.0 | | Templates | old | |
| twig/twig, extra-bundle, html-extra, intl-extra | ^3.23 | 3.31 | `html_classes`, money and date columns | old (intl-extra new) | |
| doctrine/orm | ^3.6 | 3.8.0 | ORM. Drops the old 2.20 support | old | |
| doctrine/dbal | ^4.4 | 4.6.0 | Drops the old 3.10 support | old | |
| doctrine/doctrine-bundle | ^3.2 | 3.4.2 | Integration | old | |
| symfony/doctrine-bridge | ^7.4\|^8.0 | | `EntityType`, `UniqueEntity` | old | |
| symfony/ux-twig-component | ^3.0 | 3.8.0 | UI components | old | y |
| symfony/ux-live-component | ^3.0 | 3.8.1 | Reactivity (Livewire role) | old | y |
| symfony/ux-turbo | ^3.0 | 3.8.0 | Frames and streams | old | y |
| symfony/stimulus-bundle | ^3.0 | 3.8.0 | JS controllers | old | |
| symfony/asset-mapper, asset | ^7.4\|^8.0 | 8.2.0 | Assets without Node (asset-mapper was `dev`) | old | |
| symfony/ux-icons | ^3.0 | 3.8.1 | Icon API | new | y |
| symfony/ux-autocomplete | ^3.0 | 3.8.0 | Relation select, tags (Tom Select) | new | y |
| symfony/html-sanitizer | ^7.4\|^8.0 | 8.2.0 | Rich text safety | new | |
| symfony/ux-pagination | ~3.8.0 | 3.8.0 | Pagination. **Experimental**, keep behind our own interface | new | y |

## 2. Optional features (`suggest`, also in `require-dev` for tests)

| Package | Constraint | Latest | Feature | Source | OK? |
|---|---|---|---|---|---|
| league/flysystem + flysystem-bundle | ^3.0 | 3.36.0 / 3.7.1 | Uploads, private disks | old (bundle new) | |
| symfony/ux-dropzone | ^3.0 | 3.8.0 | Upload field UI | new | y |
| liip/imagine-bundle | ^2.0 | 2.19.0 | Thumbnails | new | |
| symfony/ux-chartjs | ^3.0 | 3.8.0 | Chart widgets | new | y |
| symfony/ux-upload | ~3.8.0 | 3.8.1 | Background and resumable uploads. **Experimental** | new | y |
| symfony/ux-cropperjs | ^3.0 | 3.8.0 | Image crop | new | y |
| symfony/ux-notify | ^3.0 | 3.8.0 | Browser notifications, needs Mercure | new | y |
| openspout/openspout | ^5.0 | 5.15.4 | CSV and XLSX import/export, streamed | new | |
| symfony/messenger | ^7.4\|^8.0 | 8.2.0 | Queued import, export, bulk actions | new | |
| symfony/notifier | ^7.4\|^8.0 | 8.2.0 | Notifications | new | |
| symfony/mercure-bundle | ^0.7 | 0.7.0 | Real-time push (polling fallback) | new | |
| symfony/rate-limiter | ^7.4\|^8.0 | 8.2.0 | Login throttling | new | |
| scheb/2fa-bundle + 2fa-totp | ^8.0 | 8.9.0 | MFA | new | |
| endroid/qr-code | ^6.0 | 6.2.0 needs PHP 8.5 | MFA QR code. 6.1.3 works on PHP 8.4 | new | |
| symfonycasts/reset-password-bundle | ^1.26 | 1.26.1 | Password reset. Allows Symfony 7.4 and 8 | new | |
| symfonycasts/verify-email-bundle | ^1.18 | 1.18.0 | Email check. Allows Symfony 7.4 and 8 | new | |
| twig/markdown-extra + league/commonmark | ^3.23, ^2.0 | 3.31.1 / 2.10.11 | Markdown | new | |
| stof/doctrine-extensions-bundle | ^1.15 | 1.15.3 | Soft delete, sortable rows | new | |
| nelmio/security-bundle | ^3.9 | 3.9.0 | CSP (provides `csp_nonce`) | new | |

## 3. Development (`require-dev`)

| Package | Constraint | Latest | Why | Source | OK? |
|---|---|---|---|---|---|
| phpunit/phpunit | ^12.0\|^13.4 | 13.4.8 | Tests. 13 is needed by ParaTest on PHP 8.6 | old | y |
| brianium/paratest | ^7.8 | 7.30.0 | Parallel test runs | new | y |
| carthage-software/mago | ^1.62 | 1.62.0 | Strict linter and analyzer | new | y |
| symfony/phpunit-bridge, browser-kit, css-selector, dom-crawler | ^7.4\|^8.0 | | Functional tests | old | |
| zenstruck/foundry | ^2.3 | 2.17.1 | Factories | old | |
| dama/doctrine-test-bundle | ^8.2 | 8.8.0 | DB rollback per test | old | |
| doctrine/doctrine-fixtures-bundle | ^4.0 | | Fixtures. Maybe redundant with Foundry | old | |
| symfony/panther | ^2.4 | 2.4.0 | Browser tests (`RULE.md`) | new | |
| phpstan/phpstan + extension-installer, phpunit, strict-rules, symfony | ^2.0 | | Static analysis (present) | old | |
| phpstan/phpstan-doctrine | ^2.0 | 2.1.4 | Static analysis | old | |
| friendsofphp/php-cs-fixer, rector/rector | ^3.75, ^2.0 | | Style, refactoring (present) | old | |
| vincentlanglet/twig-cs-fixer | ^4.0 | 4.2.0 | Twig style | old | |
| infection/infection | ^0.35 | 0.35.15 | Mutation tests | old | |
| symfony/maker-bundle | ^1.67 | 1.68.0 | Generator commands (`suggest` too) | old | |
| symfony/debug-bundle, var-dumper, yaml, filesystem, finder, process, expression-language, web-link | ^7.4\|^8.0 | | Test app | old | |
| roave/security-advisories | dev-latest | | Blocks vulnerable versions (present) | old | |
| psr/log | ^3.0 | | Test logger | old | |
| laravel/pao | 1.x-dev | | Dev-branch constraint. **Proposed: drop** | old | |

## 4. Frontend

| Library | Latest | Why | OK? |
|---|---|---|---|
| tailwindcss | 4.3.5 | Styling | |
| symfonycasts/tailwind-bundle (Composer, `dev`) | 1.0.0 | Builds Tailwind without Node | |
| @hotwired/stimulus | 3.2.2 | Controllers | |
| @hotwired/turbo | 8.0.23 | Turbo | |
| @tiptap/core, starter-kit, image, link, placeholder | 3.35.1 (core) | Rich editor | |
| chart.js | 4.6.2 | Charts | |
| tom-select | 2.7.0 | Selects (via ux-autocomplete) | |
| sortablejs | 1.15.7 | Reordering rows, repeaters | |
| @floating-ui/dom | 1.8.0 | Dropdowns, tooltips | |
| cropperjs | 2.3.1 | Image editor | |
| codemirror | 6.0.2 | Code editor | |
| @biomejs/biome (dev) | | JS and CSS lint | |

Date pickers and colour pickers: proposed to use native HTML inputs, so no library.

## 5. Proposed to leave out

| Package | Reason |
|---|---|
| postcss, autoprefixer, @tailwindcss/cli | Covered by Tailwind 4 and the Tailwind bundle |
| symfony/var-exporter | No known need yet |
| vich/uploader-bundle | Flysystem covers uploads |
| league/csv | OpenSpout covers CSV |

## Decisions

- **Selects:** `symfony/ux-autocomplete` with Tom Select; default CSS replaced by our own.
- **Pagination:** `symfony/ux-pagination` (experimental), behind our own interface.
- **Real-time:** Mercure optional. Without it, notifications are stored in the database and the bell polls. `ux-notify` needs Mercure.
- **Polling:** every 30 s by default, `null` disables it.

## Open decisions

1. **One bundle or monorepo?** `RULE.md` wants standalone packages; `composer.json` is one bundle. This list assumes one bundle. A monorepo would add `symplify/monorepo-builder` (12.7.2) and split the tiers per package.
2. **How are assets shipped?** AssetMapper in the host app (assumed here) or prebuilt files from Bun, as before.
3. **Install everything now or per feature?** Recommendation: install section 1 and the tooling now, add section 2 when each feature starts.

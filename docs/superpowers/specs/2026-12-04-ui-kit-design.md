# v0.2: Twig and Live component UI kit

## Context
v0.1 ships theming only: `assets/styles/base.css` (`bk-` classes), 3 themes, `ThemeExtension`, one Twig include. Goal of v0.2: a host Symfony app writes `<twig:BeaconAdmin:Button>` in its own templates and gets the Beacon look.

Your choices: styled UI kit, PHP classes + templates, Modal/Tabs/Toasts as LiveComponents.

This redefines v0.2 (roadmap had it as the application shell after phases 0-4). Not in scope: builders, forms, Doctrine, panel, resources.

## Approaches considered
- Anonymous templates: least code, weak typing.
- **PHP classes + templates (picked):** typed props, bad values throw.
- Hybrid: fewer files, two styles.
- Behaviour: native only / **a few Live components (picked)** / static markup.

## Design

**Layout** (follows `RULE.md` contexts):
- `src/Shared/Domain/{Color,Size}.php`: enums.
- `src/Shared/UI/Twig/*.php`: `#[AsTwigComponent('BeaconAdmin:X', template: '@BeaconAdmin/components/X.html.twig')]`.
- `src/Shared/UI/Live/{Modal,Tabs,Toasts}.php`: `#[AsLiveComponent]`, same naming.
- `templates/components/*.html.twig`: `bk-` classes only, `{{ attributes }}` on the root.

**Static components** (one per `base.css` group): Button, Badge, Link, Field, Input, Textarea, Checkbox, Toggle, Section, Grid, Callout, Menu, MenuItem, Table, Pagination, Empty, Avatar, Spinner, Skeleton, Progress, Stats, Stat, Lamp, Collapse (`<details>`), Tooltip, Popover (native `popover`), Shell, Sidebar, NavItem.

Excluded until their libraries arrive: Tom Select, upload, Tiptap, CodeMirror, SortableJS skins.

**Live components.** Constraint: a live re-render does not keep block content passed by the parent. So content comes from props, not slots.
- `Modal`: `open`, `title`, `template`, `context` (scalars), `variant` (modal or slideover). Actions `show`, `close`.
- `Tabs`: `tabs` (key, label, template), `active` changed only by `select` (built non-writable). Action `select` refuses unknown keys.
- `Toasts`: list of messages. `#[LiveListener('beacon:toast')]` pushes, `dismiss` removes. Listener input is client-controlled: color goes through `Color::tryFrom`, text stays auto-escaped.
- `template` and `context` stay non-writable LiveProps (checksummed), so the browser cannot choose a template.

**JavaScript:** only a modal controller (`showModal()`, Escape, focus) and tabs arrow keys. Plain ES modules in `assets/controllers/`, declared in `assets/package.json` with composer keyword `symfony-ux`. TypeScript build stays a later item.

**Security:** these components touch no data and run no side effects beyond their own state. The live route sits outside any panel path by default; README documents importing it under the admin prefix so the host firewall covers it. CSRF relies on UX's same-origin header check (no tokens); README warns against permissive CORS. Content templates must do their own authorization.

## Steps
1. Branch `v0.2` from `v0.1`. Leave untracked `docs/images/` and `docs/superpowers/` work alone. Save this design to `docs/superpowers/specs/2026-12-04-ui-kit-design.md`, then expand into a task plan (superpowers:writing-plans).
2. Look up current versions in Context7/Packagist; add `symfony/ux-twig-component`, `symfony/ux-live-component`, `symfony/stimulus-bundle` to `composer.json`.
3. In `src/BeaconAdminBundle.php`: register component services (autowire, autoconfigure); in `prependExtension` add the `twig_component.defaults` entry for `Devgeek\BeaconAdmin\Shared\UI\`.
4. Test kernel: extract the anonymous kernel in `tests/Panel/ThemeConfigurationTest.php` into `tests/Support/TestKernel.php`, add the UX bundles.
5. TDD enums and Button first with `InteractsWithTwigComponents`, to prove naming and template resolution.
6. Remaining static components in groups: actions/feedback, form, data, layout/overlay.
7. Live components with `InteractsWithLiveComponents`; one non-test-mode request test for the header check; controllers; `dialog.bk-modal` and backdrop CSS in `base.css`.
8. Docs: README usage and route import, CHANGELOG 0.2.0, `docs/roadmap.md`, `docs/README.md` status, amend ADR 0001 (small self-contained live widgets allowed besides the page root).

**Your contribution (learning mode):** `Toasts::push()`, 5-10 lines: maximum visible toasts, which one drops, whether duplicates merge. I write the class, tests and TODO.

## Verification
- `make check` (tests, PHPStan, style) on the PHP versions in CI. Keep the repo mounted read-only in containers (exFAT incident).
- Test: every `bk-` class emitted by a component exists in `base.css`.
- Throwaway host app in the scratchpad: render all components, check in the browser across the 3 themes; open/close modal, switch tabs, push and dismiss a toast.
- No commit or push until you ask.

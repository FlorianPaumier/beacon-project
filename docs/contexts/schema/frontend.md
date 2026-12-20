# Schema frontend

Context: Schema · Phase: 1 · Status: built in 0.3

## Filament concept
The schema package ships browser behaviour for components, tabs, wizard and sticky actions, a CSS class contract, and events for error reveal and state reset. Sources: `forms/schemas-frontend.md`.

## Laravel mechanics
Alpine components are registered through Filament's asset manager and loaded lazily. Livewire events and commit hooks coordinate them. Styles use `fi-` classes.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| UI | Twig components | One per schema component |
| UI | Stimulus `bk-schema` controller | Reveals invalid fields, resets local state |
| UI | Stimulus `bk-section`, `bk-tabs`, `bk-condition`, `bk-copy` | Behaviour per concept; wizard navigation is server side |
| UI | `Shared\UI\StimulusId` (constants) | One definition of identifiers for PHP and Twig |
| UI | CSS file for the context | `bk-` hook classes styled with `@apply` |

TypeScript sources and compiled files will follow the bundle's asset decision (proposed, see the [feasibility report](../../feasibility-report.md)). Whether the shared identifier list can also feed TypeScript is open.

### Browser events
| Event | Purpose |
|---|---|
| `bk:validation-failed` | Dispatched after a failed submit; `bk-schema` finds the first invalid wrapper |
| `bk:reveal` | Sent up the ancestors so sections, tabs and steps open |
| `bk:state-reset` | Returns local UI state to its initial values |

After revealing, the first invalid control will be scrolled into view and focused. A native `invalid` event on a control in a closed container will trigger the same reveal.

### Class hooks
`bk-schema`, `bk-component`, `bk-grid`, `bk-flex`, `bk-fieldset`, `bk-section`, `bk-tabs`, `bk-wizard`, `bk-callout`, `bk-empty-state`, `bk-text`, `bk-icon`, `bk-image`, `bk-list`. Modifiers will follow one pattern, such as `bk-section--compact`.

## Usage
```twig
<div class="bk-schema" data-controller="bk-schema">
    <twig:Beacon:Schema :schema="schema" />
</div>
```

```ts
import { Controller } from '@hotwired/stimulus';

export default class extends Controller<HTMLElement> {
    reveal(target: Element): void {
        for (let node = target.parentElement; node; node = node.parentElement) {
            node.dispatchEvent(new CustomEvent('bk:reveal'));
        }
    }
}
```
Samples are sketches.

## Differences and gaps
- No code or CSS will be copied from Filament without keeping its license notice.
- Browser helpers for reading and writing server state from templates are dropped.
- Dark mode, logical properties for right-to-left layouts and visible focus will be requirements for the CSS.
- Local UI state (open tab, collapsed section) must survive LiveComponent DOM updates; the attribute needed to protect it is unverified.
- Lazy loading of controllers and the sticky action bar are deferred; the latter belongs to Action.
- Translations will use Symfony Translator catalogues. The locale list is not decided.
- Browser behaviour is tested server side for now (the rendered hooks and data); Panther tests are phase 2, when Form brings controls worth driving in a browser and a browser driver joins the dev dependencies.
- Built in 0.3: the `bk-section` Stimulus controller (collapse, `localStorage` persistence, reveal on `bk:reveal`, reset on `bk:state-reset`) and the `bk-schema` controller (on `bk:validation-failed` or a native `invalid` event it sends `bk:reveal` up the ancestors, then scrolls to and focuses the first invalid control), written in TypeScript, declared in `assets/package.json` and compiled into `assets/dist/`. The schema root carries `bk-schema`; layout hooks (`bk-cols`, `bk-cell`, `bk-flex`, `bk-fieldset`, `bk-fused`, `bk-section--*`) are plain CSS in `base.css`. The `bk-condition` controller shows its element while the field at the rule path matches an `equals`, `in`, `truthy` or `falsy` rule given as JSON data, never code; it only sets the `hidden` attribute, so the server still validates and reads everything inside. Also built: the `copy` controller (`Text::copyable()`), the `tabs` controller (tab hook of `Tabs`, with mirrored arrows in a right-to-left page) and `Shared\UI\StimulusId` with constants for `modal`, `tabs`, `copy` and `disabled-guard`. Not built (later): the `section`, `schema` and `condition` identifiers as `StimulusId` constants (phase 2, with the Form controllers), keeping local state across LiveComponent patches (phase 2, reactivity) and Panther tests (phase 2, reason above).

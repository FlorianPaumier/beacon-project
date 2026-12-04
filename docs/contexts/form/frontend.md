# Form frontend

Context: Form · Phase: 2 · Status: planned

## Filament concept
The forms package ships lazily loaded browser components, one stylesheet per field, third-party libraries and shared utilities for accessibility, reordering and collapsing. Sources: `forms/forms-frontend.md`.

## Laravel mechanics
Alpine components are built with esbuild, registered with Filament's asset manager and coordinated with Livewire. Styles use `fi-fo-` classes.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| UI | Form theme `form/theme.html.twig` | Wrapper and widgets for compiled types |
| UI | Twig components | Non-form-widget parts: repeater item, file list |
| UI | Stimulus controllers in TypeScript | One per behaviour |
| UI | `StimulusIdentifier` entries | Single definition of identifiers |
| UI | Form CSS file | `bk-field`, `bk-input`, `bk-repeater`, ... with `@apply` |

### Controllers
| Controller | Phase | Library |
|---|---|---|
| `bk-password-reveal`, `bk-autosize`, `bk-copy` | 2 | none |
| `bk-collapsible` | 2 | none |
| `bk-sortable` | 2 | SortableJS |
| `bk-upload` | 2 | none; progress and busy state |
| Autocomplete select | 2 | Tom Select through `ux-autocomplete`, restyled |
| Editors, tags, one-time code, block picker | deferred | see each page |

Date inputs and basic color inputs will be native.

### Shared behaviour
- While an upload runs, the form will announce it and disable submit.
- Reordering will work with buttons and keyboard, keep focus on the moved row, and announce the new position in a live region.
- Widgets that build their own DOM must carry the field's label, `aria-describedby` and `aria-invalid`, and keep them after re-renders.
- Third-party widgets must not be overwritten by LiveComponent DOM updates; the attribute used to protect them is unverified.
- Hooks: `bk-field`, `bk-field-label`, `bk-field-content`, `bk-field-error`, `bk-field--inline`, `bk-field--invalid`.

## Usage
```twig
{% form_theme form '@BeaconAdmin/form/theme.html.twig' %}

<ol class="bk-repeater-items" data-controller="bk-sortable">
    {% block items %}{% endblock %}
</ol>
```

```ts
import { Controller } from '@hotwired/stimulus';

export default class extends Controller<HTMLElement> {
    static targets = ['input'];
    declare readonly inputTarget: HTMLInputElement;

    toggle(): void {
        this.inputTarget.type = this.inputTarget.type === 'password' ? 'text' : 'password';
    }
}
```
Template namespace and controller names are proposals.

## Differences and gaps
- FilePond, Cropper.js, the vendored media preview plugin, the custom calendar and the slider library are not carried into v0.1.
- Compiled JavaScript shipped in the bundle is still a proposal.
- No Filament CSS or JavaScript will be copied without its license notice.
- Browser behaviour will be covered by Panther tests.

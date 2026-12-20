# Wizard and tabs

Context: Schema · Phase: 1 (tabs), 2 (wizard) · Status: built in 0.3 (tabs; wizard is phase 2)

## Filament concept
Tabs split a schema into parallel panels; a wizard splits it into ordered steps. Both keep one state tree. Sources: `forms/wizard-tabs.md`.

## Laravel mechanics
Alpine components handle selection, keyboard use and overflow. The wizard asks Livewire to validate the current step before moving. Tab and step can be kept in the query string, and resource pages attach query changes to tabs.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `TabsDefinition`, `TabDefinition` | Labels, icons, badges, children |
| Domain | `WizardDefinition`, `StepDefinition` | Ordered steps, start step, skippable flag |
| Domain | `StepTransitionRule` | Which step may be reached from which |
| Application | `AdvanceWizardStep` | Reloads the record, checks permission and the rule, validates the step, runs hooks |
| Application | `Port\SchemaRecordResolver` (**proposed port**), `Authorizer` | Scoped reload through the host; permission |
| Application | `SubtreeValidator` (**proposed port**) | Validates the state under one component; implemented by Form |
| UI | `Builder\Tabs`, `Tab`, `Wizard`, `Step` | Fluent builders |
| UI | `Render\TabsRenderer` (tabs; the wizard renderer is phase 2) | Markup. A renderer replaces `TabsComponent`: it handles hidden tabs, ids and the tree position |
| UI | `SchemaHost::nextStep()`, `previousStep()`, `goToStep()` | `LiveAction`s |
| UI | Stimulus `bk-tabs` controller | Client-side selection, keyboard, query string |

### Tabs
Tabs will be switched in the browser; all panels stay in the DOM. Options: `activeTab()`, `persistTab()`, `persistTabInQueryString()`, `vertical()`, `contained()`. Keyboard: arrows, Home, End, with roving `tabindex` and right-to-left support.

### Wizard
Every step `LiveAction` will first reload the record through `SchemaRecordResolver` and ask `Authorizer` (`RecordAbility::Update`, or `Create` on the class). Moving forward will happen on the server: the current step's index and key are checked, its subtree is validated, and `beforeValidation` / `afterValidation` hooks run. A hook may stop the move by throwing `StepHalted`. Jumping ahead will be refused unless `skippable()`. The final submit will validate everything. The current step will be server state.

## Usage
```php
Tabs::make('Account')->key('account')->tabs([
    Tab::make('Profile')->key('profile')->schema([TextInput::make('name')->required()]),
    Tab::make('Billing')->key('billing')->badge(3)->schema([TextInput::make('vat')]),
])->persistTabInQueryString('tab');

Wizard::make([
    Step::make('Order')->key('order')->schema([TextInput::make('number')->required()]),
    Step::make('Delivery')->key('delivery')->schema([Textarea::make('address')]),
])->key('checkout')->startOnStep(1);
```

```twig
<div class="bk-tabs" data-controller="bk-tabs">
    <div role="tablist" class="bk-tabs-list">…</div>
    <div role="tabpanel" class="bk-tabs-panel">…</div>
</div>
```

## Differences and gaps
- Tabs and steps will need explicit keys.
- Validating one step with Symfony Form (validation groups or a sub-form) is unverified.
- The step number received from the browser will not be trusted; the server's current step decides.
- A step that was skipped or edited later will be revalidated at final submit.
- Hidden tabs are not authorization: their fields remain compiled unless hidden server side.
- Overflow "more tabs" menu, lazy badges, server-bound active tab and rendering only the active panel are deferred.
- Tab query modifiers are not part of Schema. Resource would own them, and could never remove ownership or tenant scoping.
- Start and end render hooks belong to Panel.
- Custom navigation buttons will be configured with labels and icons; passing Action objects is not possible from Schema.
- Built in 0.3: `Tabs` and `Tab` with `TabsDefinition` and `TabDefinition`; `TabsRenderer` (server-rendered, `render/tabs.html.twig`). The panels sit in the default slot, so keys, lookup and visibility work as for any container, and every visible panel is in the page. A hidden tab is neither rendered nor evaluated. The active tab is a server value: `activeTab()` takes a key or a 1-based position among visible tabs, and an unknown one falls back to the first. The `tabs` Stimulus controller gained `select` (shows the panel named by `aria-controls`) and up/down arrows for `vertical()`. Tab ids are `bk-<path>-tab`, panel ids `bk-<path>`. Keys are positional (`tab-0`) unless set with `key()`; they are not enforced. There is no `LiveProp`, so the browser cannot name a template. Also built: `persistTab()` (the selected tab key is kept in `localStorage` under `beacon:tabs:<id>`; it needs an explicit `key()` on the tabs, or the builder throws) and `persistTabInQueryString('tab')` (the key is kept in that query parameter with `history.replaceState`, and a link carrying it opens that tab). The parameter name must match `[A-Za-z][A-Za-z0-9_-]{0,31}` (checked in the builder and in `TabsDefinition`). The browser can only select a tab whose `data-key` the server rendered from the rebuilt schema: an unknown or hidden key is ignored, and the query string wins over storage. The server never reads the query string, so the first paint shows the server's active tab. A `Tab` has `columns()` and otherwise inherits the grid's. Also built: `Tab::icon()` (an icon name, validated as `set:name`, drawn before the label), `disabled()` and `disabledOn()` on `Tabs` and `Tab` (see [visibility](visibility.md)), and mirrored left and right arrows when the page is right-to-left (`direction` is read at the keypress). Not built: wizard (phase 2).

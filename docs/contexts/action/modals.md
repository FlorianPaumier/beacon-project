# Action modals

Context: Action · Phase: 2 · Status: spike

## Filament concept
An action opens a modal or slide-over to confirm, collect input, show information or walk through steps before running. Footer actions can open further modals. Sources: `actions/modals.md`, `actions/actions-frontend.md`.

## Laravel mechanics
A modal opens when any heading, description, content or schema is set. Form state lives under `mountedActions.N.data` in the Livewire snapshot, Blade renders `<x-filament::modal>`, and an Alpine component manages stacking and focus.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `ModalDefinition` | Heading, eyebrow, description, icon, schema components, footer, nesting rules |
| Domain | `ModalPresentation` | Width, alignment, slide-over side, sticky parts, closing and focus options |
| Application | `Port\ModalFormFactory` | Create and fill a modal form |
| Application | `Port\ModalForm` (interface) | A built form; validates submitted data |
| Application | `ModalFormRequest`, `ModalFormResult` | Plain objects crossing the port |
| Form | adapter of `ModalFormFactory` | Compiles to Symfony Form ([ADR 0002](../../architecture/decisions/0002-symfony-form-compile.md)) |
| UI | `Twig\ActionModals`, `Twig\ActionModal` | Wrap the Shared modal component |
| UI | TypeScript `action-modal` controller | Focus, Escape, backdrop, unsaved-changes prompt |

### Proposed port contract
| Method | Input | Result |
|---|---|---|
| `create` | `ModalFormRequest`: stable form key, schema components, initial data, subject, read-only flag | `ModalForm` |
| `ModalForm::submit` | Raw array | `ModalFormResult`: validated data or errors by state path |

No Symfony type may appear in these signatures. Every action modal with fields will use this port; Action will contain no form type of its own.

### When a modal opens
`modal(true|false)` wins. Otherwise a modal opens if `requiresConfirmation()` is set, or any heading, eyebrow, description, content or schema component exists. This will be decided from the definition without evaluating lazy values.

### Options
| Group | Methods |
|---|---|
| Content | `requiresConfirmation`, `modalHeading`, `modalEyebrow`, `modalDescription`, `modalIcon`, `modalIconColor`, `modalContent`, `modalContentFooter` |
| Layout | `modalWidth`, `modalAlignment`, `slideOver`, `slideOverPosition`, `stickyModalHeader`, `stickyModalFooter` |
| Closing | `modalCloseButton`, `closeModalByClickingAway`, `closeModalByEscaping`, `modalAutofocus`, `unsavedChangesAlert` |
| Form | `schema`, `fillForm`, `mountUsing`, `disabledSchema`, `mutateDataUsing` |
| Footer | `modalSubmitAction`, `modalCancelAction`, `modalSubmitActionLabel`, `modalCancelActionLabel`, `extraModalFooterActions`, `modalFooterActions`, `registerModalActions` |
| Nesting | `cancelParentActions`, `cancelParentActionsOnClose`, `overlayParentActions` |

Footer order is submit, extra actions, cancel; centered modals reverse it.

## Usage
```php
Action::make('edit')
    ->authorize(RecordAbility::Update)
    ->slideOver()
    ->modalWidth(ModalWidth::TwoExtraLarge)
    ->schema([TextInput::make('title')->required()])
    ->fillForm(fn (Post $record) => ['title' => $record->getTitle()])
    ->action(fn (Post $record, array $data) => $record->rename($data['title']))
    ->extraModalFooterActions(fn (Action $action) => [
        $action->makeModalSubmitAction('saveAndClose', arguments: ['close' => true]),
    ]);
```

## Differences and gaps
| Topic | Beacon |
|---|---|
| `modalContent` view object | A Twig template or Twig component name plus context |
| Static global modal defaults | Bundle configuration |
| `formWrapper(false)` | Deferred until a case needs it |
| `steps()` wizard | Deferred: needs per-step validation in `ModalFormFactory`. Status of this part: Phase 4 |
| `infolist()` alias | Dropped. Put read-only entries in `schema()` |
| Modal render hooks | Panel owns render hooks and Action cannot use Panel. Override Twig blocks for now |
| `extraModalWindowAttributes`, overlay attributes | Kept, escaped |

- A modal is user experience only. `OpenActionHandler` and `RunActionHandler` both authorize.
- Filling a form reads record data, so it happens only after the checks.
- Read-only modals will ignore submitted data on the server.
- Parent data read by a child modal is validated first; child arguments stay untrusted.

### Open points for the spike
- ADR 0002 forbids Symfony types in the port, while LiveComponent's `ComponentWithFormTrait` expects a form object. How `ModalForm` reaches the root component for rendering is **not solved**. Candidates: a renderable handle the Twig layer understands, or a child component supplied by Form.
- Several stacked modals with separate form state inside one root component.
- File fields in a modal (Form's upload design).

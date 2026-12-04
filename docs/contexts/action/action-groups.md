# Action groups

Context: Action · Phase: 2 · Status: planned

## Filament concept
An `ActionGroup` puts several actions behind one dropdown trigger or joins them as a button group. Groups nest, and a nested group without its own dropdown becomes a divided section. Source: `actions/action-groups.md`.

## Laravel mechanics
A Blade view component, not an action subclass. It uses an Alpine dropdown with the Floating UI plugin and can be written directly in Blade for Livewire views.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `ActionGroupDefinition` | Children (actions or groups), trigger appearance, mode |
| Domain | `GroupMode` | Dropdown, button group, inline section |
| Domain | `DropdownOptions` | Placement, offset, width, maximum height, flip |
| Application | `DescribeActionGroup` | Evaluate children for a record and drop hidden or forbidden ones |
| UI | `Builder\ActionGroup` | `make([...])`; implements the Schema component contract |
| UI | `Twig\ActionGroup` | Uses the Shared dropdown and button components |
| UI | TypeScript `dropdown` controller (Shared, proposed) | Positioning, keyboard, click away |

### Rules
| Rule | Detail |
|---|---|
| Child style | Dropdown children render as grouped items; button-group children as buttons |
| Empty group | A group with no visible child is not rendered |
| Dividers | Each nested group with `dropdown(false)` forms a section |
| Nested dropdown | Opens to the side by default |
| Order | `sort()` on children |

### Methods
| Group | Methods |
|---|---|
| Trigger | `label` (default "Actions"), `icon`, `color`, `size`, `tooltip`, `badge`, `outlined`, `labeledFrom`, `iconButton` (default), `button`, `link`, `asBadge` |
| Mode | `buttonGroup`, `dropdown` |
| Panel | `dropdownPlacement`, `dropdownOffset`, `dropdownWidth`, `dropdownMaxHeight`, `dropdownFlip`, `dropdownTeleport` |

## Usage
```php
ActionGroup::make([
    ViewAction::make(),
    EditAction::make(),
    ActionGroup::make([DeleteAction::make()])->dropdown(false),
])
    ->label('More')
    ->dropdownPlacement(Placement::BottomEnd);
```

```twig
<twig:Beacon:Action:Group :group="rowActions" :recordKey="post.id" />
```

## Differences and gaps
| Topic | Beacon |
|---|---|
| `defaultTriggerView`, `triggerView` | Override the Twig template |
| `dropdownAutoPlacement` | Deferred; depends on the positioning library |
| `defaultDropdownTeleport`, `defaultDropdownPlacement` | Internal fallbacks, not public |
| Array serialization of groups | Dropped. Definitions are never serialized |
| Group Blade component with an action list | Twig component with a group definition or action names |

- A group adds no permission. Each child is authorized on its own when rendered and again when called.
- Rendering many rows means many permission checks. Voters should be cheap; caching within one request is unverified and not designed.
- Icon-only triggers need distinct labels for screen readers.
- `@floating-ui/dom` is listed in [dependencies](../../dependencies.md) but not approved or installed. Menu keyboard behaviour must be covered by browser tests.
- Bulk groups are described in [bulk actions](bulk-actions.md).

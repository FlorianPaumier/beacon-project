# Action definition and trigger

Context: Action · Phase: 2 · Status: planned

## Filament concept
One `Action` object describes a button, link, icon button, badge or dropdown item that runs server code, opens a modal, follows a URL, dispatches a browser event, submits a form or runs JavaScript. Sources: `actions/actions-overview.md`, `actions/actions-frontend.md`.

## Laravel mechanics
A mutable `ViewComponent` renders itself through Blade. Clicks become `wire:click` (a Livewire call) or Alpine expressions. Labels use `__()`, key bindings use an Alpine Mousetrap plugin, and a faster raw-HTML path is used for simple links and dropdown items.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `ActionDefinition` | Immutable name, `ComponentKey`, `Label`, `Icon`, `Color`, behaviour, ability, modal, hooks |
| Domain | `TriggerStyle`, `ActionSize`, `IconPosition` | Enums: button, link, icon button, badge, grouped item |
| Domain | `ActionBehaviour` (`ServerBehaviour`, `LinkBehaviour`, `EventBehaviour`, `SubmitBehaviour`, `CloseBehaviour`) | Exactly one per action |
| Domain | `KeyBinding` | Validated shortcut such as `mod+s` |
| Application | `DescribeAction` | Evaluate lazy values for one record and return a view model |
| UI | `Builder\Action` | Fluent `make()`; compiles to `ActionDefinition`; implements the Schema component contract |
| UI | `Twig\ActionTrigger` | Renders with the Shared button, badge and dropdown components |
| UI | TypeScript `action-keys` controller | Keyboard shortcuts |

### Fluent surface

| Group | Methods |
|---|---|
| Appearance | `label`, `hiddenLabel`, `labeledFrom`, `icon`, `iconPosition`, `iconSize`, `groupedIcon`, `tableIcon`, `color`, `size`, `outlined`, `tooltip`, `badge`, `badgeColor`, `sort`, `extraAttributes` |
| Style | `button` (default), `link`, `iconButton`, `asBadge`, `grouped` |
| Behaviour | `action`, `url`, `openUrlInNewTab`, `postToUrl`, `dispatch`, `submit`, `close`, `arguments` |
| State | `hidden`, `visible`, `disabled` |
| Security | `authorize`, `authorizationMessage`, `authorizationTooltip`, `authorizationNotification`, `rateLimit` |
| Run | See [execution](execution.md) |

## Usage
```php
$archive = Action::make('archive')
    ->label('Archive')
    ->icon('lucide:archive')
    ->color('warning')
    ->authorize(PostAbility::Archive)     // host enum implementing Shared's Ability
    ->requiresConfirmation()
    ->action(fn (Post $record, ArchivePost $archivePost) => $archivePost($record));

$docs = Action::make('docs')->link()->url('https://example.com')->openUrlInNewTab();
```

```twig
<twig:Beacon:Action:Trigger :action="action" :recordKey="post.id" />
```

## Differences and gaps
| Topic | Beacon |
|---|---|
| `badge()` with no argument | Replaced by `asBadge()`. `badge($value)` only adds a counter |
| `action('methodName')` string | Dropped. A handler is a closure or an invokable service class name |
| `actionJs()`, `alpineClickHandler()` | Dropped. Use a Stimulus controller attached with `extraAttributes` |
| Targeted event variants (`dispatchTo`, `dispatchSelf`) | Planned on LiveComponent events; exact API unverified |
| Deprecated aliases (`emit*`, `withAttributes`, `disableLabel`) | Dropped |
| `ButtonAction`, `IconButtonAction` | Dropped. Use the style methods |
| `SelectAction` | Dropped. A select in a table header is a filter or a form field |
| `fromArray()` rebuilding of actions | Dropped. Definitions are never serialized; notifications use `NotificationLink` |
| Optimized raw-HTML rendering path | Dropped until a measurement shows a need |
| Custom trigger view | Override the Twig template; no view path from stored data |

- `extraAttributes` values will be escaped by Twig. Event handler attributes will be rejected.
- `url()` targets will be limited to relative, `http` and `https` URLs. Hiding a link protects nothing: the destination must authorize.
- A URL on an action that also has a modal will be a compile error, instead of being silently ignored.
- Triggers for forbidden actions will not be rendered, unless a tooltip or notification option keeps them visible and inert.
- Icon names above assume `symfony/ux-icons` with an installed icon set (unverified).

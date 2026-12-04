# Contexts and dependencies

## Dependency graph

A context may use only itself and the contexts listed on its line.

```
Shared        -> (none)
Schema        -> Shared
Notification  -> Shared
Action        -> Shared, Schema, Notification
Form          -> Shared, Schema, Action
Infolist      -> Shared, Schema, Action
Table         -> Shared, Schema, Action, Form
Widget        -> Shared, Schema, Action, Table
Panel         -> Shared, Schema, Action, Notification, Form, Widget
Resource      -> Shared, Schema, Action, Notification, Form, Infolist, Table, Widget, Panel
Auth          -> Shared, Schema, Action, Notification, Form, Panel
Transfer      -> Shared, Schema, Action, Form, Table, Notification
Testing       -> all contexts
```

`Wiring` (the bundle class and `DependencyInjection/`) may use everything.

## How cycles are avoided

Filament's actions, schemas, forms and notifications depend on each other. Beacon breaks the loops:

| Need | Solution |
|---|---|
| A notification carries action buttons | Notification is a leaf. Buttons are plain `NotificationLink` value objects. |
| A schema contains actions | Schema defines the component contract. Action's components implement it. Schema never references Action. |
| An action modal contains a form | Action defines the `ModalFormFactory` port. Form implements it. |
| Panel lists resources in navigation | Panel defines `NavigationContributor`. Resource implements it. |
| Table lists need a resource's scope | Table defines `TableCriteriaProvider`. Resource implements it. |
| Widgets need page context | Widget defines `WidgetPageContextProvider` (Resource, Panel) and `WidgetTableStateProvider` (Resource). |

## Responsibilities

| Context | Owns |
|---|---|
| Shared | `ComponentKey`, `Label`, `Color`, `Icon`, value evaluation and formatting, `Authorizer`, `Ability` and `RecordAbility`, design-system components |
| Schema | Component tree, state paths, visibility, reactivity, layout |
| Notification | Notification messages, delivery, storage |
| Action | Action definitions, modals, groups, bulk execution pipeline |
| Form | Fields, validation rules, form compile step, uploads, repeater |
| Infolist | Read-only entries |
| Table | Columns, filters, search, sort, pagination |
| Widget | Stats, charts, table widgets, dashboard layout |
| Panel | Panel configuration, shell, navigation, custom pages, global search, render hooks, theme, plugins |
| Resource | Resources, CRUD pages, record titles, query scoping, relation managers, route loader, makers |
| Auth | Login, password reset, profile, MFA, tenancy |
| Transfer | CSV and XLSX import and export |
| Testing | Public test helpers |

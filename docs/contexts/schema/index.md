# Schema context

![Illustration for the schema context](../../images/contexts/schema.webp)

Schema will own the component tree that forms, infolists, filters, modals and custom pages share: keys, state paths, visibility, reactivity and layout. Namespace: `Devgeek\BeaconAdmin\Schema\...`.

## Allowed dependencies

Schema may use only itself and Shared. See [contexts](../../architecture/contexts.md).

Schema will define the component contract. Action and Form components will implement it. Schema will never reference Action, Form, Table or Panel.

## Ports

| Port | Owner | Use in Schema |
|---|---|---|
| `ValueEvaluator` | Shared | Resolve literal or closure values in definitions |
| `ServiceArgumentResolver` | Shared | Inject services into closures by type |
| `Authorizer` | Shared | Permission checks before a component action runs |
| `HtmlSanitizer` | Shared | Clean raw HTML content |
| `UrlGenerator` | Shared | Links and image sources built from definitions |
| `SubtreeValidator` | Schema (**proposed**, in [ports](../../architecture/ports.md)) | Validate one wizard step. Form would implement it |
| `SchemaRecordResolver` | Schema (**proposed**, in ports) | Reload a schema's record before a live action; hosts implement it |

## Pages

| Page | Concept | Phase | Status |
|---|---|---|---|
| [Schema tree](schema-tree.md) | Container, component contract, page host | 1 | built in 0.3 |
| [Keys and hierarchy](keys-and-hierarchy.md) | Stable keys, paths, child slots | 1 | built in 0.3 |
| [State](state.md) | State paths, fill, dehydrate, casts | 1 | built in 0.3 |
| [Reactivity](reactivity.md) | Live updates, update hooks, polling | 2 | spike |
| [Visibility and disabling](visibility.md) | Server and client conditions | 1 | built in 0.3 |
| [Layout](layout.md) | Grid, flex, fieldset, group, fused group | 1 | built in 0.3 |
| [Section](section.md) | Card section with slots and collapsing | 1 | built in 0.3 |
| [Wizard and tabs](wizard-and-tabs.md) | Tabs and sequential steps | 1 (wizard: 2) | tabs built in 0.3; wizard phase 2 |
| [Callouts and static content](callouts-and-static-content.md) | Callout, empty state, text, icon, image, list | 1 | built in 0.3 |
| [Custom components](custom-components.md) | User-defined components | 1 | built in 0.3 |
| [Frontend](frontend.md) | Twig, Stimulus, CSS hooks, browser events | 1 | built in 0.3 |

## Related

Fields, validation and the compile step to Symfony Form belong to [Form](../form/index.md). Test helpers belong to Testing.

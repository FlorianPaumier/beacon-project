# Form context

![Illustration for the form context](../../images/contexts/form.webp)

Form will own input fields, validation rules, the compile step to Symfony Form, uploads and the repeater. Namespace: `Devgeek\BeaconAdmin\Form\...`.

## Allowed dependencies

Form may use itself, Shared, Schema and Action. See [contexts](../../architecture/contexts.md). Persistence of a page's record belongs to the host (for example Resource); Form will not reference it.

## Ports

| Port | Owner | Use in Form |
|---|---|---|
| `OptionsProvider` | Form | Bounded, paginated options with an explicit label |
| `FileStorage` | Form | Temporary then permanent storage of uploads |
| `ModalFormFactory` | Action | Form will implement it |
| `ValueEvaluator` | Shared | Lazy values and conditions |
| `Authorizer` | Shared | Every upload, option search and field action |
| `UrlGenerator` | Shared | File and option URLs |
| `HtmlSanitizer` | Shared | Any user HTML |
| `ValueValidator` | Form (**proposed**, in [ports](../../architecture/ports.md)) | Validate one value against a `RuleSet` |
| `ValueLookup` | Form (**proposed**, in ports) | Scoped uniqueness and existence checks |
| `SchemaRecordResolver` | Schema (**proposed**) | Scoped reload before repeater actions |
| `SubtreeValidator` | Schema (**proposed**) | Form would implement it for wizard steps |
| `FileTargetResolver` | Form (**proposed**) | Find the field and object behind a download, implemented by hosts |
| `EntityFieldMetadata` | Form (**proposed**) | Entity metadata for generators |

## Pages

| Page | Concept | Phase | Status |
|---|---|---|---|
| [Fields](fields.md) | Common field API and wrapper | 2 | planned |
| [Form compile](form-compile.md) | Definitions to Symfony Form, submit, relations | 2 | spike |
| [Validation](validation.md) | Rules and messages | 2 | planned |
| [Text inputs](text-inputs.md) | Text input and textarea | 2 | planned |
| [Boolean fields](boolean-fields.md) | Checkbox and toggle | 2 | planned |
| [Option fields](option-fields.md) | Select, radio, checkbox list, toggle buttons | 2 | spike |
| [Date and time](date-time.md) | Native date and time inputs | 2 | planned |
| [File upload](file-upload.md) | Upload, storage, security | 2 | spike |
| [Repeater](repeater.md) | One level of repeated rows | 2 | spike |
| [Block builder](block-builder.md) | Rows of typed blocks | deferred | deferred |
| [Editors](editors.md) | Rich, Markdown and code editors | deferred | deferred |
| [Specialised inputs](specialised-inputs.md) | Tags, key-value, color, slider, one-time code | deferred | deferred |
| [Custom fields](custom-fields.md) | User-defined fields | 2 | planned |
| [Generators](generators.md) | Console makers | 5 | planned |
| [Frontend](frontend.md) | Form theme, Stimulus, CSS | 2 | planned |

## Security rules for the whole context

- Submitted values are untrusted, including hidden fields.
- Option labels are always explicit, and option queries always bounded.
- Upload endpoints sit behind the firewall, with CSRF protection and a voter check.
- Every `LiveAction` checks permission again.

Test helpers belong to Testing.

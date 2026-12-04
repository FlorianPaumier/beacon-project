# Record titles, labels and URLs

Context: Resource · Phase: 4 · Status: planned

## Filament concept

Resources derive singular and plural labels, a title for each record, breadcrumbs, slugs and URLs for their pages. Source: `panels/record-titles-and-urls.md`.

## Laravel mechanics

Static properties and helpers on the resource, with Eloquent attributes for record titles, string inflection for labels, a configurable route key and `getUrl()` building named routes.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ResourceLabels`, `Slug`, `RecordTitleRule` | Labels, slug, field or callback for titles |
| Domain | `ResourcePageRoute` | Route name computed from panel, resource slug and page key |
| Application | `ResolveRecordTitle` | Applies the rule |
| Application | `UrlGenerator` (Shared port) | URL from a page definition and a record |
| Infrastructure | `ResourceRouteLoader` | Registers routes from `PageRegistration` |
| Infrastructure | `PropertyAccessRecordReader` | Reads title and key fields |
| UI | `Twig/ResourceUrlExtension` | `beacon_resource_path()` |

## Usage

```php
Resource::make(Order::class)
    ->labels(one: 'order', many: 'orders')
    ->slug('pending-orders')
    ->recordKey('uuid')
    ->recordTitle(fn (Order $record): string => $record->getNumber().' '.$record->getCustomerName());
```

```twig
<a href="{{ beacon_resource_path('order', 'edit', order) }}">{{ beacon_record_title('order', order) }}</a>
```

## Titles and labels

- Title order: callback, title field, then the singular label with the record key. Beacon will not fall back to an arbitrary string property or to magic string conversion for option lists.
- Labels default from the entity class name, using `symfony/string` inflection (English only), and should be translated through the Translator.
- Titles are plain text. Enum values use the enum's label contract.
- Breadcrumbs: resource index, then record title, then page.

## Routes

| Page | Path | Route name |
|---|---|---|
| index | `/admin/customers` | `beacon_admin_customer_index` |
| create | `/admin/customers/create` | `beacon_admin_customer_create` |
| view | `/admin/customers/{record}` | `beacon_admin_customer_view` |
| edit | `/admin/customers/{record}/edit` | `beacon_admin_customer_edit` |

- Names come from the definition. No template or controller appends a suffix to the current route, and none strips one.
- Asking for a page the resource does not register is an error in PHP; link helpers return nothing so the control is omitted.
- Static paths are registered before `{record}` paths.
- The record parameter name and requirement come from the configured key.

## Security

- A URL is not a permission. The target page authorizes.
- Sequential identifiers can be guessed; scoping and voters must hold without secrecy. A `symfony/uid` key is recommended where identifiers are visible.
- Titles shown in search, selects and breadcrumbs are visible to anyone who can reach those places, so title rules must not use sensitive fields.

## Differences and gaps

- Title-casing of labels is left to translations.
- URLs that open a modal on the list page are deferred with simple resources.
- Guessing missing parent parameters is not offered; see [nested resources](nested-and-singular.md).
- Changing a slug changes route names; stable resource keys separate from slugs are an open question.

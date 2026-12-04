# Security

Context: Shared · Phase: 1 · Status: planned

## Filament concept
The framework restricts which server methods a client may call, sanitises HTML, URLs, CSS colors and file names, and leaves custom authorization to the app. Sources: `core/security-and-html-sanitization.md`, `core/helpers-and-macros.md`.

## Laravel mechanics
A Livewire hook returns 403 for unexposed methods, with `#[Exposed]` and `#[Unexposed]` attributes. Symfony's sanitizer is bound in the container and used through `Str` macros. Policies are checked automatically for resources, and a missing policy allows the operation unless strict mode is on.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `Ability` (interface) | A named permission, implemented only by enums; never built from a string |
| Domain | `RecordAbility` (enum) | `ViewAny`, `View`, `Create`, `Update`, `Delete`, `DeleteAny`, `Restore`, `RestoreAny`, `ForceDelete`, `ForceDeleteAny`, `Reorder`, `Replicate`, `Import`, `Export` |
| Domain | `UrlPolicy` | Accept or reject a URL against allowed schemes |
| Domain | `CssColor` | Accept hex, keywords or color functions without nesting, quotes, `;` or `:` |
| Application | `Port/Authorizer` | `can(Ability $ability, mixed $subject): bool` |
| Application | `Port/HtmlSanitizer` | `sanitize(string $html): string` |
| Infrastructure | `SecurityAuthorizer` | Adapter over Symfony's `AuthorizationCheckerInterface` |
| Infrastructure | `SymfonyHtmlSanitizer` | Adapter over `symfony/html-sanitizer` |
| UI | `Twig/SecurityExtension` | `bk_sanitize_html` and `bk_safe_url` filters |

### Authorization
- `Authorizer` is the single entry point. Use cases will call it; templates only ask it to decide what to show.
- It will **deny by default**: an ability that no voter supports is refused. This depends on the host's access decision settings, so a test must assert it.
- Every server action checks again, on a record reloaded through the scoped query. Hiding a button is not a check.
- A refusal will raise Symfony's access denied exception, giving a 403.

### Client entry points
- Only methods marked `#[LiveAction]` are callable from the browser. Each is a public endpoint: validate arguments and authorize.
- Only `#[LiveProp]` values survive. A prop is writable by the client only when declared writable. Never store a trusted decision in a writable prop.
- Records are kept as identifiers, not as hydrated entities, so a reload applies scoping.
- CSRF protection of live requests depends on the installed LiveComponent version and is unverified. The spike must confirm it.

### Sanitising
- HTML: safe elements, relative links and media, a maximum input length of 500 000 characters. `class` and the `data-*` attributes needed by an editor are added when that editor exists. `style` is **not** allowed.
- URL: `UrlPolicy` rejects blanks, whitespace and control characters, encoded control characters and schemes outside the allow list (`http`, `https` by default). Relative URLs pass. It does not escape, and does not prevent open redirects or server-side request forgery.
- Design-system components will apply `UrlPolicy` to every `href` and image source they receive.
- Markdown, when `league/commonmark` is installed: nesting limit 100, output sanitised.
- Content security policy: templates will avoid inline script. Inline styles for palettes use `csp_nonce` when `nelmio/security-bundle` is present.

## Usage

```php
if (!$this->authorizer->can(InvoiceAbility::Delete, $invoice)) {
    throw new AccessDeniedException();
}
```

```twig
{{ record.body|bk_sanitize_html }}
```

`bk_sanitize_html` will be the only Beacon filter that marks output as safe. Never apply `raw` to user content.

## Differences and gaps
- Method-exposure attributes are dropped: nothing is callable unless marked.
- Filament permits an operation with no policy; Beacon will refuse it.
- Filament allows `style` and does not sanitise link URLs automatically. Beacon is stricter on both, so rich content may render differently.
- Per-key denial messages (`DenyResponse`, with counts for bulk work) are deferred; `can()` returns only a boolean.
- File name and path traversal rules belong to Form's `FileStorage`.
- Upload endpoints sit behind the firewall, with CSRF protection and a voter check (Form).
- Multi-factor authentication and tenancy isolation belong to Auth.
- `extraAttributes()`, class names and configured styles are developer-trusted.

# Security

Context: Shared · Phase: 1 · Status: built (0.3)

## Filament concept
The framework restricts which server methods a client may call, sanitises HTML, URLs, CSS colors and file names, and leaves custom authorization to the app. Sources: `core/security-and-html-sanitization.md`, `core/helpers-and-macros.md`.

## Laravel mechanics
A Livewire hook returns 403 for unexposed methods, with `#[Exposed]` and `#[Unexposed]` attributes. Symfony's sanitizer is bound in the container and used through `Str` macros. Policies are checked automatically for resources, and a missing policy allows the operation unless strict mode is on.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `Ability` (interface) | A named permission, implemented only by enums; never built from a string |
| Domain | `RecordAbility` (enum) | `ViewAny`, `View`, `Create`, `Update`, `Delete`, `DeleteAny`, `Restore`, `RestoreAny`, `ForceDelete`, `ForceDeleteAny`, `Reorder`, `Replicate`, `Import`, `Export` |
| UI | `Render/UrlPolicy` | Accept or reject a URL against allowed schemes; internal, used by the renderers and `bk_safe_url` |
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
- CSRF protection of live requests has no token: outside test mode the request must carry `X-Requested-With: XMLHttpRequest` and the live `Accept` type, so a forged cross-site form post is refused. Verified in 0.3 by a test that runs the real kernel outside test mode (`LiveComponentTest::testActionNeedsTheAjaxHeader`). It relies on same-origin rules, so CORS must never allow foreign origins; endpoints that are not live need their own protection.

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

## Built in 0.3
- `Ability` (one method, `attribute()`, the string a voter receives), `RecordAbility` (all 14 cases, attributes `beacon.record.<case>`), and `AbilityReference`, which writes an ability as `Class::Case` and reads it back. Reading never builds an object: the class must be an enum implementing `Ability` and the case must exist, else `null`.
- `Authorizer` and `SecurityAuthorizer`. Security is optional at runtime: the adapter takes the authorization checker and token storage as optional references and refuses when either is missing, when there is no token, or when no voter grants. `symfony/security-core` is required; the security bundle is not.
- `HtmlSanitizer` and `SymfonyHtmlSanitizer` (`symfony/html-sanitizer`, now required): safe elements, relative links and media, `http`, `https` and `mailto` links, `http` and `https` media, 500 000 characters at most; no `style`, no `class`.
- `UrlGenerator` and `SymfonyUrlGenerator`: a named route to an absolute path; a routing failure becomes `InvalidArgumentException`.
- `SecurityExtension`: `bk_sanitize_html` (marks its output safe) and `bk_safe_url` (the URL, or `#` when `UrlPolicy` refuses it).
- Modal: `Modal::make()->authorize(Ability, ?string $subject)` and `ModalDefinition::$ability` and `$subject`. The Live `Modal` keeps both in non-writable props, checks the `Authorizer` on every render and on `show()` (so on `beacon:modal:open` too), hides the button and the content when refused, and throws `AccessDeniedHttpException` (403) from `show()`. A forged or unknown ability string refuses. The subject is a string or null, because LiveProp does not support union types.
- `CssColor` (Domain) accepts one hex, keyword or color function and is used for configured palettes; `UrlPolicy` lives in `Shared\UI\Render`, not Domain.
- CSRF of live requests is verified (see above): a request without the AJAX header is refused, a genuine one succeeds.

### Not built
| Item | Phase | Reason |
|---|---|---|
| Markdown sanitising (`league/commonmark`, nesting limit, sanitised output) | 3 | First consumer is the Infolist text entry and Table text columns; Form's Markdown editor is deferred. `HtmlSanitizer` already covers the output step |
| CSP nonces for inline palette styles and the theme script | 4 | Panel's shell emits the first inline script (theme before first paint) and the registered assets; Shared renders no inline script or palette style itself |
| Authorization of other client entry points | 2 | `Tabs` and `Toasts` only change display state and no other `LiveAction` exists; the first one arrives with Action (modal actions) |
| Per-key denial messages (`DenyResponse`, bulk counts) | deferred | `can()` returns a boolean; no owner asks for more yet |

# Notification message

Context: Notification · Phase: 2 · Status: planned

## Filament concept
A fluent `Notification` with title, body, status, icon, colour, duration and action buttons, usable as a toast, a stored record or a live push. Sources: `actions/notifications.md`, `actions/notifications-frontend.md`.

## Laravel mechanics
The builder is also a Blade view component and serializes itself to an array. Buttons are full action objects of which only declarative features survive serialization. Titles and bodies are sanitised HTML.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `NotificationMessage` | Id, title, body, date, status, icon, icon colour, colour, duration, links |
| Domain | `NotificationStatus` | Success, info, warning, danger |
| Domain | `NotificationLink` | Label, URL, method (get or post), new tab, icon, colour, style, close and mark-read flags |
| Domain | `Duration` | Milliseconds or persistent; default 6000 |
| Domain | `NotificationDraft`, `NotificationLinkDraft` | Pre-send objects; may hold lazy values and route references |
| Application | `ResolveNotification` | Evaluate, build URLs and sanitise a draft into a `NotificationMessage` |
| Application | `Port\NotificationSender` | Send a message |
| UI | `Builder\Notification` | `make()`, setters, `toDefinition()` returning a draft |
| UI | `Builder\NotificationLink` | Fluent link builder |
| UI | `Twig\Notification` | One message, as toast or inline list item |

A message is plain data, so it can be stored and published. `toDefinition()` evaluates nothing: closures stay in the draft until `ResolveNotification` resolves them through `ValueEvaluator`, as [value evaluation](../shared/value-evaluation.md) requires. No closure reaches a `NotificationMessage`.

### Defaults by status
| Status | Icon meaning | Announcement |
|---|---|---|
| success | check | polite |
| info | information | polite |
| warning | exclamation | polite |
| danger | cross | assertive when shown as a toast |

Without a status there is no default icon.

## Usage
```php
$draft = Notification::make()
    ->title('Import finished')
    ->body('120 rows imported.')
    ->success()
    ->seconds(8)
    ->links([
        NotificationLink::make('View')->route('import_show', ['id' => $id])->openInNewTab(),
    ])
    ->toDefinition();

$sender->send($resolveNotification($draft));   // both injected
```
`ResolveNotification` will turn `route()` into a URL through the `UrlGenerator` port, whose signature is to be fixed with Shared.

## Differences and gaps
| Topic | Beacon |
|---|---|
| Action objects on a notification | `NotificationLink` only |
| Server closures, modals, forms on buttons | Not possible. Link to a page that hosts the action; it authorizes there |
| Event dispatch buttons | Dropped for now. A link with the close flag covers dismissal |
| Action groups on a notification | Dropped |
| `postToUrl` | Link with method post, rendered as a form with a CSRF token; the target validates it |
| `send()` on the object | Removed. Call `NotificationSender` |
| Free-form status string | Closed enum; use `icon()` and `color()` for variants |
| Custom view and `safeViews()` | Deferred. Overriding the Twig template covers styling, and stored data never names a template |
| `fromArray` on arbitrary input | Only the store and the broadcaster rebuild messages, from validated fields |

- Title and body will pass `HtmlSanitizer` in Application before storage or display. The configured sanitiser should refuse `style` attributes (configuration unverified).
- Link URLs will be limited to relative, `http` and `https`. The Domain object rejects other schemes.
- A post link must be a same-origin URL, so the token never leaves the application.
- Translated text will use the `Label` value object. For stored messages, translation at write time or read time is undecided.
- Test assertions for notifications belong to the Testing context.

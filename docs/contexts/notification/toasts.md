# Toasts and flash delivery

Context: Notification · Phase: 2 · Status: planned

## Filament concept
`send()` queues a toast for the current session. It appears after the current request or on the next page. A host component positions, times and dismisses toasts, and JavaScript can raise them too. Sources: `actions/notifications.md`, `actions/notifications-frontend.md`.

## Laravel mechanics
A cache-backed per-session mailbox, two middleware classes, response headers carrying batch ids, a Livewire host component, Alpine components with Livewire commit hooks, and a global JavaScript API.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `NotificationMessage` | See [notification](notification.md) |
| Domain | `ToastPosition` | Horizontal and vertical alignment |
| Application | `Port\NotificationSender` | Send to the current user |
| Application | `PullFlashNotificationsHandler` | Read and empty the pending queue |
| Application | `Port\FlashQueue` (proposed) | Pull pending messages |
| Infrastructure | `SessionFlashSender` | Session flash bag; implements both ports |
| Infrastructure | `NotifierSender` | Symfony Notifier, for channels outside the page (later) |
| UI | `Live\ToastHost` | Pulls pending messages, renders the stack |
| UI | `Twig\Notification` | One toast |
| UI | TypeScript `toast` controller | Timer, pause on hover and focus, Escape, focus restore, transitions |

### Flow
1. A use case calls `NotificationSender::send()`.
2. The adapter adds the message, as scalar data, to the flash bag.
3. After a redirect, the host in the new page pulls it during render.
4. After a LiveComponent call without redirect, the root component will emit an event so the host re-renders and pulls.

Step 4 relies on LiveComponent events and is unverified. A page component must not depend on the host class beyond that event name.

## Usage
```php
$sender->send($resolveNotification(Notification::make()->title('Saved')->success()->toDefinition()));
```

```twig
{# once, in the layout #}
<twig:Beacon:Notification:ToastHost />
```

Client code will be able to raise a toast by dispatching a DOM event handled by the controller:
```ts
window.dispatchEvent(new CustomEvent('beacon:toast', { detail: { title: 'Copied', status: 'success' } }));
```

## Differences and gaps
| Topic | Beacon |
|---|---|
| Cache mailbox, batches, middleware, headers | Dropped in favour of the session flash bag |
| JavaScript builder classes | Replaced by one DOM event with plain data |
| Server restoration of browser-built toasts | Dropped: browser toasts stay in the browser and are rendered as text |
| Static alignment settings | Bundle or panel configuration |
| Closing from PHP by id | Browser event with the id; API unverified |
| Replacing a toast with the same id | Kept |
| Position animation of the stack | Deferred |

- The queue will be capped (50 pending messages).
- Concurrent requests on one session could lose or repeat a toast, depending on session locking. To be tested.
- Stateless firewalls have no flash bag; the adapter must not fail silently there.
- Workers and console commands have no session. They need [stored notifications](database-notifications.md).
- Toasts with a duration pause on hover and focus; transitions respect reduced motion.
- Only danger toasts use an assertive live region.

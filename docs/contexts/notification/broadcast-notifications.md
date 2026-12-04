# Broadcast notifications

Context: Notification · Phase: 5 · Status: deferred

## Filament concept
A notification is pushed to a user's open tabs and shown as a toast, typically when background work finishes. The stored inbox can be told to refresh the same way. Sources: `actions/broadcast-notifications.md`, `actions/database-notifications.md`.

## Laravel mechanics
A queued Laravel notification on the broadcast channel, private channels authorized in `routes/channels.php`, a websocket service and Laravel Echo in the browser.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `NotificationMessage`, `RecipientId` | Payload and target |
| Application | `BroadcastNotificationHandler` | Sanitise and publish |
| Application | `Port\NotificationBroadcaster` | Live delivery |
| Infrastructure | `RealtimeNotificationBroadcaster` | Uses Shared `RealtimePublisher` |
| Shared | `RealtimePublisher` adapters | Mercure, or null adapter with polling |
| UI | `Twig\ToastStream` | Subscribes the browser to the user's private topic |
| UI | TypeScript `notification-stream` controller | Receive, then hand to the toast controller or refresh the inbox |

### Delivery modes
| Setup | Behaviour |
|---|---|
| Mercure configured | Private update per recipient |
| No Mercure | Nothing is pushed. Use the stored [inbox](database-notifications.md), which polls |

Because the null adapter drops pushes, a message that must not be lost should be stored as well as broadcast.

## Usage
```php
$message = $resolveNotification(
    Notification::make()->title('Report generated')->success()->persistent()->toDefinition(),
);

$store->add($message, $recipient);          // history and polling fallback
$broadcaster->broadcast($message, $recipient);
```

## Differences and gaps
| Topic | Beacon |
|---|---|
| Echo and websocket drivers | Mercure only; other transports through a custom `RealtimePublisher` |
| Channel authorization callback | Mercure subscriber token limited to the user's own topic |
| Per-panel broadcasting switch | Enabled when a publisher is configured |
| Client delay before showing | Not planned |
| Payload from the server | A small data object, rendered as sanitised content |

### Security
- Updates must be private. The subscriber token will be issued only for the current user's topic, after authentication.
- Topic names must not be enumerable or accepted from the browser.
- The payload will carry no secret and no unsanitised HTML.
- Logout and user switching must drop the subscription.

### Unverified
- Token format and API of `symfony/mercure-bundle`, including private topic cookies (see [risks](../../architecture/risks.md)).
- Whether `symfony/ux-notify` or Turbo Streams is a better transport for the browser side.
- The signature of `RealtimePublisher`, in particular whether it expresses private topics. Shared defines it.

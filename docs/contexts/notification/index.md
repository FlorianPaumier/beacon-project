# Notification context

![Illustration for the notification context](../../images/contexts/notification.webp)

Namespace: `Devgeek\BeaconAdmin\Notification\<Layer>`. Nothing here is built.

## Responsibility

Notification will own messages shown to users, their delivery (toast, stored inbox, live push) and their storage. It is a leaf context: its buttons are `NotificationLink` value objects, never actions.

## Allowed dependencies

Notification and Shared. See [contexts](../../architecture/contexts.md).

## Ports

| Port | Owner | Status | Used for |
|---|---|---|---|
| `NotificationSender` | Notification | listed in [ports](../../architecture/ports.md) | Send a notification |
| `NotificationStore` | Notification | listed | Persist and read |
| `NotificationBroadcaster` | Notification | listed | Live delivery |
| `RealtimePublisher` | Shared | listed | Used by the broadcaster |
| `HtmlSanitizer` | Shared | listed | Title and body |
| `JobDispatcher` | Shared | listed | Deferred delivery |
| `Authorizer` | Shared | listed | Inbox actions |
| `ValueEvaluator` | Shared | listed | Lazy builder values |
| `RecipientProvider` | Notification | **proposed** | Identify the current user without depending on Auth |
| `FlashQueue` | Notification | **proposed** | Pull pending toasts |

## Pages

| Page | Concept | Phase | Status |
|---|---|---|---|
| [notification](notification.md) | Message, status, links | 2 | planned |
| [toasts](toasts.md) | Flash delivery and the toast host | 2 | planned |
| [database-notifications](database-notifications.md) | Stored inbox and bell | 5 | deferred |
| [broadcast-notifications](broadcast-notifications.md) | Live push | 5 | deferred |

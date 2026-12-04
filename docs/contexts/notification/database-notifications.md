# Database notifications

Context: Notification · Phase: 5 · Status: deferred

## Filament concept
Notifications persisted per user and listed in a slide-over opened from a bell with an unread count. Users mark them read or unread, delete one or clear all. Source: `actions/database-notifications.md`.

## Laravel mechanics
Laravel's `notifications` table and `Notifiable` trait, a queued database channel, and a Livewire component that polls or listens through Echo.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `StoredNotification` | Message, recipient id, created and read dates |
| Domain | `RecipientId` | Opaque user identifier |
| Application | `StoreNotificationHandler` | Sanitise and persist for one or many recipients |
| Application | `ListNotificationsHandler`, `CountUnreadHandler` | Paginated reads |
| Application | `MarkAsReadHandler`, `MarkAsUnreadHandler`, `DeleteNotificationHandler`, `MarkAllAsReadHandler`, `ClearNotificationsHandler` | Inbox actions |
| Application | `Port\NotificationStore` | Every method takes the recipient |
| Application | `Port\RecipientProvider` (proposed) | Current recipient |
| Infrastructure | `DoctrineNotificationStore` | Bundle entity; migration provided by the host application |
| Infrastructure | `SecurityRecipientProvider` | Symfony security token |
| UI | `Live\NotificationInbox` | Bell, count, slide-over, polling |
| UI | `Twig\Notification` | Inline item |

### Inbox actions are server actions
For each call the handler will:
1. take the recipient from `RecipientProvider`, never from the browser;
2. reload the notification by id through a query scoped to that recipient;
3. ask `Authorizer` for the ability on the reloaded record;
4. apply the change.

Bulk operations (mark all, clear) will authorize the operation and be restricted to the recipient by the query. Whether they must also check each row is for the architecture owner to confirm.

`Live\NotificationInbox` is the only bell component. Panel will place it in the top bar or sidebar. Panel may use Notification; the reverse is forbidden.

## Usage
```php
$store->add(
    $resolveNotification(Notification::make()->title('Export ready')->success()->toDefinition()),
    new RecipientId($user->getUserIdentifier()),
);
```

```twig
<twig:Beacon:Notification:Inbox pollingInterval="30s" />
```
Whether application code calls the store directly or a `NotificationSender` adapter with a recipient argument depends on the sender's signature, which [ports](../../architecture/ports.md) does not fix.

## Differences and gaps
| Topic | Beacon |
|---|---|
| Framework notifications table | Own entity with a versioned data column |
| `format` marker to filter rows | Not needed |
| Closing an item deletes it | Kept, as an explicit delete action |
| Marking read from a button | Link flags on `NotificationLink`; the follow-up request goes through the handler above |
| Paginated 50 per page | Always paginated; the unpaginated option is dropped |
| Lazy loading | Items are read only while the slide-over is open |
| Polling | Every 30 s by default, `null` disables |

- Writes for many recipients will be batched, through `JobDispatcher` when large.
- Stored data is re-validated and re-sanitised when read.
- A stored link may point to something the user can no longer access; the target authorizes.
- Retention and pruning are not designed.
- Persistent user identifiers (identifier string or database key) need a decision with Auth.

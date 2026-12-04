# Ports and adapters

Ports live in `<Context>/Application/Port`. All names are proposals.

| Port | Context | Purpose | Adapters |
|---|---|---|---|
| `ValueEvaluator` | Shared | Resolve literal or closure values | Argument-resolver chain |
| `ServiceArgumentResolver` | Shared | Inject services into closures by type | Container locator |
| `Authorizer` | Shared | `can(Ability $ability, mixed $subject)`; `Ability` is a Shared Domain interface, implemented by enums | Symfony `AuthorizationCheckerInterface` |
| `ValueFormatter` | Shared | Format dates, numbers, money and relative times | `ext-intl` |
| `RealtimePublisher` | Shared | Push updates | Mercure; null adapter with polling |
| `UrlGenerator` | Shared | Build URLs from definitions | Symfony router |
| `HtmlSanitizer` | Shared | Sanitise user HTML | `symfony/html-sanitizer` |
| `JobDispatcher` | Shared | Run work later | Messenger; synchronous |
| `NotificationSender` | Notification | Send a notification | Session flash, Notifier |
| `NotificationStore` | Notification | Persist and read notifications | Doctrine |
| `NotificationBroadcaster` | Notification | Live delivery | Through `RealtimePublisher` |
| `ModalFormFactory` | Action | Build a modal's form | Implemented by Form |
| `ModalForm` | Action | Interface of a built modal form: validate submitted data | Implemented by Form |
| `ValueValidator` | Form | Validate one value against a `RuleSet` | Symfony Validator, in Form UI beside the constraint registry |
| `FileStorage` | Form | Temporary then permanent storage | Local filesystem; Flysystem |
| `OptionsProvider` | Form | Paginated options with an explicit label | Doctrine; array |
| `TableDataSource` | Table | Filtered, sorted, bounded rows | Doctrine; array |
| `TableCriteriaProvider` | Table | Mandatory storage-neutral criteria that scope a table | Implemented by Resource |
| `NavigationContributor` | Panel | Add menu entries | Implemented by Resource |
| `GlobalSearchProvider` | Panel | Search results | Doctrine; custom |
| `RecordStore` | Resource | Load, save, delete records through the scoped query | Doctrine |

## Context-specific ports

Introduced by concept pages. The page that uses a port defines it; signatures are not final.

| Context | Ports |
|---|---|
| Shared | `FileUrlResolver`, `TransactionRunner`, `ActorContext`, `TenantContext` |
| Schema | `SubtreeValidator` (implemented by Form), `SchemaRecordResolver` (reload a schema's record through the host's scoped query) |
| Notification | `RecipientProvider`, `FlashQueue` |
| Action | `ActionRecordResolver`, `SelectionResolver`, `RecordMutator`, `ActionThrottle`, `ActionEventPublisher` |
| Form | `ValueLookup`, `FileTargetResolver`, `EntityFieldMetadata` |
| Infolist | `RelatedStateProvider` |
| Table | `TableStateStore`, `CellWriter`, `RowOrderWriter` |
| Widget | `WidgetPageContextProvider` (no Table types; implemented by Resource and Panel), `WidgetTableStateProvider` (implemented by Resource only) |
| Panel | `UserMenuContributor`, `PanelPlugin`, `RenderHookContributor`, `RouteContributor`, `AvatarProvider` |
| Resource | `EntityInspector`, `CriteriaScope` (implemented by hosts) |
| Auth | `AccountStore`, `AccountMailer`, `PasswordResetTokens`, `EmailVerifier`, `MultiFactorProvider`, `TenantDirectory` |
| Transfer | `SpreadsheetReader`, `SpreadsheetWriter`, `TransferRunStore`, `TransferFileStore`, `ImportTarget` |
| Testing | `SentNotificationLog`, `DispatchedJobLog` |

This is a large surface. Each phase should confirm that a port has a real second adapter or a testing need before creating it.

## Authorization

`Authorizer` is the single entry point. Abilities are enum cases implementing `Ability`, never objects built from a string. Shared will ship the `RecordAbility` enum; Resource will ship an abstract `ResourceVoter`. Every server action checks permission again, on a record reloaded through the scoped query.

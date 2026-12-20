# Upgrading an early action host

This comparison uses development commit `236ed03` and the 0.52 evaluation tree. There was no published 0.9 tag available for the comparison.

## Name the initial form values

The modal adapter requires a string-keyed array. The earlier runner passed positional lists through to the form factory. The current runner throws `UnexpectedValueException` before the factory receives them. The keys must match the field names in the schema.

Before

```php
$edit->fillForm(static fn (): array => ['original@example.test']);
```

After

```php
$edit->fillForm(static fn (): array => ['email' => 'original@example.test']);
```

Use the same mapping when the values come from a record. A PHP key such as `'0'` becomes an integer and is rejected. Nested values may still contain lists. No database change is needed. The [fixture](../../tests/Support/ActionPage.php) and [action tests](../../tests/Action/ActionHostTest.php) exercise both forms, invalid input and a corrected submission.

## Check names in LiveComponents

The [ActionHost trait](../../src/Action/UI/Live/ActionHost.php) adds public `refreshActionFields()` and protected `executeAction()`. Check for same-named methods in your class or other traits before upgrading. Rename unrelated handlers and update their callers. Overriding these methods can bypass synchronization or execution. The trait also reserves a private `triggerRecords` property for rendering. Keep record lookup and authorization on the server when an action runs.

Default labels for create, edit, delete, restore, duplicate and view now use the Beacon translation catalogue. Set an explicit action label if the host requires different wording.

## Other signature changes

- The [Tabs builder](../../src/Schema/UI/Builder/Tabs.php) adds `wizard()`. The [definition](../../src/Schema/Domain/TabsDefinition.php) adds a public wizard property and a trailing optional constructor parameter defaulting to false. Existing positional arguments keep their order.
- [StimulusId](../../src/Shared/UI/StimulusId.php) adds the PANEL constant. Rebuild assets when installing from source.

## Comparison scope

On PHP 8.5 the two source trees were loaded in separate processes with the same dependencies. Reflection compared 2,441 entries across 242 types, including type modifiers and ancestry, public and protected methods, property declarations and constants. The six differences are listed above. No existing public method was removed from this set. This comparison does not cover behavior, PHPDoc generics or every exception path.

All 250 types in the [working-tree 0.9 inventory](../releases/0.9.0-api.md) appear in the [evaluation public inventory](../releases/0.50.0-api.md). Eight of those 250 were absent from the earlier Git commit and therefore have no historical signature comparison. They are Accounts, Entry, InboxReader, PanelPlugin, RecordStore, TableDataSource, TableHost and AssertsAdmin.

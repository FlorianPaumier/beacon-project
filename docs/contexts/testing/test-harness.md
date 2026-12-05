# Test harness

Context: Testing · Phase: 1 (page recipes: 4) · Status: built (0.3)

## Filament concept
UI tests drive server components directly, authenticated, with recipes for list, create, edit, view and relation pages. Sources: `core/testing.md`, `core/testing-overview.md`, `core/testing-resources.md`.

## Laravel mechanics
Pest or PHPUnit with Livewire's `Testable`, extended by macros that each package registers. `actingAs()` authenticates; facade calls select the panel and tenant. Resource pages and relation managers are Livewire components. The repository uses Pest Browser for browser tests.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| UI | `BeaconTestCase` | Optional base over `WebTestCase` |
| UI | `InteractsWithBeacon` | Trait: `beaconPage(string $pageClass, array $parameters = [])` |
| UI | `PageTester` | Fluent wrapper around the LiveComponent test helper, giving the assertions of the sibling pages |
| Infrastructure | recording fakes | See [index](index.md) |

- The base will be Symfony's `InteractsWithLiveComponents`. Its method names and its behaviour on denied or invalid requests are unverified for the planned version.
- Requests will go through the kernel, so firewalls, voters and validation run as in production.
- Authentication: `actingAs($user)` on the tester. Selecting a panel is a parameter; tenancy is deferred.
- Database isolation: DAMA DoctrineTestBundle. Data: Foundry.
- Definitions and builders need no kernel: test them with plain PHPUnit.
- Browser behaviour (controllers, focus, drag) needs Panther.

### Test hooks
Assertions must not depend on CSS classes or translated text. Templates will emit stable attributes, which are part of this contract:

| Attribute | On |
|---|---|
| `data-bk-key` | Any component with a key |
| `data-bk-record` | A table row or repeater item |
| `data-bk-column` | A table cell |
| `data-bk-action` | An action trigger |

### Page recipes

| Page | Parameters | Submit action | Typical checks |
|---|---|---|---|
| List | none | none | Records seen, search, sort, filter, bulk delete |
| Create | none | `create` | Validation errors, notification, redirect, row stored |
| Edit | record id | `save` | State filled, saved, delete action |
| View | record id | none | Entry values |
| Relation manager | owner id, owner page class | table actions | Related records only |

Page and action names are decided by Resource.

## Usage

```php
final class CreateInvoiceTest extends WebTestCase
{
    use InteractsWithBeacon;

    public function testNumberIsRequired(): void
    {
        $this->beaconPage(CreateInvoice::class)
            ->actingAs(UserFactory::createOne())
            ->fillForm(['number' => ''])
            ->call('create')
            ->assertHasFormErrors(['number'])
            ->assertNotNotified();
    }
}
```

`CreateInvoice` and `UserFactory` are host classes. The user object passed to `actingAs()` may need unwrapping, depending on the Foundry version (unverified).

## Differences and gaps
- PHPUnit only. Pest users can call the same trait; no Pest plugin is planned.
- Helpers are a wrapper object, not methods injected into the framework's tester.
- Selecting among several panels depends on Panel's design; multiple panels are deferred.
- No equivalent of asserting that a nested component class was rendered is planned beyond `data-bk-key`.
- Every page must be tested as a forbidden user too. A helper `assertForbidden()` will cover both page load and live actions, if the test helper exposes the status code.
- Accessibility checks in browser tests need a tool that is not chosen.
- Built in 0.3: only the kernel-level part. `Testing\UI\RendersDefinitions` renders any definition with `bk_render()` in the host's kernel (`BeaconAdminBundle` and `TwigBundle` registered). `BeaconTestCase`, `InteractsWithBeacon`, `PageTester`, authentication, recording fakes and the `data-bk-*` hooks wait for the page work of phase 4. The bundle never loads `src/Testing` as services; PHPUnit and `symfony/framework-bundle` come from the host's development dependencies.

### Not built
Phase 1 is the kernel-level part, which is built. Everything below needs pages that do not exist before phase 4, or the contexts that fake.

| Item | Phase | Reason |
|---|---|---|
| `BeaconTestCase`, `InteractsWithBeacon`, `PageTester`, `actingAs()`, `assertForbidden()` | 4 | They drive a Resource or custom page through the live component test helper; no page class exists before Panel and Resource |
| `data-bk-key`, `data-bk-record`, `data-bk-column`, `data-bk-action` hooks | 4 | The renderers use `id` attributes today; the hooks arrive with the first page and table markup, so that one contract covers them all |
| Recording fakes (`NotificationSender`, `JobDispatcher`, `FileStorage`) | 5 | Each needs its port, which Notification, Form and Shared's job port bring (phases 2 and 5) |
| Page recipes for list, create, edit, view and relation pages | 4 | Resource decides the page and action names |
| Panther accessibility and browser checks | 4 | Needs the application shell; the tool is not chosen |
| Pest plugin, several panels, tenancy | deferred | Not planned |

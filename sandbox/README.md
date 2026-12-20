# Beacon Supply

As an editor, open an order and choose Products to attach or detach a product. Detaching leaves the catalog and other orders unchanged. Readers cannot access this tab or its picker.

Run `sh sandbox/bin/start` from the repository root with PHP 8.4+, PDO SQLite, Intl, Composer and a filesystem that supports symbolic links. The first run downloads dependencies and seeds the local store. Visit [the login page](http://127.0.0.1:8196/login). Stop the server with Ctrl+C.

On ExFAT, copy the bundle and sandbox to a local filesystem first. From the repository root on macOS run

```sh
demo=$(mktemp -d)
rsync -a --exclude='._*' --exclude=vendor --exclude=var --exclude=node_modules composer.json src config assets translations templates sandbox "$demo/"
sh "$demo/sandbox/bin/start"
```

Use the password `beacon-demo` with any of these local accounts. Never expose this development server publicly.

| Username | Permissions |
|---|---|
| admin | View, create, edit and delete |
| editor | View, create and edit |
| reader | View and search |

The Users listing contains sample staff records. Authentication uses independent in-memory accounts. Visit Products to try the form modal and detail page, Returns for an empty table and Component gallery for UI examples. Try an empty required name to trigger validation.

Startup runs `php sandbox/bin/reset.php --upgrade`. It seeds a missing records table and upgrades existing tables for attachments, order links, archived categories and stock notes. Existing stores stay empty if you deleted their records.

To check the development build, stop the demo server and run these commands from the sandbox directory with Node.js 24 and npm installed.

```sh
npm ci
npx playwright install chromium
npm test -- --config=playwright.owner.config.js
```

The check starts the normal development server on port 8196 and signs in as each demo user. It opens and dismisses the create dialog without saving, verifies store and transfer permissions, and checks that test-only registration is unavailable. Startup runs the usual schema upgrade. The separate `npm test` command uses port 8197 and resets only the test database.

Run `php sandbox/bin/reset.php --reset` only to replace the local demo records and notifications and remove transfer history and downloads. Omitting the option has the same destructive effect. The browser suite uses a separate test database and port 8197.

## Browser tests

After installing the app, run these commands from its sandbox directory with Node and npm.

```sh
npm ci
npx playwright install chromium
npm test
```

Playwright covers login, navigation, CRUD, permissions and screenshots of the dashboard, product list, detail, create, edit, returns and gallery at 375, 768, 1280 and 1440 pixels. The tests also exercise account-specific preferences, Escape, logout and the gallery in dark and Monokai themes. The initial snapshots use macOS Chromium. Review image differences before accepting intentional changes with `npm test -- --update-snapshots`. Other operating systems need their own reviewed snapshots.

## More workflows

Open Profile from the account menu to switch between English and French. Admin also has a link to product imports and exports. Visit /admin/reporting for lazy widgets, filters and charts. Press Command+K or Control+K for global search. Try saving a named product view from the account menu.

The tests include an axe scan and macOS Chromium visual comparisons. Run php bin/benchmark.php to check the query and memory budgets on an isolated in-memory database. Reset also removes local transfer history and downloads.

The fixed tenant example lives at /admin/stores/north and /admin/stores/south. The editor has north access, the administrator has both and the reader has neither. The scoped stock listings are registered by [Stores](src/Stores.php). Run `php sandbox/bin/reset.php --add-stores` to populate only empty stores on an existing installation.

Open Inventory overview for the current store’s searchable stock widget. Manage stock returns to that store’s editable resource. Switch tenant as admin to compare the two catalogs with separate search state.

Turbo Drive is opt-in for sidebar navigation. Full-page editors use native navigation to preserve the dirty form guard. The sandbox disables Turbo snapshot caching and prefetching on panel pages.

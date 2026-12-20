# Upgrading Beacon

[0.9.0](../releases/0.9.0.md) is the initial comparison point. Before upgrading, compare your host integrations against the [API inventory](../releases/0.9.0-api.md). Run the host's authorization and CRUD tests with the new bundle before deployment.

Each breaking release must include a guide named after the source and target minor versions, such as `0.10-to-0.11.md`. Show the previous and replacement code, required configuration or data changes, and how to verify the migration.

See the [0.10 to 0.11 resource migration](0.10-to-0.11.md).

## Evaluating the current working tree

After migrating positional resource factories, regenerate client assets if building from source. Keep existing RecordStore implementations or adopt [batch retrieval](../releases/0.48.0.md). Existing password and inbox integrations can opt into ProfileSettings and NotificationCenter independently.

Before the download-expiry change, a completed SQLite export could be downloaded indefinitely. After the change, regenerate old exports through Transfers::start and export. Existing rows without expiry metadata are unavailable. Do not give historical files a fresh expiry automatically.

Back up local sandbox data before running the fixture reset. Install dependencies from the new lockfiles, reinstall the import map, clear the host cache and test authorization with admin, editor and reader accounts. Confirm that the same private uploads and host-specific URL scopes are still enforced.

To keep existing demo data, use `php sandbox/bin/reset.php --upgrade` after installing dependencies. Use `--add-stores` to seed empty inventory panels. Both operations can be repeated. Verify the migration in memory with `php sandbox/tests/fixtures.php`. These commands apply only to the reference application.

## Upgrade from the early action host

Review the [signature changes and modal form migration](action-host-to-evaluation.md) before upgrading a host that uses ActionHost.

The last local development commit before the evaluation work, `236ed03`, includes the modal action host. Existing actions keep their builder calls, ability enum, record requirement and confirmation settings. A host that adds a panel also needs to rebuild the compiled router after registering its panel routes and stores.

Previously a host with only modal actions could warm its cache immediately after installing dependencies. To deploy with the new panels, clear stale definitions without warming them, register the panel and its services, then compile the final configuration. For example, in a staged deployment with the new package installed and host configuration ready to be applied, run

```sh
APP_ENV=prod APP_DEBUG=0 php bin/console cache:clear --no-warmup
# Apply panel routes, services and store configuration here.
APP_ENV=prod APP_DEBUG=0 php bin/console cache:clear --no-warmup
APP_ENV=prod APP_DEBUG=0 php bin/console cache:warmup
APP_ENV=prod APP_DEBUG=0 php bin/console router:match /admin/product
```

Keep the environment and debug setting consistent between cache warmup and HTTP requests. In the upgrade test, mixing debug and non-debug kernels in the same dev cache left the compiled matcher without the new route on both Symfony versions. The production cache is separate from the development console used for the makers.

Replace the example path with a real resource. Check the anonymous HTTP response as well. A missing route can return 404 even when the development console lists it. Test an authorized request before switching traffic.

From a Git checkout containing the baseline commit, run `sh tools/smoke-install.sh 7.4 --upgrade` and repeat with `8.1` and `8.2` on the [corresponding PHP versions](../releases/0.51.0.md). The script installs an archived snapshot under a local Composer version alias, warms the host cache, upgrades the same host and checks an unchanged archive action on both sides. It then tests installation, discovery, anonymous access and the optional Messenger integration. These aliases are local test inputs. The evaluation ZIP omits Git history, so the upgrade smoke test requires a checkout containing the baseline commit.

# Deptrac

Not installed yet; Phase 0 adds it. These sketches are **untested**. In particular, verify that `classNameRegex` layers match vendor classes outside `paths`, and confirm the current package version.

Two configurations run. A dependency must pass both.

## `deptrac.layers.yaml`

```yaml
deptrac:
  paths: [./src]
  layers:
    - { name: Domain, collectors: [{ type: directory, value: 'src/[^/]+/Domain/.*' }] }
    - { name: Application, collectors: [{ type: directory, value: 'src/[^/]+/Application/.*' }] }
    - { name: Infrastructure, collectors: [{ type: directory, value: 'src/[^/]+/Infrastructure/.*' }] }
    - { name: UI, collectors: [{ type: directory, value: 'src/[^/]+/UI/.*' }] }
    - { name: Wiring, collectors: [{ type: classNameRegex, value: '#^Devgeek\\BeaconAdmin\\(BeaconAdminBundle|DependencyInjection)#' }] }
    - { name: Symfony, collectors: [{ type: classNameRegex, value: '#^Symfony\\#' }] }
    - { name: Doctrine, collectors: [{ type: classNameRegex, value: '#^Doctrine\\#' }] }
    - { name: Twig, collectors: [{ type: classNameRegex, value: '#^Twig\\#' }] }
    - { name: Vendor, collectors: [{ type: classNameRegex, value: '#^(League|OpenSpout)\\#' }] }
  ruleset:
    Domain: ~
    Application: [Domain]
    Infrastructure: [Application, Domain, Symfony, Doctrine, Twig, Vendor]
    UI: [Application, Domain, Symfony, Twig]
    Wiring: [Domain, Application, Infrastructure, UI, Symfony, Doctrine, Twig, Vendor]
```

The `Vendor` layer is for third-party libraries used behind ports (Mercure falls under `Symfony`). It is untested, and its namespace list must grow with each adapter.

## `deptrac.contexts.yaml`

One layer per context, collected with `{ type: directory, value: 'src/<Context>/.*' }`. The ruleset mirrors the [context graph](contexts.md):

```yaml
  ruleset:
    Shared: ~
    Schema: [Shared]
    Notification: [Shared]
    Action: [Shared, Schema, Notification]
    Form: [Shared, Schema, Action]
    Infolist: [Shared, Schema, Action]
    Table: [Shared, Schema, Action, Form]
    Widget: [Shared, Schema, Action, Table]
    Panel: [Shared, Schema, Action, Notification, Form, Widget]
    Resource: [Shared, Schema, Action, Notification, Form, Infolist, Table, Widget, Panel]
    Auth: [Shared, Schema, Action, Notification, Form, Panel]
    Transfer: [Shared, Schema, Action, Form, Table, Notification]
    Testing: [Shared, Schema, Notification, Action, Form, Infolist, Table, Widget, Panel, Resource, Auth, Transfer]
```

## What Deptrac cannot check

- Test helpers: `Testing/UI` needs PHPUnit and Symfony test classes allowed, and `Testing` must stay out of production services.
- Domain classes being `final readonly`: a PHPUnit architecture test will cover it.
- One context's Infrastructure using another's: code review.

# Clusters

Context: Panel · Phase: deferred · Status: deferred

## Filament concept

A cluster groups related resources and pages under one menu entry with its own sub-navigation, URL prefix and breadcrumb. Source: `panels/clusters.md`.

## Laravel mechanics

A cluster is a special page class. Members point to it with a static property, discovery collects them, route names and URLs are prefixed, and members leave the main menu. Opening the cluster redirects to the first accessible member.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ClusterDefinition` | Key, slug, label, icon, group, sort, sub-navigation position |
| Application | `ResolveCluster` | Finds accessible members and the first target |
| Infrastructure | `PanelRouteLoader` | Prefixes member paths and route names |
| UI | `AbstractCluster` | Host class; autoconfigured service |
| UI | `Controller/ClusterRedirectController` | Redirects to the first accessible member |

A page or resource will name its cluster by class string in its definition. Resource entries arrive through `NavigationContributor` carrying the cluster key, so Panel groups them without knowing what a resource is.

## Usage

```php
final class SettingsCluster extends AbstractCluster
{
    public function configure(): Cluster
    {
        return Cluster::make('settings')
            ->label('Settings')
            ->icon('lucide:settings')
            ->subNavigationAtTop()
            ->sort(99);
    }
}
```

```php
final class ProfileSettingsPage extends AbstractPage
{
    public function cluster(): ?string
    {
        return SettingsCluster::class;
    }
}
```

```twig
<twig:Beacon:Panel:SubNavigation :entries="page.subNavigation" />
```

## Behaviour

- The cluster entry appears only if the user may access at least one member.
- The redirect target is the first member that passes the authorization check, using the same filtered list as the menu.
- If no member is accessible, the cluster URL answers with access denied.
- Member breadcrumbs start with the cluster label.
- Members may use groups and parents inside the cluster sub-navigation.

## Security

A cluster adds no protection of its own. Each member keeps its checks on route and on every live action. A user who types a member URL gets the member's decision, not the cluster's.

## Differences and gaps

- Moving a resource into a cluster will change its URLs and route names. Because links are generated from definitions, only external bookmarks break.
- Nested clusters are not planned.
- Until clusters exist, navigation groups and parent entries cover the grouping need.
- The route loader contract must let a cluster prefix resource routes that Resource loads. This depends on the proposed route extension point described in [routing](routing-and-security.md) and is unverified.
- No generator is planned before the feature.

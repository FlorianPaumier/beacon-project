# Risks

| Risk | Effect | Mitigation |
|---|---|---|
| Builder plus definition | Twice the API surface | Generic definitions with typed options where components behave alike |
| Closures in definitions | Definitions cannot be serialized | Rebuild from PHP classes on every request |
| No `clone with` on PHP 8.4 | Boilerplate | Explicit `withX()` only where needed |
| Compile to Symfony Form may not cover all behaviour | Leaks or missing features | Phase 0 spike |
| Large live forms | Heavy payloads, latency | Measure during the spike |
| Deptrac vendor layers untested | False confidence | Plant a violation in Phase 0 and require a failure |
| `ux-upload` and `ux-pagination` experimental | API churn | Keep behind ports |
| TypeScript is not compiled by AssetMapper | Host apps would need a build step | Ship compiled JavaScript (proposed) |
| Mercure bundle token format unverified | Broken live updates | Verify in the spike; polling fallback |
| Filament reference may contain errors | Wrong design | Check facts against Filament source before building |
| Parallel work on shared files | Merge conflicts | Per-context DI config, CSS file and TypeScript folder; merge one at a time |
| Existing 1.x releases on Packagist | `0.1.0` ranks below them | Check before publishing |

# Deptrac

Run with `make deptrac` (or `composer deptrac`); `make check` and CI include it. Two configurations run and a dependency must pass both:

- [`deptrac.layers.yaml`](../../deptrac.layers.yaml): Clean Architecture layers. Uncovered vendor classes fail, so a new third-party namespace must be added to a layer.
- [`deptrac.contexts.yaml`](../../deptrac.contexts.yaml): mirrors the [context graph](contexts.md).

## What Deptrac cannot check

- Test helpers: `Testing/UI` is the separate `TestingUI` layer, allowed PHPUnit and Symfony test classes. `Testing` must stay out of production services; `tests/Architecture/TestingIsNotAServiceTest` checks the bundle never loads it.
- Domain classes being `final readonly`: `tests/Architecture` covers it.
- One context's Infrastructure using another's: code review.

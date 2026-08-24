# Documentation

This folder contains the backend conventions and maintenance notes that support
the refactor tracked in
[`laravel-api-codex-refactor-guide.md`](../laravel-api-codex-refactor-guide.md).

Documents:
- [`project-overview.md`](./project-overview.md)
- [`backend-architecture.md`](./backend-architecture.md)
- [`controller-guidelines.md`](./controller-guidelines.md)
- [`service-and-helper-guidelines.md`](./service-and-helper-guidelines.md)
- [`route-guidelines.md`](./route-guidelines.md)
- [`printing-standard.md`](./printing-standard.md)
- [`query-guidelines.md`](./query-guidelines.md)
- [`adding-new-endpoints.md`](./adding-new-endpoints.md)
- [`scheduler.md`](./scheduler.md)

Notes:
- The refactor guide remains the source of truth for completed slices.
- These docs describe the current preferred direction of the codebase.
- When a module keeps a legacy compatibility path during migration, update the
  docs only after the runtime contract changes.

# Project Overview

## Purpose

This Laravel API supports HR, employee, payroll, task, report, dashboard, and
timekeeping workflows.

The current refactor direction is:
- keep controllers thin
- move reusable business logic into services
- reduce duplicated queries
- standardize print flows
- make shared backend rules easier to reuse safely

## Main Backend Areas

- `app/Http/Controllers/Employee`
  Employee-facing and HR employee records workflows.
- `app/Http/Controllers/Payroll`
  Payroll and attendance-summary workflows.
- `app/Http/Controllers/Reports`
  Report generation and print/export endpoints.
- `app/Http/Controllers/Tasks`
  Approval, scheduling, training, evaluation, and task-oriented modules.
- `app/Http/Controllers/Timekeeper`
  DTR extraction, rendering, utilities, and timekeeping processing.
- `app/Http/Controllers/Dashboard`
  Dashboard analytics and summary endpoints.
- `app/Services/Common`
  Shared reusable logic used across multiple modules.
- `app/Services/Employee`, `app/Services/Tasks`, `app/Services/Dashboard`
  Domain-level service ownership for module-specific workflows.

## Refactor Baseline

The codebase is mid-migration from controller-heavy logic toward service-backed
orchestration. During this transition:
- some legacy controller methods remain as compatibility entry points
- some GET print routes still exist for backward compatibility
- the guide tracker documents what has already been verified safe to skip

## Route Files

- `routes/api.php`
- `routes/denmark-routes.php`
- `routes/utility-routes.php`
- `routes/hr-routes/reports-routes.php`

Use the route files as integration boundaries, but keep non-HTTP logic out of
them and out of controllers.

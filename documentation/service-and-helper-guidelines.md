# Service And Helper Guidelines

## Use A Service When

- logic is reused by more than one controller
- a workflow combines multiple queries and rules
- a controller method is becoming hard to scan
- a module needs a clear reusable entry point

## Common Service Placement

- `app/Services/Common`
  For rules and lookups shared across modules.
- `app/Services/Employee`
  For employee-domain workflows.
- `app/Services/Tasks`
  For task and approval workflows.
- `app/Services/Dashboard`
  For dashboard-oriented queries and summaries.

## Service Design Rules

- keep a service focused on one domain or rule family
- prefer explicit method names over generic catch-all helpers
- return stable shapes expected by the calling controller
- avoid hidden side effects when a method sounds read-only
- keep query logic close to the service that owns the business rule

## Helpers

Helpers are acceptable for small, low-risk, stateless utilities. Do not turn
helpers into a second controller layer or a giant mixed-responsibility class.

## Migration Rule

If an old controller method is still needed for compatibility:
- extract the real logic into a service
- make the controller method delegate to the service
- remove direct controller reuse from other modules

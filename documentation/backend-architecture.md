# Backend Architecture

## Layering

Preferred request flow:

1. Route resolves to a controller method.
2. Controller validates request shape and coordinates the workflow.
3. Service classes perform business logic and shared lookups.
4. Models and query builders handle persistence and retrieval.
5. Controller returns JSON or streams a file/PDF response.

## Ownership

- Controllers own HTTP concerns.
- Services own reusable business rules and multi-step workflows.
- Models own persistence and query-scope opportunities.
- Shared services in `app/Services/Common` should stay focused and composable.
- Domain services in `app/Services/Employee`, `Tasks`, and `Dashboard` should
  keep module-specific workflows out of controllers.

## Current Shared Service Direction

Common shared areas already extracted in this refactor include:
- employee lookups and approver-chain lookup
- attendance calendar rules
- leave and timekeeping credit calculations
- rendered-log preparation and DTR row initialization
- branch/library reference lookups
- dashboard analytics queries

## Compatibility Policy

When refactoring risky paths:
- prefer adding a shared service first
- convert existing controller helpers into thin wrappers only after verification
- keep legacy routes temporarily when frontend contracts still depend on them
- record each verified slice in the refactor guide

## What To Avoid

- controller-to-controller calls
- giant helper controllers as the real business layer
- mixing print preparation, validation, and data writes in one method
- re-creating the same query in multiple controllers

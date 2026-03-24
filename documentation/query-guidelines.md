# Query Guidelines

## Goals

- reduce duplication
- improve readability
- keep shared query rules in one place
- minimize inconsistent filters across modules

## Prefer Extraction When You See

- repeated employee lookups
- repeated signatory lookups
- repeated branch filters
- repeated date-period queries
- repeated approval-chain queries
- repeated holiday or work-suspension checks

## Good Query Refactor Targets

- model scopes for simple repeated filters
- shared services for cross-module query families
- domain services for workflow-specific retrieval

## Query Readability Rules

- avoid long controller methods that build many unrelated queries inline
- use descriptive temporary variables when a query result has business meaning
- keep raw SQL limited to cases where it materially improves clarity or matches a
  database-specific requirement
- when a query shape is reused, centralize it rather than copying the join stack

## Safety Rules

- keep transactional multi-write workflows explicit
- preserve existing response shapes during refactor unless the contract is being
  intentionally changed
- syntax-check every touched PHP file after query extraction

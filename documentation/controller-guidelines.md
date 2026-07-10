# Controller Guidelines

## Role of Controllers

Controllers should:
- accept the request
- validate or normalize request input
- call services or focused local helpers
- return a response

Controllers should not:
- call other controllers for reusable behavior
- contain large duplicated queries
- own cross-module business rules
- mix writes, formatting, and PDF preparation in one long method when the logic
  is reusable elsewhere

## Preferred Pattern

Use this shape for new controller methods:

1. Read and validate request data.
2. Build a small parameter object or array if helpful.
3. Delegate to a service.
4. Return JSON or stream the file response.

## Local Helpers

If logic is used only inside one controller:
- keep it private/protected in the controller when it is small
- move it to a module-local service when it becomes large or shared across
  multiple controller methods

## Compatibility Wrappers

Legacy controller helpers may remain temporarily when:
- the route contract must stay stable
- the controller still exposes an older integration point
- the new service has already become the shared source of truth

When that happens, make the wrapper thin and document the completed slice in the
refactor guide.

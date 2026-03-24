# Route Guidelines

## Route Goals

- use consistent verbs
- keep related modules grouped together
- prefer predictable URI patterns
- keep print endpoints on POST for request-payload-driven blob responses

## Current Route Files

- `routes/api.php`
- `routes/denmark-routes.php`
- `routes/utility-routes.php`
- `routes/hr-routes/reports-routes.php`

## Preferred Patterns

- `GET` for read/list/detail endpoints
- `POST` for create actions and print/export actions with request payloads
- `PUT` or `PATCH` for updates where practical
- `DELETE` for delete actions where supported by the module

## Print Route Migration Rule

For existing GET print endpoints:
- keep legacy GET routes only when an active frontend contract still depends on
  them
- add a POST equivalent that produces the same one-call response
- move shared PDF preparation into an internal method or service

## Naming And Grouping

- keep URI naming consistent inside each module
- avoid mixed singular/plural patterns for the same resource family
- prefer module prefixes over unrelated route scattering
- keep large route files readable by clustering related endpoints together

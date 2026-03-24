# Adding New Endpoints

## Standard Endpoint Workflow

1. Add or update the route in the appropriate route file.
2. Add a focused controller method for the HTTP boundary.
3. Put reusable business logic in a service.
4. Reuse existing shared services before creating a new one.
5. Verify the response shape matches the module conventions.
6. Run `php -l` on all touched PHP files.

## For JSON Endpoints

- validate required inputs early
- keep controller responses consistent within the module
- avoid embedding repeated joins directly in the controller

## For Print Endpoints

- default to `POST`
- build the printable data in one shared method or service
- stream the PDF response directly
- add a legacy GET compatibility route only if an existing consumer needs it

## When To Create A New Service

Create one when:
- logic will be reused across modules
- a controller method is too large
- query duplication is emerging
- a domain needs a stable reusable workflow entry point

## Update Checklist

After landing a verified slice:
- update `laravel-api-codex-refactor-guide.md`
- note what was extracted or standardized
- record the verification scope
- mention any compatibility path that still remains intentionally

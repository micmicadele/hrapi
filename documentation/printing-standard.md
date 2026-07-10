# Printing Standard

## Target Standard

Preferred print behavior:
- one request
- `POST` endpoint
- backend streams the file or PDF directly
- frontend consumes the response as a blob

## Why

This avoids:
- multi-step prepare-then-fetch flows
- query-string-heavy GET print requests
- duplicate print-preparation code

## Print Implementation Pattern

1. Controller receives a `POST` request with the required payload.
2. Controller calls a shared data builder or service.
3. Controller renders the PDF view and streams the result.
4. Legacy GET route, if still needed, delegates to the same internal builder.

## Current Migration Policy

Some modules still keep legacy GET compatibility. During migration:
- do not break working frontend behavior without verifying the consumer
- prefer adding a POST equivalent first
- reuse the same print data builder for GET and POST paths

## Print Data Rules

- centralize signatory lookups when reused
- centralize employee or branch lookups when reused
- keep print-only query shaping out of unrelated controllers when the same shape
  appears elsewhere

## New Print Endpoints

For any new print endpoint:
- default to `POST`
- return the file directly
- keep payload names stable and explicit
- avoid adding a separate prepare endpoint unless there is a real technical need

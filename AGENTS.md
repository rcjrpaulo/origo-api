# AGENTS.md

Guide for coding agents in this repository. `CLAUDE.md` is a symbolic link to this file.

## Context

REST API for **clients** and **plans** with token login, consumed by the front end
[origo-web](https://github.com/rcjrpaulo/origo-web). It was born in 2021 (Laravel 8) and runs on Laravel 13 today. The
behavior and the shape of the responses are the same as in 2021, because the front end depends on them. In December 2026
the route and field names were translated from Portuguese to English, together with origo-web.

The business rules are in `README.md` ("Business rules" section), each one with the file where it lives.

| File | When to read |
| --- | --- |
| `README.md` | Endpoints, business rules and how to start the project |
| `docs/agents/architecture.md` | Before creating or moving code in `app/` or `routes/` |
| `docs/agents/testing.md` | Before writing or changing a test |
| `docs/agents/database.md` | Before touching a migration, model, factory or seeder |
| `docs/agents/skills/*.md` | When planning, implementing, reviewing, testing or simplifying the documentation |

## Language

Code, database, comments, documentation and commits are in English. Text that the end user reads stays in Portuguese: the
refusal to delete a client and the field labels inside the validation messages (`HasPortugueseAttributeLabels`).

## Absolute constraints

1. **The API contract does not change without agreeing it with origo-web.** Route, field name, message order, status and
   JSON shape. Some irregularities are intentional and frozen by the tests:
   - creating and updating a client return the model directly with status 200; showing one returns it inside `data`;
   - the validation message ends with a space;
   - the 403 on delete uses the `errors` key (plural); every other error uses `error`;
   - `links.self` in the listing is the fixed text `link-value`.
2. **Every error on `/api/*` goes out through `ApiExceptionRenderer`.** Do not build error JSON in a controller. The only
   exception is the 403 in `ClientController::destroy`.
3. **The messages in `lang/en/validation.php` are part of the contract**, and so are the field labels in
   `HasPortugueseAttributeLabels`. Do not replace them with the defaults of newer Laravel versions.
4. **Updating a client without `plans` removes all its plans.** It looks like a bug, but it is the documented rule.
5. **Clients and plans are deleted with `SoftDeletes`.** Validation that mentions a plan uses `withoutTrashed()`.
6. **No extra layer on top of Eloquent.** No Repository, no Service that only forwards a call, no DTO class.

## Stack

PHP 8.4 or newer (Docker uses 8.6; CI, 8.5), Laravel 13, Sanctum 4, PHPUnit 13, Pint 1, Larastan 3. SQLite by default,
MySQL optional. There is no Node, no `package.json` and no screens.

## Structure

```
app/Exceptions/ApiExceptionRenderer.php   single format of the API errors
app/Http/Controllers/api/v1/              one controller per resource (Auth, Client, Plan)
app/Http/Requests/                        input validation
app/Http/Resources/                       output format of clients and plans
app/Models/                               relations, casts and entity rules
bootstrap/app.php                         routes, 60 req/min limit and error handler registration
database/                                 migrations, factories and seeders
lang/en/validation.php                    validation messages (contract)
routes/api.php                            every route, prefixed with v1
tests/                                    Unit, Feature and coverage-check.php
```

## Commands

| Command | What it does |
| --- | --- |
| `composer lint` | Checks the formatting (Pint) |
| `composer format` | Fixes the formatting |
| `composer analyse` | Larastan at the maximum level |
| `composer test` | All tests, on in-memory SQLite |
| `composer test:coverage` | Tests with coverage; fails below 99% |

Without PHP on the machine, prefix them with `.githooks/with-php.sh` (`.githooks/with-php.sh composer lint`): it uses the
Docker image `origo-api-coverage`. How to build the image is in `README.md`.

To run a single test: `php artisan test --filter=test_name`.

## Lint, formatting and hooks

- `pint.json`: `laravel` preset plus `declare(strict_types=1)` in every PHP file.
- `phpstan.neon.dist`: level `max`, no baseline and no ignored error. Relations carry the generic type in the PHPDoc.
- `.githooks/`, enabled with `git config core.hooksPath .githooks`:
  - `commit-msg`: Conventional Commits;
  - `pre-commit`: Pint on the PHP files of the commit;
  - `pre-push`: lint, analysis and coverage.

## Git and publishing

- Main branch: `master`. Work on a branch with a PR; CI (`.github/workflows/ci.yml`) runs on the PR.
- Commits in English, in the format `type(scope): description`.
- There is no automatic publishing: the project runs locally or through Docker.
- A formatting-only commit goes into `.git-blame-ignore-revs`.

## Security

- Every new route goes into the `auth:sanctum` group in `routes/api.php`. Only register and login are public.
- Passwords are always hashed and hidden (`#[Hidden]` on `User`). Writable fields are listed in `#[Fillable]`.
- There is no owner or role: any logged-in user changes every client. It is a known limit of the project.
- Known limits, from the OWASP API Security point of view: no per-object authorization (API1), tokens that never expire and
  passwords without a minimum length (API2). Fixing them changes the contract: only on explicit request.
- `.env` is not versioned. The `APP_KEY` in `phpunit.xml` is used by the tests only.

## Definition of Done

- [ ] `composer lint`, `composer analyse` and `composer test:coverage` pass
- [ ] New or changed route really called over HTTP, with the success case and the 401, 404 and 422 errors that apply
- [ ] New or changed rule described in `README.md`, with the file where it lives
- [ ] Existing response is still the same, or the change was agreed with origo-web

# Tests

PHPUnit 13 with in-memory SQLite. No test uses the network, `.env` or the local database.

| Level | Folder | What it covers |
| --- | --- | --- |
| HTTP | `tests/Feature` | The whole route: middleware, validation, database and exact JSON |
| Unit | `tests/Unit` | Model rules and `ApiExceptionRenderer`, case by case |

## Commands

```bash
composer test                                  # everything
php artisan test --filter=ClientTest           # one class or one test
composer test:coverage                         # everything, with coverage
```

## Coverage

Minimum of 99% in Classes, Methods and Lines, checked by `tests/coverage-check.php`. It includes `app/`, `routes/` and
`bootstrap/app.php`. Do not use `@codeCoverageIgnore` or remove a file from `phpunit.xml` to pass. PHPUnit only counts a
class as covered when all its methods are, so one forgotten method brings the Classes number down.

## Conventions

- Names in English, describing the behavior: `test_update_without_plans_removes_every_plan_of_the_client`.
- `RefreshDatabase` in every class that touches the database; data comes from the factories.
- **The whole response is checked** with `assertExactJson`: the body is a contract with origo-web, so an extra field is a
  failure too.
- A refusal also checks the database: after the 422, the record is still as it was.
- Variations of the same rule go into a `#[DataProvider]`, with a name for each case (`invalidStorePayloads`,
  `deleteRuleCases`).
- The expected validation messages keep the Portuguese field labels: that is the text the user reads.

## Helpers

`tests/TestCase.php`:

- `authenticate(?User $user)`: creates a real Sanctum token and sends it in the next calls.
- `useToken(string $token)`: changes the token and forgets the user already resolved. Use it whenever the test switches
  users or revokes a token; without it Laravel reuses the user of the previous call.

The limit of 60 requests per minute applies to the tests. To move time forward, use `$this->travel(61)->seconds()`.

# origo-api

[![CI](https://github.com/rcjrpaulo/origo-api/actions/workflows/ci.yml/badge.svg)](https://github.com/rcjrpaulo/origo-api/actions/workflows/ci.yml)

REST API to manage **clients** and **plans**, with token login. It was written in 2021 as a technical test and is the back end of [origo-web](https://github.com/rcjrpaulo/origo-web) (Nuxt), which consumes these routes.

Updated in **December 2026**: it went from Laravel 8 to Laravel 13 without changing behavior or the shape of the responses. After that, the code, the database, the routes and the field names were translated from Portuguese to English, together with origo-web.

> **Already had a local copy?** The tables and columns were renamed in the original migrations. A database created before the translation has to be recreated (`php artisan migrate:fresh --seed`, which erases its data).

## Technical highlights

- **Contract preserved in the upgrade**: from Laravel 8 to 13, the statuses, messages and shape of the 2021 responses are the same. The tests check the whole JSON of the routes, not just the status.
- **Idiomatic Laravel, no spare layer**: validation in Form Requests, output in API Resources, entity rule in the model and a single error handler.
- **No N+1**: the number of queries of the listing does not depend on the number of clients, and a test guarantees it.
- **Static analysis at the maximum level** (Larastan), no baseline, and `strict_types` in every file.
- **Minimum coverage of 99%** enforced by a script and by CI, with tests that run on in-memory SQLite.

How the pieces fit together and why: [`docs/agents/architecture.md`](docs/agents/architecture.md).

## Stack

| What | Version |
| --- | --- |
| PHP | 8.6 (minimum 8.4) |
| Laravel | 13 |
| Laravel Sanctum (API tokens) | 4 |
| PHPUnit | 13 |
| Laravel Pint (formatting) | 1 |
| Larastan (static analysis) | 3 |
| Database | SQLite by default, MySQL optional |

The project is API only: no front end, no `package.json` and no asset build.

## How to run

### With Docker (no PHP needed on the machine)

```bash
docker compose up --build
```

On the first run the container installs the dependencies, creates `.env`, generates the key, creates the SQLite database and runs the migrations. The API is at `http://localhost:8000` (to use another port: `APP_PORT=8080 docker compose up`).

To load the sample data (user `admin@admin.com` / password `admin`, 3 plans and 18 clients), in another terminal:

```bash
docker compose exec api php artisan migrate:fresh --seed
```

### Without Docker

It needs PHP 8.4 or newer (`mbstring` and `pdo_sqlite` extensions) and Composer.

```bash
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

To use MySQL instead of SQLite, change `DB_CONNECTION` in `.env` and fill in the commented `DB_*` variables.

## How to test

```bash
# with Docker
docker compose run --rm api sh -c "composer install && php artisan test"

# without Docker
php artisan test
```

The tests use in-memory SQLite, so they do not touch the local database.

### Test coverage

`composer test:coverage` runs the tests measuring coverage and **fails if Classes, Methods or Lines fall below 99%** (numbers from the PHPUnit report). Today all three are at 100%.

All the project code is measured: `app/`, `routes/` and `bootstrap/app.php`. None of it is excluded. Only the files that are not project logic are left out: `config/`, `database/` (migrations, factories and seeders), `lang/`, `public/` and `artisan`.

It needs the `pcov` or `xdebug` extension. With Docker, the image with pcov is the `coverage` target of the `Dockerfile`:

```bash
docker build --target coverage -t origo-api-coverage .
docker run --rm -v "$PWD":/app origo-api-coverage sh -c "composer install && composer test:coverage"
```

## Development

| Command | What it does |
| --- | --- |
| `composer lint` | Checks the formatting |
| `composer format` | Fixes the formatting |
| `composer analyse` | Static analysis with Larastan, at the maximum level |
| `composer test:coverage` | Tests with a minimum coverage of 99% |

Enable the Git hooks once, after cloning:

```bash
git config core.hooksPath .githooks
```

They check the commit message (Conventional Commits), the formatting of the changed files and, on push, lint, analysis and coverage. Without PHP on the machine, the hooks use the Docker image `origo-api-coverage` built above. The same goes for the commands in the table: `.githooks/with-php.sh composer lint`.

Architecture, test conventions and rules for contributors (people and AI agents): [`AGENTS.md`](AGENTS.md).

## Endpoints

Every route is under `/api/v1`. The ones marked "Yes" require the header `Authorization: Bearer <token>`, with the token returned by the login.

| Method | Route | Token | What it does |
| --- | --- | --- | --- |
| POST | `/api/v1/auth/register` | No | Creates a user (`name`, `email`, `password`) |
| POST | `/api/v1/auth/login` | No | Returns `{"token": "..."}` (`email`, `password`) |
| GET | `/api/v1/auth/user` | Yes | Returns the user of the token |
| POST | `/api/v1/auth/logout` | Yes | Invalidates the token used in the call |
| POST | `/api/v1/auth/logout-all-devices` | Yes | Invalidates every token of the user |
| GET | `/api/v1/clients` | Yes | Lists clients with their plans, 30 per page (`?page=2`) |
| POST | `/api/v1/clients` | Yes | Creates a client |
| GET | `/api/v1/clients/{id}` | Yes | Shows a client with its plans |
| PUT/PATCH | `/api/v1/clients/{id}` | Yes | Updates a client |
| DELETE | `/api/v1/clients/{id}` | Yes | Deletes a client |
| GET | `/api/v1/plans` | Yes | Lists the plans |

Client fields: `name`, `email`, `phone`, `state`, `city`, `birth_date` (`YYYY-MM-DD`) and `plans` (list of plan ids).

Errors always come back as JSON in the format `{"error": "message"}`, with the matching HTTP status (401 without a token, 404 not found, 422 validation, 429 request limit). The limit is 60 requests per minute.

Outside the API, `GET /` returns the project name and the API address, and `GET /up` is Laravel's health check.

`docs/Insomnia_2021-03-14.json` has an Insomnia collection with examples of every call.

## Business rules

The file where each rule lives is in parentheses.

### Login and tokens

- **Registration**: `name`, `email` and `password` are required and have to be text. The email has to be valid and cannot be already in use by another user. The password is stored hashed, never in plain text, and never appears in the responses. (`RegisterRequest`, `AuthController::register`, `Models/User`)
- **Registering does not log in**: registration returns only the user. To receive a token it is necessary to call the login. (`AuthController::register`)
- **Login**: with the right email and password, the API creates a new token and returns it. Each login creates another token, so the same person can be logged in on several devices. A wrong email or password returns 422 with `The credentials sent are incorrect.` (`LoginRequest`, `AuthController::login`)
- **Tokens do not expire by themselves**: they only stop working after a logout. (`config/sanctum.php`, null `expiration`)
- **Logout** deletes only the token used in the call; the other devices stay logged in. **Logout from all devices** deletes every token of that user, without touching those of other people. (`AuthController::logout`, `AuthController::logoutAllDevices`)
- **Protected routes**: clients, plans, `auth/user` and the two logouts only answer with a valid token. Without a token, or with an invalid or already deleted one, the response is 401 `{"error": "Unauthenticated."}`. (`routes/api.php`, `auth:sanctum` middleware)
- **There is no owner or role**: any logged-in user sees and changes every client. (there are no policies in the project)

### Clients

- **Create**: `name`, `email`, `phone`, `state` and `city` are required and have to be text. `birth_date` is required and has to be a date that exists. (`StoreClientRequest`)
- **Unique email**: two clients cannot have the same email. On update, the client may keep its own email. (`StoreClientRequest`, `UpdateClientRequest`, unique index in the `clients` migration)
- **Update**: `email` is always required, even when it does not change. The other fields are optional; whatever is not sent stays as it was. (`UpdateClientRequest`, `ClientController::update`)
- **Plans of the client**: a client can have several plans and a plan can have several clients. `plans` is optional and, when sent, has to be a list of ids of plans that exist. (`Models/Client::plans`, `Models/Plan::clients`, `client_plan` table, `StoreClientRequest`, `UpdateClientRequest`)
- **The list of plans sent replaces the previous one**. If the update does not send `plans`, the client ends up with no plan. (`ClientController::store` and `update`, `sync`)
- **Who cannot be deleted**: a client from the state of `São Paulo` who has the `Free` plan. The attempt returns 403 with `{"errors": ["Impossível deletar um cliente de plano Free do estado de São Paulo"]}` (this is the only error with the `errors` key, in the plural). The listing already tells this in the `can_delete` field. (`Models/Client::getCanDeleteAttribute`, `ClientController::destroy`, `ClientCollection`)
- **Deleting does not remove it from the database**: the client is only marked as deleted. It disappears from the listing and starts to answer 404, but its email stays reserved and cannot be used by another client. (`SoftDeletes` in `Models/Client`)
- **Listing**: 30 clients per page, each with its plans. (`ClientController::index`)

### Plans

- **Read only**: the API just lists the plans. There is no route to create, change or delete them. The sample plans (`Free` 0, `Basic` 100, `Plus` 187) come from the seeder. (`routes/api.php`, `PlanController`, `PlanSeeder`)
- **A plan deleted in the database** does not show up in the list or in the clients, and cannot be linked to a client. (`SoftDeletes` in `Models/Plan`, `StoreClientRequest`, `UpdateClientRequest`)

### Errors and limits

- **Error format**: errors on `/api/*` go out as `{"error": "message"}`. For validation, the message joins the first error of each field into a single sentence. The status is the one of the error when it is between 400 and 500; any other case becomes 500. (`Exceptions/ApiExceptionRenderer`, registered in `bootstrap/app.php`)
- **Portuguese labels**: the client validation messages name the fields in Portuguese (`The telefone field is required.`), because origo-web shows that text to the user. (`Requests/Client/Concerns/HasPortugueseAttributeLabels`)
- **Limit of 60 requests per minute**: counted per user when there is a token and per IP on the public routes (registration and login). Over the limit, the response is 429 `{"error": "Too Many Attempts."}` until the minute turns. Calls without a token to protected routes are refused before they count. (`bootstrap/app.php`, `throttleApi('60,1')`)
- **Open CORS**: the API accepts calls from any origin, so the front end can run at another address. (`config/cors.php`)

## License

[MIT](LICENSE).

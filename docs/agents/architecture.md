# Architecture

Conventional Laravel: the framework already provides the layers, and the project does not create others.

```
route (routes/api.php)
  -> middleware (throttle, auth:sanctum)
    -> Form Request (validates)
      -> controller (coordinates)
        -> Eloquent model (data, relations, entity rule)
      <- API Resource or model (output format)
  exception at any point -> ApiExceptionRenderer -> {"error": "..."}
```

The model knows nothing about HTTP. The Resource reads the model and does not query the database on its own.

## Where each thing goes

| I need | Goes in | Real example |
| --- | --- | --- |
| To validate input | Form Request | `UpdateClientRequest`: unique email, ignoring the client in the route |
| A rule about one record | Model accessor or method | `Client::getCanDeleteAttribute` |
| A relation | Model | `Client::plans`, `Plan::clients` |
| The output format | Resource | `ClientResource` (one), `ClientCollection` (list, with `can_delete`) |
| To turn an exception into a response | `ApiExceptionRenderer` | Validation becomes a sentence with the first error of each field |
| The logged-in user | `#[CurrentUser] User $user` in the method | `AuthController::logout` |

Controllers have the REST methods and few lines: they receive the Form Request, call Eloquent and return. If a rule shows up
that involves more than one model or an external service, then an action class in `app/Actions` is justified. No rule needs
it today and the folder does not exist.

## Decisions worth knowing

- **`can_delete` in the listing.** The rule reads the `freePlan` relation. `ClientController::index` loads `plans` and
  `freePlan` at once; without that there would be one query per client from São Paulo. The test
  `test_index_does_not_run_extra_queries_for_each_client` protects that count.
- **`Model::preventLazyLoading`** in `AppServiceProvider`: outside production, loading a relation one by one inside a list
  raises an error. Load it beforehand, with `with()` or `load()`.
- **Portuguese labels in the validation messages.** The fields are named in English, but origo-web shows the message to the
  user as it is. `HasPortugueseAttributeLabels` gives the client requests the names that go into the text (`plans.*`
  becomes `planos.0`). It is not in `lang/` because the user registration also has a `name`, with another label.
- **The 403 on delete is not a Policy.** The refusal depends on the client (state and plan), not on who asks. A Policy will
  make sense if the project gains an owner or user role.
- **`ClientCollection` repeats the fields of `ClientResource`** because the list has `can_delete` before `plans`.
  A new field goes into both.
- **The lowercase `api/v1` folders** come from the first version and are part of the namespace. Follow the same path for
  new code in those groups.
- **The request limit** is in `bootstrap/app.php` (`throttleApi('60,1')`), per user or per IP.

## Creating a new resource

Migration, model and factory; Form Requests for creating and updating; controller in `api/v1`; route inside the
`auth:sanctum` group; test in `tests/Feature` covering success, 401, 404 and 422; endpoint and rules in `README.md`.

## References

Official documentation consulted for the decisions above:

- Laravel 13: [directory structure](https://laravel.com/docs/13.x/structure),
  [validation and Form Requests](https://laravel.com/docs/13.x/validation#form-request-validation),
  [authorization](https://laravel.com/docs/13.x/authorization),
  [API Resources](https://laravel.com/docs/13.x/eloquent-resources),
  [loading relations](https://laravel.com/docs/13.x/eloquent-relationships#preventing-lazy-loading),
  [HTTP tests](https://laravel.com/docs/13.x/http-tests)
- Tools: [Pint](https://laravel.com/docs/13.x/pint), [Larastan](https://github.com/larastan/larastan),
  [PHPUnit coverage](https://docs.phpunit.de/en/13.1/code-coverage.html)
- Security: [OWASP API Security Top 10 (2023)](https://api-security.owasp.org/editions/2023/en/0x11-t10)

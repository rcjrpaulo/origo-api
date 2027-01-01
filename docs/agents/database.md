# Database

SQLite at `database/database.sqlite` by default; MySQL through `.env`. The code has to work on both.

```
users 1--n personal_access_tokens     (Sanctum)
clients n--n plans                    (client_plan table)
```

- `clients` and `plans` use `SoftDeletes`. Every Eloquent query already ignores deleted rows; the `exists` validation rule
  does not ignore them by itself: use `Rule::exists(...)->withoutTrashed()`.
- `clients.email` has a unique index that includes deleted rows. That is why the email of a deleted client stays reserved,
  and the `unique` validation rule looks at them too.
- `birth_date` is a `date` in the database and a `Carbon` in the model. It goes out as `YYYY-MM-DD` through the Resources
  and as a full UTC date when the model is returned directly (create and update).
- `Client::freePlan` compares the name in the database. SQLite is case-sensitive; MySQL, with the default collation, is not.

## Changes

- A published migration is not edited: create another one. The only exception was the translation of the tables and columns
  to English in December 2026, made in the original migrations because no deployed database exists. A local database created
  before that has to be recreated.
- When a table changes, change the factory, `#[Fillable]` and, for sample data, the seeder with it. `DatabaseSeederTest`
  checks the seeded content.
- `php artisan migrate:fresh --seed` erases the local database. Run it only when the person asks.

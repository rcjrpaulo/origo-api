# Banco de dados

SQLite em `database/database.sqlite` por padrão; MySQL pelo `.env`. O código precisa funcionar nos dois.

```
users 1--n personal_access_tokens     (Sanctum)
clientes n--n planos                  (tabela cliente_plano)
```

- `clientes` e `planos` usam `SoftDeletes`. Toda consulta por Eloquent já ignora os apagados; regra `exists` de validação
  não ignora sozinha: use `Rule::exists(...)->withoutTrashed()`.
- `clientes.email` tem índice único que inclui os apagados. Por isso o e-mail de um cliente apagado continua reservado, e
  a regra `unique` da validação também olha para eles.
- `data_de_nascimento` é `date` no banco e `Carbon` no model. Sai como `AAAA-MM-DD` pelos Resources e como data completa
  em UTC quando o model é devolvido direto (criar e alterar).
- `Cliente::planoFree` compara o nome no banco. O SQLite diferencia maiúsculas; o MySQL, com a collation padrão, não.

## Mudanças

- Migration já publicada não é editada: crie outra.
- Mudou a tabela, mude junto a factory, `#[Fillable]` e, se for dado de exemplo, o seeder. `DatabaseSeederTest` confere o
  conteúdo do seed.
- `php artisan migrate:fresh --seed` apaga o banco local. Rode só quando a pessoa pedir.

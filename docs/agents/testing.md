# Testes

PHPUnit 13 com SQLite em memória. Nenhum teste usa rede, `.env` ou o banco local.

| Nível | Pasta | O que cobre |
| --- | --- | --- |
| HTTP | `tests/Feature` | Rota inteira: middleware, validação, banco e JSON exato |
| Unidade | `tests/Unit` | Regras dos models e `ApiExceptionRenderer`, caso a caso |

## Comandos

```bash
composer test                                  # tudo
php artisan test --filter=ClienteTest          # uma classe ou um teste
composer test:coverage                         # tudo, com cobertura
```

## Cobertura

Mínimo de 99% em Classes, Methods e Lines, conferido por `tests/coverage-check.php`. Entram `app/`, `routes/` e
`bootstrap/app.php`. Não use `@codeCoverageIgnore` nem tire arquivo do `phpunit.xml` para passar. O PHPUnit só conta uma
classe como coberta quando todos os métodos dela estão, então um método esquecido derruba o número de Classes.

## Convenções

- Nome em inglês, descrevendo o comportamento: `test_update_without_plans_removes_every_plan_of_the_client`.
- `RefreshDatabase` em toda classe que toca o banco; dados pelas factories.
- **Resposta conferida por inteiro** com `assertExactJson`: o corpo é contrato com o origo-web, então campo a mais também
  é falha.
- Recusa confere também o banco: depois do 422, o registro continua como estava.
- Variações da mesma regra vão em `#[DataProvider]`, com nome em cada caso (`invalidStorePayloads`, `deleteRuleCases`).

## Apoio

`tests/TestCase.php`:

- `autenticar(?User $user)`: cria um token real do Sanctum e o envia nas próximas chamadas.
- `usarToken(string $token)`: troca o token e esquece o usuário já resolvido. Use sempre que o teste mudar de usuário ou
  revogar token; sem isso o Laravel reaproveita o usuário da chamada anterior.

O limite de 60 requisições por minuto vale nos testes. Para avançar o tempo, `$this->travel(61)->seconds()`.

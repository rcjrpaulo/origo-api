# Arquitetura

Laravel convencional: o framework já dá as camadas, e o projeto não cria outras.

```
rota (routes/api.php)
  -> middleware (throttle, auth:sanctum)
    -> Form Request (valida)
      -> controller (coordena)
        -> model Eloquent (dados, relacionamentos, regra da entidade)
      <- API Resource ou model (formato da saída)
  exceção em qualquer ponto -> ApiExceptionRenderer -> {"error": "..."}
```

O model não conhece HTTP. O Resource lê o model e não consulta o banco por conta própria.

## Onde colocar cada coisa

| Preciso de | Vai em | Exemplo real |
| --- | --- | --- |
| Validar entrada | Form Request | `UpdateClienteRequest`: e-mail único, ignorando o próprio cliente da rota |
| Regra sobre um registro | Accessor ou método do model | `Cliente::getPodeDeletarAttribute` |
| Relacionamento | Model | `Cliente::planos`, `Plano::clientes` |
| Formato da saída | Resource | `ClienteResource` (um), `ClienteCollection` (lista, com `pode_deletar`) |
| Traduzir exceção em resposta | `ApiExceptionRenderer` | Validação vira uma frase com o primeiro erro de cada campo |
| Usuário logado | `#[CurrentUser] User $user` no método | `AuthController::logout` |

Controller tem os métodos REST e poucas linhas: recebe o Form Request, chama o Eloquent e devolve. Se aparecer regra que
envolva mais de um model ou um serviço externo, aí sim cabe uma classe de ação em `app/Actions`. Hoje nenhuma regra
pede isso e a pasta não existe.

## Decisões que valem saber

- **`pode_deletar` na listagem.** A regra lê o relacionamento `planoFree`. `ClienteController::index` carrega `planos` e
  `planoFree` de uma vez; sem isso haveria uma consulta por cliente de São Paulo. O teste
  `test_index_does_not_run_extra_queries_for_each_client` protege essa conta.
- **`Model::preventLazyLoading`** em `AppServiceProvider`: fora de produção, relacionamento carregado um a um dentro de uma
  lista vira erro. Carregue antes, com `with()` ou `load()`.
- **403 ao apagar não é Policy.** A recusa depende do cliente (estado e plano), não de quem pede. Policy passa a fazer
  sentido se o projeto ganhar dono ou perfil de usuário.
- **`ClienteCollection` repete os campos de `ClienteResource`** porque a lista tem `pode_deletar` antes de `planos`.
  Campo novo entra nos dois.
- **Pastas `api/v1` em minúsculas** vêm da primeira versão e fazem parte do namespace. Siga o mesmo caminho em código
  novo desses grupos.
- **Limite de requisições** fica em `bootstrap/app.php` (`throttleApi('60,1')`), por usuário ou por IP.

## Criar um recurso novo

Migration, model e factory; Form Requests de criação e alteração; controller em `api/v1`; rota dentro do grupo
`auth:sanctum`; teste em `tests/Feature` cobrindo sucesso, 401, 404 e 422; endpoint e regras no `README.md`.

## Referências

Documentação oficial consultada para as decisões acima:

- Laravel 13: [estrutura de pastas](https://laravel.com/docs/13.x/structure),
  [validação e Form Requests](https://laravel.com/docs/13.x/validation#form-request-validation),
  [autorização](https://laravel.com/docs/13.x/authorization),
  [API Resources](https://laravel.com/docs/13.x/eloquent-resources),
  [carregamento de relacionamentos](https://laravel.com/docs/13.x/eloquent-relationships#preventing-lazy-loading),
  [testes HTTP](https://laravel.com/docs/13.x/http-tests)
- Ferramentas: [Pint](https://laravel.com/docs/13.x/pint), [Larastan](https://github.com/larastan/larastan),
  [cobertura no PHPUnit](https://docs.phpunit.de/en/13.1/code-coverage.html)
- Segurança: [OWASP API Security Top 10 (2023)](https://api-security.owasp.org/editions/2023/en/0x11-t10)

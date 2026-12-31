# AGENTS.md

Guia para agentes de código neste repositório. `CLAUDE.md` é um link simbólico para este arquivo.

## Contexto

API REST de **clientes** e **planos** com login por token, consumida pelo front-end
[origo-web](https://github.com/rcjrpaulo/origo-web). Nasceu em 2021 (Laravel 8) e hoje roda em Laravel 13. As rotas, os
payloads e o formato das respostas são os mesmos de 2021, porque o front-end depende deles.

As regras de negócio estão no `README.md` (seção "Regras de negócio"), cada uma com o arquivo onde mora.

| Arquivo | Quando ler |
| --- | --- |
| `README.md` | Endpoints, regras de negócio e como subir o projeto |
| `docs/agents/architecture.md` | Antes de criar ou mover código em `app/` ou `routes/` |
| `docs/agents/testing.md` | Antes de escrever ou mudar teste |
| `docs/agents/database.md` | Antes de mexer em migration, model, factory ou seeder |
| `docs/agents/skills/*.md` | Ao planejar, implementar, revisar, testar ou simplificar a documentação |

## Restrições absolutas

1. **O contrato da API não muda sem combinar com o origo-web.** Rota, nome de campo, ordem das mensagens, status e
   formato do JSON. Há irregularidades de propósito, que os testes congelam:
   - criar e alterar cliente devolvem o model direto e status 200; mostrar devolve dentro de `data`;
   - a mensagem de validação termina com um espaço;
   - o 403 ao apagar usa a chave `errors` (plural); todos os outros erros usam `error`;
   - `links.self` da listagem é o texto fixo `link-value`.
2. **Todo erro em `/api/*` sai por `ApiExceptionRenderer`.** Não monte JSON de erro em controller. A única exceção é o
   403 de `ClienteController::destroy`.
3. **As mensagens de `lang/en/validation.php` fazem parte do contrato.** Não troque pelas padrão do Laravel novo.
4. **Alterar cliente sem `planos` remove todos os planos dele.** Parece bug, mas é a regra documentada.
5. **Cliente e plano são apagados com `SoftDeletes`.** Validação que cita plano usa `withoutTrashed()`.
6. **Sem camada extra sobre o Eloquent.** Nada de Repository, Service que só repassa chamada ou classe de DTO.

## Stack

PHP 8.4 ou mais novo (Docker usa 8.6; a CI, 8.5), Laravel 13, Sanctum 4, PHPUnit 13, Pint 1, Larastan 3. SQLite por
padrão, MySQL opcional. Não há Node, `package.json` nem telas.

## Estrutura

```
app/Exceptions/ApiExceptionRenderer.php   formato único dos erros da API
app/Http/Controllers/api/v1/              um controller por recurso (Auth, Cliente, Plano)
app/Http/Requests/                        validação da entrada
app/Http/Resources/                       formato da saída de clientes e planos
app/Models/                               relacionamentos, casts e regras da entidade
bootstrap/app.php                         rotas, limite de 60 req/min e registro do tratador de erros
database/                                 migrations, factories e seeders
lang/en/validation.php                    mensagens de validação (contrato)
routes/api.php                            todas as rotas, com prefixo v1
tests/                                    Unit, Feature e coverage-check.php
```

## Comandos

| Comando | O que faz |
| --- | --- |
| `composer lint` | Confere a formatação (Pint) |
| `composer format` | Corrige a formatação |
| `composer analyse` | Larastan no nível máximo |
| `composer test` | Todos os testes, em SQLite na memória |
| `composer test:coverage` | Testes com cobertura; falha abaixo de 99% |

Sem PHP na máquina, ponha `.githooks/com-php.sh` na frente (`.githooks/com-php.sh composer lint`): ele usa a imagem
Docker `origo-api-coverage`. A criação da imagem está no `README.md`.

Para rodar um teste só: `php artisan test --filter=nome_do_teste`.

## Lint, formatação e hooks

- `pint.json`: preset `laravel` mais `declare(strict_types=1)` em todo arquivo PHP.
- `phpstan.neon.dist`: nível `max`, sem baseline e sem erro ignorado. Relacionamento leva o tipo genérico no PHPDoc.
- `.githooks/`, ligados com `git config core.hooksPath .githooks`:
  - `commit-msg`: Conventional Commits;
  - `pre-commit`: Pint nos arquivos PHP do commit;
  - `pre-push`: lint, análise e cobertura.

## Git e publicação

- Branch principal: `master`. Trabalhe em branch com PR; a CI (`.github/workflows/ci.yml`) roda no PR.
- Commits em português, no formato `tipo(escopo): descrição`.
- Não há publicação automática: o projeto é executado localmente ou por Docker.
- Commit só de formatação entra em `.git-blame-ignore-revs`.

## Segurança

- Toda rota nova entra no grupo `auth:sanctum` de `routes/api.php`. Públicas são só cadastro e login.
- Senha sempre com hash e escondida (`#[Hidden]` em `User`). Campos graváveis são listados em `#[Fillable]`.
- Não existe dono nem perfil: qualquer usuário logado altera todos os clientes. É limite conhecido do projeto.
- Limites conhecidos, pela ótica da OWASP API Security: sem autorização por objeto (API1), token sem prazo e senha sem
  tamanho mínimo (API2). Corrigir muda o contrato: só com pedido explícito.
- `.env` não é versionado. A `APP_KEY` de `phpunit.xml` serve só para os testes.

## Definition of Done

- [ ] `composer lint`, `composer analyse` e `composer test:coverage` passam
- [ ] Rota nova ou alterada chamada de verdade por HTTP, com o caso de sucesso e os erros 401, 404 e 422 que se aplicam
- [ ] Regra nova ou alterada descrita no `README.md`, com o arquivo onde mora
- [ ] Resposta existente continua igual, ou a mudança foi combinada com o origo-web

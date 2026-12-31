# origo-api

[![CI](https://github.com/rcjrpaulo/origo-api/actions/workflows/ci.yml/badge.svg)](https://github.com/rcjrpaulo/origo-api/actions/workflows/ci.yml)

API REST de cadastro de **clientes** e **planos**, com login por token. Foi escrita em 2021 como teste técnico e é o back-end do front-end [origo-web](https://github.com/rcjrpaulo/origo-web) (Nuxt), que consome estas rotas.

Atualizado em **dezembro de 2026**: saiu do Laravel 8 para o Laravel 13, sem mudar rotas, payloads nem o formato das respostas.

## Destaques técnicos

- **Contrato preservado na atualização**: rotas, payloads e formato das respostas de 2021 continuam os mesmos, do Laravel 8 ao 13. Os testes conferem o JSON inteiro das rotas, não só o status.
- **Laravel idiomático, sem camada sobrando**: validação em Form Requests, saída em API Resources, regra da entidade no model e um tratador único de erros.
- **Sem N+1**: o número de consultas da listagem não depende da quantidade de clientes, e um teste garante isso.
- **Análise estática no nível máximo** (Larastan), sem baseline, e `strict_types` em todos os arquivos.
- **Cobertura mínima de 99%** exigida por script e pela CI, com testes que rodam em SQLite na memória.

Como as peças se encaixam e por quê: [`docs/agents/architecture.md`](docs/agents/architecture.md).

## Stack

| O quê | Versão |
| --- | --- |
| PHP | 8.6 (mínimo 8.4) |
| Laravel | 13 |
| Laravel Sanctum (tokens da API) | 4 |
| PHPUnit | 13 |
| Laravel Pint (formatação) | 1 |
| Larastan (análise estática) | 3 |
| Banco | SQLite por padrão, MySQL opcional |

O projeto é só API: não tem front-end, `package.json` nem build de assets.

## Como rodar

### Com Docker (não precisa de PHP na máquina)

```bash
docker compose up --build
```

Na primeira subida o contêiner instala as dependências, cria o `.env`, gera a chave, cria o banco SQLite e roda as migrations. A API fica em `http://localhost:8000` (para usar outra porta: `APP_PORT=8080 docker compose up`).

Para carregar os dados de exemplo (usuário `admin@admin.com` / senha `admin`, 3 planos e 18 clientes), em outro terminal:

```bash
docker compose exec api php artisan migrate:fresh --seed
```

### Sem Docker

Precisa de PHP 8.4 ou mais novo (extensões `mbstring` e `pdo_sqlite`) e do Composer.

```bash
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

Para usar MySQL no lugar do SQLite, troque `DB_CONNECTION` no `.env` e preencha as variáveis `DB_*` que estão comentadas.

## Como testar

```bash
# com Docker
docker compose run --rm api sh -c "composer install && php artisan test"

# sem Docker
php artisan test
```

Os testes usam SQLite em memória, então não mexem no banco local.

### Cobertura dos testes

`composer test:coverage` roda os testes medindo a cobertura e **falha se Classes, Methods ou Lines ficarem abaixo de 99%** (números do relatório do PHPUnit). Hoje os três estão em 100%.

Entra na medição todo o código do projeto: `app/`, `routes/` e `bootstrap/app.php`. Nada disso é excluído. Ficam de fora só os arquivos que não são lógica do projeto: `config/`, `database/` (migrations, factories e seeders), `lang/`, `public/` e `artisan`.

Precisa da extensão `pcov` ou `xdebug`. Com Docker, a imagem com o pcov é o alvo `coverage` do `Dockerfile`:

```bash
docker build --target coverage -t origo-api-coverage .
docker run --rm -v "$PWD":/app origo-api-coverage sh -c "composer install && composer test:coverage"
```

## Desenvolvimento

| Comando | O que faz |
| --- | --- |
| `composer lint` | Confere a formatação |
| `composer format` | Corrige a formatação |
| `composer analyse` | Análise estática com Larastan, no nível máximo |
| `composer test:coverage` | Testes com cobertura mínima de 99% |

Ligue os hooks do Git uma vez, depois de clonar:

```bash
git config core.hooksPath .githooks
```

Eles conferem a mensagem do commit (Conventional Commits), a formatação dos arquivos alterados e, no push, lint, análise e cobertura. Sem PHP na máquina, os hooks usam a imagem Docker `origo-api-coverage` criada acima. O mesmo vale para os comandos da tabela: `.githooks/com-php.sh composer lint`.

Arquitetura, convenções de teste e regras para quem contribui (pessoas e agentes de IA): [`AGENTS.md`](AGENTS.md).

## Endpoints

Todas as rotas ficam em `/api/v1`. As marcadas com "Sim" pedem o cabeçalho `Authorization: Bearer <token>`, com o token devolvido pelo login.

| Método | Rota | Token | O que faz |
| --- | --- | --- | --- |
| POST | `/api/v1/auth/register` | Não | Cria um usuário (`name`, `email`, `password`) |
| POST | `/api/v1/auth/login` | Não | Devolve `{"token": "..."}` (`email`, `password`) |
| GET | `/api/v1/auth/user` | Sim | Devolve o usuário do token |
| POST | `/api/v1/auth/logout` | Sim | Invalida o token usado na chamada |
| POST | `/api/v1/auth/logout-all-devices` | Sim | Invalida todos os tokens do usuário |
| GET | `/api/v1/clientes` | Sim | Lista clientes com seus planos, 30 por página (`?page=2`) |
| POST | `/api/v1/clientes` | Sim | Cria um cliente |
| GET | `/api/v1/clientes/{id}` | Sim | Mostra um cliente com seus planos |
| PUT/PATCH | `/api/v1/clientes/{id}` | Sim | Altera um cliente |
| DELETE | `/api/v1/clientes/{id}` | Sim | Apaga um cliente |
| GET | `/api/v1/planos` | Sim | Lista os planos |

Campos do cliente: `nome`, `email`, `telefone`, `estado`, `cidade`, `data_de_nascimento` (`AAAA-MM-DD`) e `planos` (lista de ids de planos).

Erros voltam sempre como JSON no formato `{"error": "mensagem"}`, com o status HTTP correspondente (401 sem token, 404 não encontrado, 422 validação, 429 limite de requisições). O limite é de 60 requisições por minuto.

Fora da API, `GET /` devolve o nome do projeto e o endereço da API, e `GET /up` é a checagem de saúde do Laravel.

Em `docs/Insomnia_2021-03-14.json` há uma coleção do Insomnia com exemplos de todas as chamadas.

## Regras de negócio

Entre parênteses está o arquivo onde cada regra mora.

### Login e tokens

- **Cadastro**: `name`, `email` e `password` são obrigatórios e precisam ser texto. O e-mail precisa ser válido e não pode já estar em uso por outro usuário. A senha é guardada com hash, nunca em texto puro, e nunca aparece nas respostas. (`RegisterRequest`, `AuthController::register`, `Models/User`)
- **Cadastrar não faz login**: o cadastro devolve só o usuário. Para receber um token é preciso chamar o login. (`AuthController::register`)
- **Login**: com e-mail e senha corretos, a API cria um token novo e devolve. Cada login cria outro token, então a mesma pessoa pode estar logada em vários aparelhos. E-mail ou senha errados devolvem 422 com `The credentials sent are incorrect.` (`LoginRequest`, `AuthController::login`)
- **Tokens não vencem sozinhos**: só param de valer com logout. (`config/sanctum.php`, `expiration` nulo)
- **Logout** apaga só o token usado na chamada; os outros aparelhos continuam logados. **Logout de todos os aparelhos** apaga todos os tokens daquele usuário, sem mexer nos de outras pessoas. (`AuthController::logout`, `AuthController::logoutAllDevices`)
- **Rotas protegidas**: clientes, planos, `auth/user` e os dois logouts só respondem com token válido. Sem token, ou com token inválido ou já apagado, a resposta é 401 `{"error": "Unauthenticated."}`. (`routes/api.php`, middleware `auth:sanctum`)
- **Não existe dono nem perfil**: qualquer usuário logado vê e altera todos os clientes. (não há policies no projeto)

### Clientes

- **Criar**: `nome`, `email`, `telefone`, `estado` e `cidade` são obrigatórios e precisam ser texto. `data_de_nascimento` é obrigatória e precisa ser uma data que existe. (`StoreClienteRequest`)
- **E-mail único**: dois clientes não podem ter o mesmo e-mail. Na alteração, o cliente pode manter o próprio e-mail. (`StoreClienteRequest`, `UpdateClienteRequest`, índice único na migration de `clientes`)
- **Alterar**: o `email` é sempre obrigatório, mesmo quando não muda. Os outros campos são opcionais; o que não for enviado fica como estava. (`UpdateClienteRequest`, `ClienteController::update`)
- **Planos do cliente**: um cliente pode ter vários planos e um plano pode ter vários clientes. `planos` é opcional e, quando vem, precisa ser uma lista de ids de planos que existem. (`Models/Cliente::planos`, `Models/Plano::clientes`, tabela `cliente_plano`, `StoreClienteRequest`, `UpdateClienteRequest`)
- **A lista de planos enviada substitui a anterior**. Se a alteração não mandar `planos`, o cliente fica sem nenhum plano. (`ClienteController::store` e `update`, `sync`)
- **Quem não pode ser apagado**: cliente do estado `São Paulo` que tenha o plano `Free`. A tentativa devolve 403 com `{"errors": ["Impossível deletar um cliente de plano Free do estado de São Paulo"]}` (este é o único erro com a chave `errors`, no plural). A listagem já avisa isso no campo `pode_deletar`. (`Models/Cliente::getPodeDeletarAttribute`, `ClienteController::destroy`, `ClienteCollection`)
- **Apagar não remove do banco**: o cliente só é marcado como apagado. Ele some da listagem e passa a responder 404, mas o e-mail dele continua reservado e não pode ser usado em outro cliente. (`SoftDeletes` em `Models/Cliente`)
- **Listagem**: 30 clientes por página, cada um com seus planos. (`ClienteController::index`)

### Planos

- **Só leitura**: a API apenas lista os planos. Não há rota para criar, alterar ou apagar. Os planos de exemplo (`Free` 0, `Basic` 100, `Plus` 187) vêm do seeder. (`routes/api.php`, `PlanoController`, `PlanoSeeder`)
- **Plano apagado no banco** não aparece na lista, não aparece nos clientes e não pode ser ligado a um cliente. (`SoftDeletes` em `Models/Plano`, `StoreClienteRequest`, `UpdateClienteRequest`)

### Erros e limites

- **Formato dos erros**: os erros em `/api/*` saem como `{"error": "mensagem"}`. Na validação, a mensagem junta o primeiro erro de cada campo em uma frase só. O status é o do erro quando fica entre 400 e 500; qualquer outro caso vira 500. (`Exceptions/ApiExceptionRenderer`, registrado em `bootstrap/app.php`)
- **Limite de 60 requisições por minuto**: contado por usuário quando há token e por IP nas rotas públicas (cadastro e login). Passou do limite, a resposta é 429 `{"error": "Too Many Attempts."}` até o minuto virar. Chamadas sem token a rotas protegidas são recusadas antes de entrar na conta. (`bootstrap/app.php`, `throttleApi('60,1')`)
- **CORS liberado**: a API aceita chamadas de qualquer origem, para o front-end poder rodar em outro endereço. (`config/cors.php`)

# origo-api

API REST de cadastro de **clientes** e **planos**, com login por token. Foi escrita em 2021 como teste técnico e é o back-end do front-end [origo-web](https://github.com/rcjrpaulo/origo-web) (Nuxt), que consome estas rotas.

Atualizado em **dezembro de 2026**: saiu do Laravel 8 para o Laravel 13, sem mudar rotas, payloads nem o formato das respostas.

## Stack

| O quê | Versão |
| --- | --- |
| PHP | 8.6 (mínimo 8.4) |
| Laravel | 13 |
| Laravel Sanctum (tokens da API) | 4 |
| PHPUnit | 13 |
| Laravel Pint (formatação) | 1 |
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

Formatação do código: `vendor/bin/pint`.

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

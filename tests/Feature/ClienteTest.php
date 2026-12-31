<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Plano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClienteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nome' => 'novo cliente',
            'email' => 'teste@teste.com',
            'telefone' => '(99) 999999999',
            'estado' => 'São Paulo',
            'cidade' => 'Adamantina',
            'data_de_nascimento' => '1990-01-01',
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function planoJson(Plano $plano, Cliente $cliente): array
    {
        return [
            'id' => $plano->id,
            'nome' => $plano->nome,
            'valor_mensal' => $plano->valor_mensal,
            'deleted_at' => null,
            'created_at' => $plano->created_at->toJSON(),
            'updated_at' => $plano->updated_at->toJSON(),
            'pivot' => ['cliente_id' => $cliente->id, 'plano_id' => $plano->id],
        ];
    }

    public function test_index_lists_clients_with_their_plans_and_the_delete_flag(): void
    {
        $free = Plano::factory()->create(['nome' => 'Free', 'valor_mensal' => 0]);
        $basic = Plano::factory()->create(['nome' => 'Basic', 'valor_mensal' => 100]);
        $paulista = Cliente::factory()->create(['estado' => 'São Paulo', 'data_de_nascimento' => '1993-03-07']);
        $paulista->planos()->sync([$free->id, $basic->id]);
        $mineiro = Cliente::factory()->create(['estado' => 'Minas Gerais', 'data_de_nascimento' => '1992-10-25']);
        $this->autenticar();

        $response = $this->getJson('/api/v1/clientes');

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
        $response->assertJsonPath('data.0', [
            'id' => $paulista->id,
            'nome' => $paulista->nome,
            'email' => $paulista->email,
            'telefone' => $paulista->telefone,
            'estado' => 'São Paulo',
            'cidade' => $paulista->cidade,
            'data_de_nascimento' => '1993-03-07',
            'pode_deletar' => false,
            'planos' => [$this->planoJson($free, $paulista), $this->planoJson($basic, $paulista)],
        ]);
        $response->assertJsonPath('data.1', [
            'id' => $mineiro->id,
            'nome' => $mineiro->nome,
            'email' => $mineiro->email,
            'telefone' => $mineiro->telefone,
            'estado' => 'Minas Gerais',
            'cidade' => $mineiro->cidade,
            'data_de_nascimento' => '1992-10-25',
            'pode_deletar' => true,
            'planos' => [],
        ]);
    }

    public function test_index_is_paginated_with_thirty_clients_per_page(): void
    {
        Cliente::factory()->count(31)->create();
        $this->autenticar();

        $firstPage = $this->getJson('/api/v1/clientes');

        $firstPage->assertStatus(200);
        $firstPage->assertJsonCount(30, 'data');
        $firstPage->assertJsonPath('links.self', 'link-value');
        $firstPage->assertJsonPath('links.first', url('/api/v1/clientes?page=1'));
        $firstPage->assertJsonPath('links.last', url('/api/v1/clientes?page=2'));
        $firstPage->assertJsonPath('links.prev', null);
        $firstPage->assertJsonPath('links.next', url('/api/v1/clientes?page=2'));
        $firstPage->assertJsonPath('meta.current_page', 1);
        $firstPage->assertJsonPath('meta.last_page', 2);
        $firstPage->assertJsonPath('meta.per_page', 30);
        $firstPage->assertJsonPath('meta.total', 31);
        $firstPage->assertJsonStructure(['data', 'links' => ['self', 'first', 'last', 'prev', 'next'], 'meta' => ['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total']]);

        $secondPage = $this->getJson('/api/v1/clientes?page=2');

        $secondPage->assertStatus(200);
        $secondPage->assertJsonCount(1, 'data');
        $secondPage->assertJsonPath('meta.current_page', 2);
    }

    public function test_index_does_not_list_deleted_clients(): void
    {
        Cliente::factory()->create(['nome' => 'Ativo']);
        Cliente::factory()->create(['nome' => 'Apagado'])->delete();
        $this->autenticar();

        $response = $this->getJson('/api/v1/clientes');

        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.nome', 'Ativo');
        $response->assertJsonPath('meta.total', 1);
    }

    public function test_index_does_not_run_extra_queries_for_each_client(): void
    {
        $free = Plano::factory()->create(['nome' => 'Free', 'valor_mensal' => 0]);
        $criarPaulistaComFree = fn () => Cliente::factory()->create(['estado' => 'São Paulo'])->planos()->attach($free);
        $criarPaulistaComFree();
        $this->autenticar();

        $contarConsultas = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/v1/clientes')->assertStatus(200)->assertJsonPath('data.0.pode_deletar', false);

            return count(DB::getQueryLog());
        };

        $contarConsultas(); // a primeira chamada também busca o token e o usuário
        $comUmCliente = $contarConsultas();
        foreach (range(1, 5) as $_) {
            $criarPaulistaComFree();
        }

        $this->assertSame($comUmCliente, $contarConsultas());
    }

    public function test_store_creates_the_client_and_links_the_plans(): void
    {
        $planos = Plano::factory()->count(3)->create();
        $this->autenticar();

        $response = $this->postJson('/api/v1/clientes', $this->payload([
            'planos' => [$planos[0]->id, $planos[1]->id],
        ]));

        $cliente = Cliente::where('email', 'teste@teste.com')->firstOrFail();

        $response->assertStatus(200);
        $response->assertExactJson([
            'id' => $cliente->id,
            'nome' => 'novo cliente',
            'email' => 'teste@teste.com',
            'telefone' => '(99) 999999999',
            'estado' => 'São Paulo',
            'cidade' => 'Adamantina',
            'data_de_nascimento' => '1990-01-01T00:00:00.000000Z',
            'created_at' => $cliente->created_at->toJSON(),
            'updated_at' => $cliente->updated_at->toJSON(),
        ]);
        $this->assertSame('1990-01-01', $cliente->data_de_nascimento->format('Y-m-d'));
        $this->assertEqualsCanonicalizing(
            [$planos[0]->id, $planos[1]->id],
            $cliente->planos()->pluck('planos.id')->all(),
        );
    }

    public function test_store_accepts_a_client_without_plans(): void
    {
        $this->autenticar();

        $response = $this->postJson('/api/v1/clientes', $this->payload());

        $response->assertStatus(200);
        $this->assertSame(0, Cliente::firstOrFail()->planos()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidStorePayloads')]
    public function test_store_validates_the_payload(array $overrides, string $error): void
    {
        Cliente::factory()->create(['email' => 'existente@teste.com']);
        $this->autenticar();

        $payload = array_filter($this->payload($overrides), fn ($value) => $value !== null);
        $response = $this->postJson('/api/v1/clientes', $payload);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => $error]);
        $this->assertDatabaseCount('clientes', 1);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidStorePayloads(): array
    {
        return [
            'every required field missing' => [
                ['nome' => null, 'email' => null, 'telefone' => null, 'estado' => null, 'cidade' => null, 'data_de_nascimento' => null],
                'The nome field is required. The email field is required. The telefone field is required. The estado field is required. The cidade field is required. The data de nascimento field is required. ',
            ],
            'invalid email' => [['email' => 'nope'], 'The email must be a valid email address. '],
            'email already used by another client' => [['email' => 'existente@teste.com'], 'The email has already been taken. '],
            'plans is not a list' => [['planos' => 'x'], 'The planos must be an array. '],
            'name is not text' => [['nome' => 123], 'The nome must be a string. '],
            'phone is not text' => [['telefone' => 123], 'The telefone must be a string. '],
            'state is not text' => [['estado' => 123], 'The estado must be a string. '],
            'city is not text' => [['cidade' => 123], 'The cidade must be a string. '],
            'several errors at once' => [
                ['planos' => 'x', 'nome' => 123, 'email' => 'nope'],
                'The planos must be an array. The nome must be a string. The email must be a valid email address. ',
            ],
            'plan that does not exist' => [['planos' => [999]], 'The selected planos.0 is invalid. '],
            'plan id is not a number' => [['planos' => ['abc']], 'The planos.0 field must be an integer. '],
            'plan id is a list' => [['planos' => [[1]]], 'The planos.0 field must be an integer. '],
            'birth date is not a date' => [['data_de_nascimento' => 'abc'], 'The data de nascimento field must be a valid date. '],
            'birth date in day/month/year' => [['data_de_nascimento' => '31/12/1990'], 'The data de nascimento field must be a valid date. '],
            'birth date that does not exist' => [['data_de_nascimento' => '1990-02-31'], 'The data de nascimento field must be a valid date. '],
            'birth date is a list' => [['data_de_nascimento' => ['1990-01-01']], 'The data de nascimento field must be a valid date. '],
        ];
    }

    public function test_store_rejects_a_deleted_plan(): void
    {
        $apagado = Plano::factory()->create();
        $apagado->delete();
        $this->autenticar();

        $response = $this->postJson('/api/v1/clientes', $this->payload(['planos' => [$apagado->id]]));

        $response->assertStatus(422);
        $response->assertExactJson(['error' => 'The selected planos.0 is invalid. ']);
        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseCount('cliente_plano', 0);
    }

    public function test_store_accepts_plan_ids_sent_as_text_and_a_date_with_time(): void
    {
        $plano = Plano::factory()->create();
        $this->autenticar();

        $response = $this->postJson('/api/v1/clientes', $this->payload([
            'planos' => [(string) $plano->id],
            'data_de_nascimento' => '1990-05-06T10:20:30Z',
        ]));

        $response->assertStatus(200);
        $response->assertJsonPath('data_de_nascimento', '1990-05-06T00:00:00.000000Z');
        $cliente = Cliente::firstOrFail();
        $this->assertSame('1990-05-06', $cliente->data_de_nascimento->format('Y-m-d'));
        $this->assertSame([$plano->id], $cliente->planos()->pluck('planos.id')->all());
    }

    public function test_show_returns_the_client_with_its_plans(): void
    {
        $plano = Plano::factory()->create(['nome' => 'Basic', 'valor_mensal' => 100]);
        $cliente = Cliente::factory()->create(['data_de_nascimento' => '1985-05-09']);
        $cliente->planos()->sync([$plano->id]);
        $this->autenticar();

        $response = $this->getJson("/api/v1/clientes/{$cliente->id}");

        $response->assertStatus(200);
        $response->assertExactJson([
            'data' => [
                'id' => $cliente->id,
                'nome' => $cliente->nome,
                'email' => $cliente->email,
                'telefone' => $cliente->telefone,
                'estado' => $cliente->estado,
                'cidade' => $cliente->cidade,
                'data_de_nascimento' => '1985-05-09',
                'planos' => [$this->planoJson($plano, $cliente)],
            ],
        ]);
    }

    public function test_update_changes_the_client_and_replaces_its_plans(): void
    {
        $planos = Plano::factory()->count(3)->create();
        $cliente = Cliente::factory()->create(['email' => 'teste@teste.com']);
        $cliente->planos()->sync([$planos[0]->id]);
        $this->autenticar();

        $response = $this->putJson("/api/v1/clientes/{$cliente->id}", [
            'planos' => [$planos[1]->id, $planos[2]->id],
            'nome' => 'cliente editado',
            'email' => 'teste@teste.com',
            'telefone' => '(99) 888888888',
            'estado' => 'Minas Gerais',
            'cidade' => 'Areado',
            'data_de_nascimento' => '1991-02-03',
        ]);

        $cliente->refresh();

        $response->assertStatus(200);
        $response->assertExactJson([
            'id' => $cliente->id,
            'nome' => 'cliente editado',
            'email' => 'teste@teste.com',
            'telefone' => '(99) 888888888',
            'estado' => 'Minas Gerais',
            'cidade' => 'Areado',
            'data_de_nascimento' => '1991-02-03T00:00:00.000000Z',
            'deleted_at' => null,
            'created_at' => $cliente->created_at->toJSON(),
            'updated_at' => $cliente->updated_at->toJSON(),
        ]);
        $this->assertSame('cliente editado', $cliente->nome);
        $this->assertSame('1991-02-03', $cliente->data_de_nascimento->format('Y-m-d'));
        $this->assertEqualsCanonicalizing(
            [$planos[1]->id, $planos[2]->id],
            $cliente->planos()->pluck('planos.id')->all(),
        );
    }

    public function test_update_accepts_the_body_sent_by_origo_web(): void
    {
        $planos = Plano::factory()->count(2)->create();
        $cliente = Cliente::factory()->create(['estado' => 'Minas Gerais', 'data_de_nascimento' => '1985-05-09']);
        $cliente->planos()->sync($planos);
        $this->autenticar();

        // O front-end carrega o cliente pela rota "show" e devolve o mesmo objeto, trocando os planos pelos ids.
        $carregado = $this->getJson("/api/v1/clientes/{$cliente->id}")->json('data');
        $corpo = array_merge($carregado, [
            'nome' => 'Editado no front',
            'planos' => [$carregado['planos'][1]['id']],
        ]);

        $response = $this->putJson("/api/v1/clientes/{$cliente->id}", $corpo);

        $response->assertStatus(200);
        $cliente->refresh();
        $this->assertSame('Editado no front', $cliente->nome);
        $this->assertSame('1985-05-09', $cliente->data_de_nascimento->format('Y-m-d'));
        $this->assertSame([$planos[1]->id], $cliente->planos()->pluck('planos.id')->all());
    }

    public function test_update_rejects_a_deleted_plan(): void
    {
        $ativo = Plano::factory()->create();
        $apagado = Plano::factory()->create();
        $apagado->delete();
        $cliente = Cliente::factory()->create();
        $cliente->planos()->sync([$ativo->id]);
        $this->autenticar();

        $response = $this->putJson("/api/v1/clientes/{$cliente->id}", ['email' => $cliente->email, 'planos' => [$apagado->id]]);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => 'The selected planos.0 is invalid. ']);
        $this->assertSame([$ativo->id], $cliente->planos()->pluck('planos.id')->all());
    }

    public function test_update_can_change_only_the_email(): void
    {
        $cliente = Cliente::factory()->create(['nome' => 'Mesmo Nome', 'email' => 'antigo@teste.com']);
        $this->autenticar();

        $response = $this->putJson("/api/v1/clientes/{$cliente->id}", ['email' => 'novo@teste.com']);

        $response->assertStatus(200);
        $this->assertSame('novo@teste.com', $cliente->fresh()->email);
        $this->assertSame('Mesmo Nome', $cliente->fresh()->nome);
    }

    public function test_update_without_plans_removes_every_plan_of_the_client(): void
    {
        $cliente = Cliente::factory()->create();
        $cliente->planos()->sync(Plano::factory()->count(2)->create());
        $this->autenticar();

        $response = $this->putJson("/api/v1/clientes/{$cliente->id}", ['email' => $cliente->email]);

        $response->assertStatus(200);
        $this->assertSame(0, $cliente->planos()->count());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('invalidUpdatePayloads')]
    public function test_update_validates_the_payload(array $payload, string $error): void
    {
        Cliente::factory()->create(['email' => 'outro@teste.com']);
        $plano = Plano::factory()->create();
        $cliente = Cliente::factory()->create(['nome' => 'Original', 'email' => 'teste@teste.com']);
        $cliente->planos()->sync([$plano->id]);
        $this->autenticar();

        $response = $this->putJson("/api/v1/clientes/{$cliente->id}", $payload);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => $error]);
        $this->assertSame('Original', $cliente->fresh()->nome);
        $this->assertSame('teste@teste.com', $cliente->fresh()->email);
        $this->assertSame([$plano->id], $cliente->planos()->pluck('planos.id')->all());
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidUpdatePayloads(): array
    {
        return [
            'email is always required' => [['nome' => 'Sem email'], 'The email field is required. '],
            'invalid email' => [['email' => 'nope'], 'The email must be a valid email address. '],
            'email of another client' => [['email' => 'outro@teste.com'], 'The email has already been taken. '],
            'plans is not a list' => [['email' => 'teste@teste.com', 'planos' => 'x'], 'The planos must be an array. '],
            'name is not text' => [['email' => 'teste@teste.com', 'nome' => 123], 'The nome must be a string. '],
            'phone is not text' => [['email' => 'teste@teste.com', 'telefone' => 123], 'The telefone must be a string. '],
            'state is not text' => [['email' => 'teste@teste.com', 'estado' => 123], 'The estado must be a string. '],
            'city is not text' => [['email' => 'teste@teste.com', 'cidade' => 123], 'The cidade must be a string. '],
            'birth date is not text' => [['email' => 'teste@teste.com', 'data_de_nascimento' => 19900101], 'The data de nascimento must be a string. '],
            'birth date is not a date' => [['email' => 'teste@teste.com', 'nome' => 'Mudou', 'data_de_nascimento' => 'abc'], 'The data de nascimento field must be a valid date. '],
            'birth date that does not exist' => [['email' => 'teste@teste.com', 'nome' => 'Mudou', 'data_de_nascimento' => '1990-02-31'], 'The data de nascimento field must be a valid date. '],
            'plan that does not exist' => [['email' => 'teste@teste.com', 'nome' => 'Mudou', 'planos' => [999]], 'The selected planos.0 is invalid. '],
            'plan id is not a number' => [['email' => 'teste@teste.com', 'nome' => 'Mudou', 'planos' => ['abc']], 'The planos.0 field must be an integer. '],
        ];
    }

    public function test_destroy_soft_deletes_the_client(): void
    {
        $cliente = Cliente::factory()->create(['estado' => 'Minas Gerais']);
        $this->autenticar();

        $response = $this->deleteJson("/api/v1/clientes/{$cliente->id}");

        $response->assertStatus(204);
        $this->assertSame('', $response->getContent());
        $this->assertSoftDeleted($cliente);

        $this->getJson("/api/v1/clientes/{$cliente->id}")->assertStatus(404);
    }

    public function test_destroy_is_forbidden_for_a_sao_paulo_client_on_the_free_plan(): void
    {
        $free = Plano::factory()->create(['nome' => 'Free', 'valor_mensal' => 0]);
        $basic = Plano::factory()->create(['nome' => 'Basic', 'valor_mensal' => 100]);
        $cliente = Cliente::factory()->create(['estado' => 'São Paulo']);
        $cliente->planos()->sync([$free->id, $basic->id]);
        $this->autenticar();

        $response = $this->deleteJson("/api/v1/clientes/{$cliente->id}");

        $response->assertStatus(403);
        $response->assertExactJson(['errors' => ['Impossível deletar um cliente de plano Free do estado de São Paulo']]);
        $this->assertNotSoftDeleted($cliente);
    }

    public function test_destroy_is_allowed_for_a_sao_paulo_client_without_the_free_plan(): void
    {
        Plano::factory()->create(['nome' => 'Free', 'valor_mensal' => 0]);
        $basic = Plano::factory()->create(['nome' => 'Basic', 'valor_mensal' => 100]);
        $cliente = Cliente::factory()->create(['estado' => 'São Paulo']);
        $cliente->planos()->sync([$basic->id]);
        $this->autenticar();

        $this->deleteJson("/api/v1/clientes/{$cliente->id}")->assertStatus(204);

        $this->assertSoftDeleted($cliente);
    }

    public function test_destroy_is_allowed_for_a_free_plan_client_from_another_state(): void
    {
        $free = Plano::factory()->create(['nome' => 'Free', 'valor_mensal' => 0]);
        $cliente = Cliente::factory()->create(['estado' => 'Minas Gerais']);
        $cliente->planos()->sync([$free->id]);
        $this->autenticar();

        $this->deleteJson("/api/v1/clientes/{$cliente->id}")->assertStatus(204);

        $this->assertSoftDeleted($cliente);
    }

    #[DataProvider('routesOfASingleClient')]
    public function test_unknown_or_deleted_clients_return_not_found(string $method): void
    {
        $apagado = Cliente::factory()->create();
        $apagado->delete();
        $this->autenticar();

        $missing = $this->json($method, '/api/v1/clientes/999', ['email' => 'x@teste.com']);
        $missing->assertStatus(404);
        $missing->assertExactJson(['error' => 'No query results for model [App\\Models\\Cliente] 999']);

        $deleted = $this->json($method, "/api/v1/clientes/{$apagado->id}", ['email' => 'x@teste.com']);
        $deleted->assertStatus(404);
        $deleted->assertExactJson(['error' => "No query results for model [App\\Models\\Cliente] {$apagado->id}"]);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function routesOfASingleClient(): array
    {
        return ['show' => ['GET'], 'update' => ['PUT'], 'destroy' => ['DELETE']];
    }

    #[DataProvider('clientRoutes')]
    public function test_client_routes_require_a_token(string $method, string $uri): void
    {
        $cliente = Cliente::factory()->create(['nome' => 'Intocado']);
        $uri = str_replace('{id}', (string) $cliente->id, $uri);

        $withoutAcceptHeader = $this->call($method, $uri);
        $withoutAcceptHeader->assertStatus(401);
        $withoutAcceptHeader->assertExactJson(['error' => 'Unauthenticated.']);

        $asJson = $this->json($method, $uri, $this->payload());
        $asJson->assertStatus(401);
        $asJson->assertExactJson(['error' => 'Unauthenticated.']);

        $this->assertDatabaseCount('clientes', 1);
        $this->assertSame('Intocado', $cliente->fresh()->nome);
        $this->assertNotSoftDeleted($cliente);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function clientRoutes(): array
    {
        return [
            'index' => ['GET', '/api/v1/clientes'],
            'store' => ['POST', '/api/v1/clientes'],
            'show' => ['GET', '/api/v1/clientes/{id}'],
            'update' => ['PUT', '/api/v1/clientes/{id}'],
            'destroy' => ['DELETE', '/api/v1/clientes/{id}'],
        ];
    }
}

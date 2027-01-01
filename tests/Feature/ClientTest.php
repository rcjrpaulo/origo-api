<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClientTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'new client',
            'email' => 'test@test.com',
            'phone' => '(99) 999999999',
            'state' => 'São Paulo',
            'city' => 'Adamantina',
            'birth_date' => '1990-01-01',
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function planJson(Plan $plan, Client $client): array
    {
        return [
            'id' => $plan->id,
            'name' => $plan->name,
            'monthly_price' => $plan->monthly_price,
            'deleted_at' => null,
            'created_at' => $plan->created_at->toJSON(),
            'updated_at' => $plan->updated_at->toJSON(),
            'pivot' => ['client_id' => $client->id, 'plan_id' => $plan->id],
        ];
    }

    public function test_index_lists_clients_with_their_plans_and_the_delete_flag(): void
    {
        $free = Plan::factory()->create(['name' => 'Free', 'monthly_price' => 0]);
        $basic = Plan::factory()->create(['name' => 'Basic', 'monthly_price' => 100]);
        $saoPauloClient = Client::factory()->create(['state' => 'São Paulo', 'birth_date' => '1993-03-07']);
        $saoPauloClient->plans()->sync([$free->id, $basic->id]);
        $minasClient = Client::factory()->create(['state' => 'Minas Gerais', 'birth_date' => '1992-10-25']);
        $this->authenticate();

        $response = $this->getJson('/api/v1/clients');

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
        $response->assertJsonPath('data.0', [
            'id' => $saoPauloClient->id,
            'name' => $saoPauloClient->name,
            'email' => $saoPauloClient->email,
            'phone' => $saoPauloClient->phone,
            'state' => 'São Paulo',
            'city' => $saoPauloClient->city,
            'birth_date' => '1993-03-07',
            'can_delete' => false,
            'plans' => [$this->planJson($free, $saoPauloClient), $this->planJson($basic, $saoPauloClient)],
        ]);
        $response->assertJsonPath('data.1', [
            'id' => $minasClient->id,
            'name' => $minasClient->name,
            'email' => $minasClient->email,
            'phone' => $minasClient->phone,
            'state' => 'Minas Gerais',
            'city' => $minasClient->city,
            'birth_date' => '1992-10-25',
            'can_delete' => true,
            'plans' => [],
        ]);
    }

    public function test_index_is_paginated_with_thirty_clients_per_page(): void
    {
        Client::factory()->count(31)->create();
        $this->authenticate();

        $firstPage = $this->getJson('/api/v1/clients');

        $firstPage->assertStatus(200);
        $firstPage->assertJsonCount(30, 'data');
        $firstPage->assertJsonPath('links.self', 'link-value');
        $firstPage->assertJsonPath('links.first', url('/api/v1/clients?page=1'));
        $firstPage->assertJsonPath('links.last', url('/api/v1/clients?page=2'));
        $firstPage->assertJsonPath('links.prev', null);
        $firstPage->assertJsonPath('links.next', url('/api/v1/clients?page=2'));
        $firstPage->assertJsonPath('meta.current_page', 1);
        $firstPage->assertJsonPath('meta.last_page', 2);
        $firstPage->assertJsonPath('meta.per_page', 30);
        $firstPage->assertJsonPath('meta.total', 31);
        $firstPage->assertJsonStructure(['data', 'links' => ['self', 'first', 'last', 'prev', 'next'], 'meta' => ['current_page', 'from', 'last_page', 'links', 'path', 'per_page', 'to', 'total']]);

        $secondPage = $this->getJson('/api/v1/clients?page=2');

        $secondPage->assertStatus(200);
        $secondPage->assertJsonCount(1, 'data');
        $secondPage->assertJsonPath('meta.current_page', 2);
    }

    public function test_index_does_not_list_deleted_clients(): void
    {
        Client::factory()->create(['name' => 'Active']);
        Client::factory()->create(['name' => 'Deleted'])->delete();
        $this->authenticate();

        $response = $this->getJson('/api/v1/clients');

        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.name', 'Active');
        $response->assertJsonPath('meta.total', 1);
    }

    public function test_index_does_not_run_extra_queries_for_each_client(): void
    {
        $free = Plan::factory()->create(['name' => 'Free', 'monthly_price' => 0]);
        $createSaoPauloClientOnFree = fn () => Client::factory()->create(['state' => 'São Paulo'])->plans()->attach($free);
        $createSaoPauloClientOnFree();
        $this->authenticate();

        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/v1/clients')->assertStatus(200)->assertJsonPath('data.0.can_delete', false);

            return count(DB::getQueryLog());
        };

        $countQueries(); // the first call also loads the token and the user
        $withOneClient = $countQueries();
        foreach (range(1, 5) as $_) {
            $createSaoPauloClientOnFree();
        }

        $this->assertSame($withOneClient, $countQueries());
    }

    public function test_store_creates_the_client_and_links_the_plans(): void
    {
        $plans = Plan::factory()->count(3)->create();
        $this->authenticate();

        $response = $this->postJson('/api/v1/clients', $this->payload([
            'plans' => [$plans[0]->id, $plans[1]->id],
        ]));

        $client = Client::where('email', 'test@test.com')->firstOrFail();

        $response->assertStatus(200);
        $response->assertExactJson([
            'id' => $client->id,
            'name' => 'new client',
            'email' => 'test@test.com',
            'phone' => '(99) 999999999',
            'state' => 'São Paulo',
            'city' => 'Adamantina',
            'birth_date' => '1990-01-01T00:00:00.000000Z',
            'created_at' => $client->created_at->toJSON(),
            'updated_at' => $client->updated_at->toJSON(),
        ]);
        $this->assertSame('1990-01-01', $client->birth_date->format('Y-m-d'));
        $this->assertEqualsCanonicalizing(
            [$plans[0]->id, $plans[1]->id],
            $client->plans()->pluck('plans.id')->all(),
        );
    }

    public function test_store_accepts_a_client_without_plans(): void
    {
        $this->authenticate();

        $response = $this->postJson('/api/v1/clients', $this->payload());

        $response->assertStatus(200);
        $this->assertSame(0, Client::firstOrFail()->plans()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidStorePayloads')]
    public function test_store_validates_the_payload(array $overrides, string $error): void
    {
        Client::factory()->create(['email' => 'existing@test.com']);
        $this->authenticate();

        $payload = array_filter($this->payload($overrides), fn ($value) => $value !== null);
        $response = $this->postJson('/api/v1/clients', $payload);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => $error]);
        $this->assertDatabaseCount('clients', 1);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidStorePayloads(): array
    {
        return [
            'every required field missing' => [
                ['name' => null, 'email' => null, 'phone' => null, 'state' => null, 'city' => null, 'birth_date' => null],
                'The nome field is required. The email field is required. The telefone field is required. The estado field is required. The cidade field is required. The data de nascimento field is required. ',
            ],
            'invalid email' => [['email' => 'nope'], 'The email must be a valid email address. '],
            'email already used by another client' => [['email' => 'existing@test.com'], 'The email has already been taken. '],
            'plans is not a list' => [['plans' => 'x'], 'The planos must be an array. '],
            'name is not text' => [['name' => 123], 'The nome must be a string. '],
            'phone is not text' => [['phone' => 123], 'The telefone must be a string. '],
            'state is not text' => [['state' => 123], 'The estado must be a string. '],
            'city is not text' => [['city' => 123], 'The cidade must be a string. '],
            'several errors at once' => [
                ['plans' => 'x', 'name' => 123, 'email' => 'nope'],
                'The planos must be an array. The nome must be a string. The email must be a valid email address. ',
            ],
            'plan that does not exist' => [['plans' => [999]], 'The selected planos.0 is invalid. '],
            'plan id is not a number' => [['plans' => ['abc']], 'The planos.0 field must be an integer. '],
            'plan id is a list' => [['plans' => [[1]]], 'The planos.0 field must be an integer. '],
            'birth date is not a date' => [['birth_date' => 'abc'], 'The data de nascimento field must be a valid date. '],
            'birth date in day/month/year' => [['birth_date' => '31/12/1990'], 'The data de nascimento field must be a valid date. '],
            'birth date that does not exist' => [['birth_date' => '1990-02-31'], 'The data de nascimento field must be a valid date. '],
            'birth date is a list' => [['birth_date' => ['1990-01-01']], 'The data de nascimento field must be a valid date. '],
        ];
    }

    public function test_store_rejects_a_deleted_plan(): void
    {
        $deleted = Plan::factory()->create();
        $deleted->delete();
        $this->authenticate();

        $response = $this->postJson('/api/v1/clients', $this->payload(['plans' => [$deleted->id]]));

        $response->assertStatus(422);
        $response->assertExactJson(['error' => 'The selected planos.0 is invalid. ']);
        $this->assertDatabaseCount('clients', 0);
        $this->assertDatabaseCount('client_plan', 0);
    }

    public function test_store_accepts_plan_ids_sent_as_text_and_a_date_with_time(): void
    {
        $plan = Plan::factory()->create();
        $this->authenticate();

        $response = $this->postJson('/api/v1/clients', $this->payload([
            'plans' => [(string) $plan->id],
            'birth_date' => '1990-05-06T10:20:30Z',
        ]));

        $response->assertStatus(200);
        $response->assertJsonPath('birth_date', '1990-05-06T00:00:00.000000Z');
        $client = Client::firstOrFail();
        $this->assertSame('1990-05-06', $client->birth_date->format('Y-m-d'));
        $this->assertSame([$plan->id], $client->plans()->pluck('plans.id')->all());
    }

    public function test_show_returns_the_client_with_its_plans(): void
    {
        $plan = Plan::factory()->create(['name' => 'Basic', 'monthly_price' => 100]);
        $client = Client::factory()->create(['birth_date' => '1985-05-09']);
        $client->plans()->sync([$plan->id]);
        $this->authenticate();

        $response = $this->getJson("/api/v1/clients/{$client->id}");

        $response->assertStatus(200);
        $response->assertExactJson([
            'data' => [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
                'state' => $client->state,
                'city' => $client->city,
                'birth_date' => '1985-05-09',
                'plans' => [$this->planJson($plan, $client)],
            ],
        ]);
    }

    public function test_update_changes_the_client_and_replaces_its_plans(): void
    {
        $plans = Plan::factory()->count(3)->create();
        $client = Client::factory()->create(['email' => 'test@test.com']);
        $client->plans()->sync([$plans[0]->id]);
        $this->authenticate();

        $response = $this->putJson("/api/v1/clients/{$client->id}", [
            'plans' => [$plans[1]->id, $plans[2]->id],
            'name' => 'edited client',
            'email' => 'test@test.com',
            'phone' => '(99) 888888888',
            'state' => 'Minas Gerais',
            'city' => 'Areado',
            'birth_date' => '1991-02-03',
        ]);

        $client->refresh();

        $response->assertStatus(200);
        $response->assertExactJson([
            'id' => $client->id,
            'name' => 'edited client',
            'email' => 'test@test.com',
            'phone' => '(99) 888888888',
            'state' => 'Minas Gerais',
            'city' => 'Areado',
            'birth_date' => '1991-02-03T00:00:00.000000Z',
            'deleted_at' => null,
            'created_at' => $client->created_at->toJSON(),
            'updated_at' => $client->updated_at->toJSON(),
        ]);
        $this->assertSame('edited client', $client->name);
        $this->assertSame('1991-02-03', $client->birth_date->format('Y-m-d'));
        $this->assertEqualsCanonicalizing(
            [$plans[1]->id, $plans[2]->id],
            $client->plans()->pluck('plans.id')->all(),
        );
    }

    public function test_update_accepts_the_body_sent_by_origo_web(): void
    {
        $plans = Plan::factory()->count(2)->create();
        $client = Client::factory()->create(['state' => 'Minas Gerais', 'birth_date' => '1985-05-09']);
        $client->plans()->sync($plans);
        $this->authenticate();

        // The front end loads the client through the "show" route and sends the same object back, with the plans as ids.
        $loaded = $this->getJson("/api/v1/clients/{$client->id}")->json('data');
        $body = array_merge($loaded, [
            'name' => 'Edited in the front end',
            'plans' => [$loaded['plans'][1]['id']],
        ]);

        $response = $this->putJson("/api/v1/clients/{$client->id}", $body);

        $response->assertStatus(200);
        $client->refresh();
        $this->assertSame('Edited in the front end', $client->name);
        $this->assertSame('1985-05-09', $client->birth_date->format('Y-m-d'));
        $this->assertSame([$plans[1]->id], $client->plans()->pluck('plans.id')->all());
    }

    public function test_update_rejects_a_deleted_plan(): void
    {
        $active = Plan::factory()->create();
        $deleted = Plan::factory()->create();
        $deleted->delete();
        $client = Client::factory()->create();
        $client->plans()->sync([$active->id]);
        $this->authenticate();

        $response = $this->putJson("/api/v1/clients/{$client->id}", ['email' => $client->email, 'plans' => [$deleted->id]]);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => 'The selected planos.0 is invalid. ']);
        $this->assertSame([$active->id], $client->plans()->pluck('plans.id')->all());
    }

    public function test_update_can_change_only_the_email(): void
    {
        $client = Client::factory()->create(['name' => 'Same Name', 'email' => 'old@test.com']);
        $this->authenticate();

        $response = $this->putJson("/api/v1/clients/{$client->id}", ['email' => 'new@test.com']);

        $response->assertStatus(200);
        $this->assertSame('new@test.com', $client->fresh()->email);
        $this->assertSame('Same Name', $client->fresh()->name);
    }

    public function test_update_without_plans_removes_every_plan_of_the_client(): void
    {
        $client = Client::factory()->create();
        $client->plans()->sync(Plan::factory()->count(2)->create());
        $this->authenticate();

        $response = $this->putJson("/api/v1/clients/{$client->id}", ['email' => $client->email]);

        $response->assertStatus(200);
        $this->assertSame(0, $client->plans()->count());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('invalidUpdatePayloads')]
    public function test_update_validates_the_payload(array $payload, string $error): void
    {
        Client::factory()->create(['email' => 'other@test.com']);
        $plan = Plan::factory()->create();
        $client = Client::factory()->create(['name' => 'Original', 'email' => 'test@test.com']);
        $client->plans()->sync([$plan->id]);
        $this->authenticate();

        $response = $this->putJson("/api/v1/clients/{$client->id}", $payload);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => $error]);
        $this->assertSame('Original', $client->fresh()->name);
        $this->assertSame('test@test.com', $client->fresh()->email);
        $this->assertSame([$plan->id], $client->plans()->pluck('plans.id')->all());
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidUpdatePayloads(): array
    {
        return [
            'email is always required' => [['name' => 'No email'], 'The email field is required. '],
            'invalid email' => [['email' => 'nope'], 'The email must be a valid email address. '],
            'email of another client' => [['email' => 'other@test.com'], 'The email has already been taken. '],
            'plans is not a list' => [['email' => 'test@test.com', 'plans' => 'x'], 'The planos must be an array. '],
            'name is not text' => [['email' => 'test@test.com', 'name' => 123], 'The nome must be a string. '],
            'phone is not text' => [['email' => 'test@test.com', 'phone' => 123], 'The telefone must be a string. '],
            'state is not text' => [['email' => 'test@test.com', 'state' => 123], 'The estado must be a string. '],
            'city is not text' => [['email' => 'test@test.com', 'city' => 123], 'The cidade must be a string. '],
            'birth date is not text' => [['email' => 'test@test.com', 'birth_date' => 19900101], 'The data de nascimento must be a string. '],
            'birth date is not a date' => [['email' => 'test@test.com', 'name' => 'Changed', 'birth_date' => 'abc'], 'The data de nascimento field must be a valid date. '],
            'birth date that does not exist' => [['email' => 'test@test.com', 'name' => 'Changed', 'birth_date' => '1990-02-31'], 'The data de nascimento field must be a valid date. '],
            'plan that does not exist' => [['email' => 'test@test.com', 'name' => 'Changed', 'plans' => [999]], 'The selected planos.0 is invalid. '],
            'plan id is not a number' => [['email' => 'test@test.com', 'name' => 'Changed', 'plans' => ['abc']], 'The planos.0 field must be an integer. '],
        ];
    }

    public function test_destroy_soft_deletes_the_client(): void
    {
        $client = Client::factory()->create(['state' => 'Minas Gerais']);
        $this->authenticate();

        $response = $this->deleteJson("/api/v1/clients/{$client->id}");

        $response->assertStatus(204);
        $this->assertSame('', $response->getContent());
        $this->assertSoftDeleted($client);

        $this->getJson("/api/v1/clients/{$client->id}")->assertStatus(404);
    }

    public function test_destroy_is_forbidden_for_a_sao_paulo_client_on_the_free_plan(): void
    {
        $free = Plan::factory()->create(['name' => 'Free', 'monthly_price' => 0]);
        $basic = Plan::factory()->create(['name' => 'Basic', 'monthly_price' => 100]);
        $client = Client::factory()->create(['state' => 'São Paulo']);
        $client->plans()->sync([$free->id, $basic->id]);
        $this->authenticate();

        $response = $this->deleteJson("/api/v1/clients/{$client->id}");

        $response->assertStatus(403);
        $response->assertExactJson(['errors' => ['Impossível deletar um cliente de plano Free do estado de São Paulo']]);
        $this->assertNotSoftDeleted($client);
    }

    public function test_destroy_is_allowed_for_a_sao_paulo_client_without_the_free_plan(): void
    {
        Plan::factory()->create(['name' => 'Free', 'monthly_price' => 0]);
        $basic = Plan::factory()->create(['name' => 'Basic', 'monthly_price' => 100]);
        $client = Client::factory()->create(['state' => 'São Paulo']);
        $client->plans()->sync([$basic->id]);
        $this->authenticate();

        $this->deleteJson("/api/v1/clients/{$client->id}")->assertStatus(204);

        $this->assertSoftDeleted($client);
    }

    public function test_destroy_is_allowed_for_a_free_plan_client_from_another_state(): void
    {
        $free = Plan::factory()->create(['name' => 'Free', 'monthly_price' => 0]);
        $client = Client::factory()->create(['state' => 'Minas Gerais']);
        $client->plans()->sync([$free->id]);
        $this->authenticate();

        $this->deleteJson("/api/v1/clients/{$client->id}")->assertStatus(204);

        $this->assertSoftDeleted($client);
    }

    #[DataProvider('routesOfASingleClient')]
    public function test_unknown_or_deleted_clients_return_not_found(string $method): void
    {
        $deletedClient = Client::factory()->create();
        $deletedClient->delete();
        $this->authenticate();

        $missing = $this->json($method, '/api/v1/clients/999', ['email' => 'x@test.com']);
        $missing->assertStatus(404);
        $missing->assertExactJson(['error' => 'No query results for model [App\\Models\\Client] 999']);

        $deleted = $this->json($method, "/api/v1/clients/{$deletedClient->id}", ['email' => 'x@test.com']);
        $deleted->assertStatus(404);
        $deleted->assertExactJson(['error' => "No query results for model [App\\Models\\Client] {$deletedClient->id}"]);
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
        $client = Client::factory()->create(['name' => 'Untouched']);
        $uri = str_replace('{id}', (string) $client->id, $uri);

        $withoutAcceptHeader = $this->call($method, $uri);
        $withoutAcceptHeader->assertStatus(401);
        $withoutAcceptHeader->assertExactJson(['error' => 'Unauthenticated.']);

        $asJson = $this->json($method, $uri, $this->payload());
        $asJson->assertStatus(401);
        $asJson->assertExactJson(['error' => 'Unauthenticated.']);

        $this->assertDatabaseCount('clients', 1);
        $this->assertSame('Untouched', $client->fresh()->name);
        $this->assertNotSoftDeleted($client);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function clientRoutes(): array
    {
        return [
            'index' => ['GET', '/api/v1/clients'],
            'store' => ['POST', '/api/v1/clients'],
            'show' => ['GET', '/api/v1/clients/{id}'],
            'update' => ['PUT', '/api/v1/clients/{id}'],
            'destroy' => ['DELETE', '/api/v1/clients/{id}'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Plano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanoTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_every_plan(): void
    {
        $free = Plano::factory()->create(['nome' => 'Free', 'valor_mensal' => 0]);
        $plus = Plano::factory()->create(['nome' => 'Plus', 'valor_mensal' => 187]);
        $this->autenticar();

        $response = $this->getJson('/api/v1/planos');

        $response->assertStatus(200);
        $response->assertExactJson([
            'data' => [
                [
                    'id' => $free->id,
                    'nome' => 'Free',
                    'valor_mensal' => 0,
                    'deleted_at' => null,
                    'created_at' => $free->created_at->toJSON(),
                    'updated_at' => $free->updated_at->toJSON(),
                ],
                [
                    'id' => $plus->id,
                    'nome' => 'Plus',
                    'valor_mensal' => 187,
                    'deleted_at' => null,
                    'created_at' => $plus->created_at->toJSON(),
                    'updated_at' => $plus->updated_at->toJSON(),
                ],
            ],
        ]);
    }

    public function test_index_does_not_list_deleted_plans(): void
    {
        Plano::factory()->create(['nome' => 'Basic']);
        Plano::factory()->create(['nome' => 'Antigo'])->delete();
        $this->autenticar();

        $response = $this->getJson('/api/v1/planos');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.nome', 'Basic');
    }

    public function test_index_requires_a_token(): void
    {
        Plano::factory()->create();

        $response = $this->get('/api/v1/planos');

        $response->assertStatus(401);
        $response->assertExactJson(['error' => 'Unauthenticated.']);
    }

    public function test_plans_are_read_only(): void
    {
        $plano = Plano::factory()->create();
        $this->autenticar();

        $this->postJson('/api/v1/planos', ['nome' => 'Novo', 'valor_mensal' => 10])->assertStatus(405);
        $this->getJson("/api/v1/planos/{$plano->id}")->assertStatus(404);
        $this->putJson("/api/v1/planos/{$plano->id}", ['nome' => 'Novo'])->assertStatus(404);
        $this->deleteJson("/api/v1/planos/{$plano->id}")->assertStatus(404);

        $this->assertDatabaseCount('planos', 1);
        $this->assertSame($plano->nome, $plano->fresh()->nome);
    }
}

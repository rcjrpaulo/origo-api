<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_every_plan(): void
    {
        $free = Plan::factory()->create(['name' => 'Free', 'monthly_price' => 0]);
        $plus = Plan::factory()->create(['name' => 'Plus', 'monthly_price' => 187]);
        $this->authenticate();

        $response = $this->getJson('/api/v1/plans');

        $response->assertStatus(200);
        $response->assertExactJson([
            'data' => [
                [
                    'id' => $free->id,
                    'name' => 'Free',
                    'monthly_price' => 0,
                    'deleted_at' => null,
                    'created_at' => $free->created_at->toJSON(),
                    'updated_at' => $free->updated_at->toJSON(),
                ],
                [
                    'id' => $plus->id,
                    'name' => 'Plus',
                    'monthly_price' => 187,
                    'deleted_at' => null,
                    'created_at' => $plus->created_at->toJSON(),
                    'updated_at' => $plus->updated_at->toJSON(),
                ],
            ],
        ]);
    }

    public function test_index_does_not_list_deleted_plans(): void
    {
        Plan::factory()->create(['name' => 'Basic']);
        Plan::factory()->create(['name' => 'Old'])->delete();
        $this->authenticate();

        $response = $this->getJson('/api/v1/plans');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.name', 'Basic');
    }

    public function test_index_requires_a_token(): void
    {
        Plan::factory()->create();

        $response = $this->get('/api/v1/plans');

        $response->assertStatus(401);
        $response->assertExactJson(['error' => 'Unauthenticated.']);
    }

    public function test_plans_are_read_only(): void
    {
        $plan = Plan::factory()->create();
        $this->authenticate();

        $this->postJson('/api/v1/plans', ['name' => 'New', 'monthly_price' => 10])->assertStatus(405);
        $this->getJson("/api/v1/plans/{$plan->id}")->assertStatus(404);
        $this->putJson("/api/v1/plans/{$plan->id}", ['name' => 'New'])->assertStatus(404);
        $this->deleteJson("/api/v1/plans/{$plan->id}")->assertStatus(404);

        $this->assertDatabaseCount('plans', 1);
        $this->assertSame($plan->name, $plan->fresh()->name);
    }
}

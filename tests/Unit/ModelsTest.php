<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Client;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_plan_knows_its_clients(): void
    {
        $plan = Plan::factory()->create();
        $otherPlan = Plan::factory()->create();
        $ana = Client::factory()->create(['name' => 'Ana']);
        $bia = Client::factory()->create(['name' => 'Bia']);
        $deleted = Client::factory()->create(['name' => 'Deleted']);
        $ana->plans()->sync([$plan->id, $otherPlan->id]);
        $bia->plans()->sync([$otherPlan->id]);
        $deleted->plans()->sync([$plan->id]);
        $deleted->delete();

        $this->assertSame(['Ana'], $plan->clients()->pluck('name')->all());
        $this->assertEqualsCanonicalizing(['Ana', 'Bia'], $otherPlan->clients()->pluck('name')->all());
    }

    public function test_a_client_only_sees_plans_that_were_not_deleted(): void
    {
        $basic = Plan::factory()->create(['name' => 'Basic']);
        $old = Plan::factory()->create(['name' => 'Old']);
        $client = Client::factory()->create();
        $client->plans()->sync([$basic->id, $old->id]);

        $old->delete();

        $this->assertSame(['Basic'], $client->plans()->pluck('name')->all());
    }

    public function test_free_plan_returns_only_the_free_plan_of_the_client(): void
    {
        $free = Plan::factory()->create(['name' => 'Free']);
        $plus = Plan::factory()->create(['name' => 'Plus']);
        $withFree = Client::factory()->create();
        $withFree->plans()->sync([$free->id, $plus->id]);
        $withoutFree = Client::factory()->create();
        $withoutFree->plans()->sync([$plus->id]);

        $this->assertSame([$free->id], $withFree->freePlan()->pluck('plans.id')->all());
        $this->assertSame([], $withoutFree->freePlan()->pluck('plans.id')->all());
    }

    /**
     * @param  list<string>  $plans
     */
    #[DataProvider('deleteRuleCases')]
    public function test_a_client_can_be_deleted_unless_it_is_from_sao_paulo_on_the_free_plan(string $state, array $plans, bool $canDelete): void
    {
        $client = Client::factory()->create(['state' => $state]);
        foreach ($plans as $name) {
            $client->plans()->attach(Plan::factory()->create(['name' => $name]));
        }

        $this->assertSame($canDelete, $client->canDelete);
    }

    /**
     * @return array<string, array{0: string, 1: list<string>, 2: bool}>
     */
    public static function deleteRuleCases(): array
    {
        return [
            'São Paulo with only the Free plan' => ['São Paulo', ['Free'], false],
            'São Paulo with Free and another plan' => ['São Paulo', ['Basic', 'Free'], false],
            'São Paulo without plans' => ['São Paulo', [], true],
            'São Paulo with paid plans only' => ['São Paulo', ['Basic', 'Plus'], true],
            'another state with the Free plan' => ['Minas Gerais', ['Free'], true],
            'another state without plans' => ['Minas Gerais', [], true],
        ];
    }

    public function test_the_birth_date_is_handled_as_a_date(): void
    {
        $client = Client::factory()->create(['birth_date' => '1993-03-07']);

        $this->assertSame('1993-03-07', $client->fresh()->birth_date->format('Y-m-d'));
        $this->assertSame('1993-03-07T00:00:00.000000Z', $client->fresh()->toArray()['birth_date']);
    }

    public function test_only_the_listed_client_and_plan_fields_can_be_mass_assigned(): void
    {
        $client = new Client(['name' => 'Ana', 'email' => 'ana@test.com', 'id' => 99, 'deleted_at' => now()]);
        $plan = new Plan(['name' => 'Free', 'monthly_price' => 0, 'id' => 99]);

        $this->assertSame(['name' => 'Ana', 'email' => 'ana@test.com'], $client->getAttributes());
        $this->assertSame(['name' => 'Free', 'monthly_price' => 0], $plan->getAttributes());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Cliente;
use App\Models\Plano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_plan_knows_its_clients(): void
    {
        $plano = Plano::factory()->create();
        $outroPlano = Plano::factory()->create();
        $ana = Cliente::factory()->create(['nome' => 'Ana']);
        $bia = Cliente::factory()->create(['nome' => 'Bia']);
        $apagado = Cliente::factory()->create(['nome' => 'Apagado']);
        $ana->planos()->sync([$plano->id, $outroPlano->id]);
        $bia->planos()->sync([$outroPlano->id]);
        $apagado->planos()->sync([$plano->id]);
        $apagado->delete();

        $this->assertSame(['Ana'], $plano->clientes()->pluck('nome')->all());
        $this->assertEqualsCanonicalizing(['Ana', 'Bia'], $outroPlano->clientes()->pluck('nome')->all());
    }

    public function test_a_client_only_sees_plans_that_were_not_deleted(): void
    {
        $basic = Plano::factory()->create(['nome' => 'Basic']);
        $antigo = Plano::factory()->create(['nome' => 'Antigo']);
        $cliente = Cliente::factory()->create();
        $cliente->planos()->sync([$basic->id, $antigo->id]);

        $antigo->delete();

        $this->assertSame(['Basic'], $cliente->planos()->pluck('nome')->all());
    }

    public function test_plano_free_returns_only_the_free_plan_of_the_client(): void
    {
        $free = Plano::factory()->create(['nome' => 'Free']);
        $plus = Plano::factory()->create(['nome' => 'Plus']);
        $comFree = Cliente::factory()->create();
        $comFree->planos()->sync([$free->id, $plus->id]);
        $semFree = Cliente::factory()->create();
        $semFree->planos()->sync([$plus->id]);

        $this->assertSame([$free->id], $comFree->planoFree()->pluck('planos.id')->all());
        $this->assertSame([], $semFree->planoFree()->pluck('planos.id')->all());
    }

    /**
     * @param  list<string>  $planos
     */
    #[DataProvider('deleteRuleCases')]
    public function test_a_client_can_be_deleted_unless_it_is_from_sao_paulo_on_the_free_plan(string $estado, array $planos, bool $podeDeletar): void
    {
        $cliente = Cliente::factory()->create(['estado' => $estado]);
        foreach ($planos as $nome) {
            $cliente->planos()->attach(Plano::factory()->create(['nome' => $nome]));
        }

        $this->assertSame($podeDeletar, $cliente->podeDeletar);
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
        $cliente = Cliente::factory()->create(['data_de_nascimento' => '1993-03-07']);

        $this->assertSame('1993-03-07', $cliente->fresh()->data_de_nascimento->format('Y-m-d'));
        $this->assertSame('1993-03-07T00:00:00.000000Z', $cliente->fresh()->toArray()['data_de_nascimento']);
    }

    public function test_only_the_listed_client_and_plan_fields_can_be_mass_assigned(): void
    {
        $cliente = new Cliente(['nome' => 'Ana', 'email' => 'ana@teste.com', 'id' => 99, 'deleted_at' => now()]);
        $plano = new Plano(['nome' => 'Free', 'valor_mensal' => 0, 'id' => 99]);

        $this->assertSame(['nome' => 'Ana', 'email' => 'ana@teste.com'], $cliente->getAttributes());
        $this->assertSame(['nome' => 'Free', 'valor_mensal' => 0], $plano->getAttributes());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Plano;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeders_create_the_demo_data(): void
    {
        $this->seed();

        $this->assertSame(['admin@admin.com'], User::pluck('email')->all());
        $this->assertSame(['Free', 'Basic', 'Plus'], Plano::orderBy('id')->pluck('nome')->all());
        $this->assertEquals([0, 100, 187], Plano::orderBy('id')->pluck('valor_mensal')->all());
        $this->assertSame(18, Cliente::count());
        $this->assertSame(6, Cliente::where('estado', 'São Paulo')->count());
        $this->assertSame(12, Cliente::where('estado', 'Minas Gerais')->count());
    }

    public function test_the_seeded_administrator_can_log_in(): void
    {
        $this->seed();

        $response = $this->postJson('/api/v1/auth/login', ['email' => 'admin@admin.com', 'password' => 'admin']);

        $response->assertStatus(200);
        $response->assertJsonStructure(['token']);
    }
}

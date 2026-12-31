<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;

abstract class TestCase extends BaseTestCase
{
    /**
     * Cria um token real do Sanctum (igual ao que o login devolve) e passa a
     * enviá-lo como "Authorization: Bearer" nas próximas requisições do teste.
     */
    protected function autenticar(?User $user = null): string
    {
        $user ??= User::factory()->create();

        return $this->usarToken($user->createToken('token-name')->plainTextToken);
    }

    /**
     * Troca o token enviado e esquece o usuário já resolvido, para que a
     * próxima requisição seja autenticada do zero (como em uma chamada real).
     */
    protected function usarToken(string $token): string
    {
        Auth::forgetGuards();
        $this->withToken($token);

        return $token;
    }
}

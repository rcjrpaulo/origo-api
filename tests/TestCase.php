<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;

abstract class TestCase extends BaseTestCase
{
    /**
     * Creates a real Sanctum token (the same kind the login returns) and sends
     * it as "Authorization: Bearer" in the next requests of the test.
     */
    protected function authenticate(?User $user = null): string
    {
        $user ??= User::factory()->create();

        return $this->useToken($user->createToken('token-name')->plainTextToken);
    }

    /**
     * Changes the token being sent and forgets the user already resolved, so that
     * the next request is authenticated from scratch (as in a real call).
     */
    protected function useToken(string $token): string
    {
        Auth::forgetGuards();
        $this->withToken($token);

        return $token;
    }
}

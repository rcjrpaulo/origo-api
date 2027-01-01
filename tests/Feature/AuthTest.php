<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_the_user_and_returns_it(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'test name 2',
            'email' => 'mail2@mail.com',
            'password' => 'password123123',
        ]);

        $user = User::where('email', 'mail2@mail.com')->firstOrFail();

        $response->assertStatus(200);
        $response->assertExactJson([
            'user' => [
                'id' => $user->id,
                'name' => 'test name 2',
                'email' => 'mail2@mail.com',
                'created_at' => $user->created_at->toJSON(),
                'updated_at' => $user->updated_at->toJSON(),
            ],
        ]);
        $this->assertNotSame('password123123', $user->password);
        $this->assertTrue(Hash::check('password123123', $user->password));
    }

    public function test_register_does_not_log_the_user_in(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'test name 2',
            'email' => 'mail2@mail.com',
            'password' => 'password123123',
        ])->assertStatus(200)->assertJsonMissingPath('token');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('invalidRegisterPayloads')]
    public function test_register_validates_the_payload(array $payload, string $error): void
    {
        User::factory()->create(['email' => 'existing@mail.com']);

        $response = $this->postJson('/api/v1/auth/register', $payload);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => $error]);
        $this->assertDatabaseCount('users', 1);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidRegisterPayloads(): array
    {
        return [
            'empty payload' => [
                [],
                'The name field is required. The email field is required. The password field is required. ',
            ],
            'invalid email' => [
                ['name' => 'x', 'email' => 'not-an-email', 'password' => 'x'],
                'The email must be a valid email address. ',
            ],
            'email already registered' => [
                ['name' => 'x', 'email' => 'existing@mail.com', 'password' => 'x'],
                'The email has already been taken. ',
            ],
            'missing password' => [
                ['name' => 'x', 'email' => 'new@mail.com'],
                'The password field is required. ',
            ],
            'name is not text' => [
                ['name' => ['x'], 'email' => 'new@mail.com', 'password' => 'x'],
                'The name must be a string. ',
            ],
            'password is not text' => [
                ['name' => 'x', 'email' => 'new@mail.com', 'password' => ['x']],
                'The password must be a string. ',
            ],
            'email is not text' => [
                ['name' => 'x', 'email' => ['new@mail.com'], 'password' => 'x'],
                'The email must be a valid email address. ',
            ],
        ];
    }

    public function test_login_returns_a_token_that_authenticates_the_user(): void
    {
        $user = User::factory()->create(['email' => 'admin@admin.com', 'password' => 'admin']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@admin.com',
            'password' => 'admin',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['token']);
        $this->assertCount(1, $response->json());

        $token = $response->json('token');
        $this->assertMatchesRegularExpression('/^\d+\|.+$/', $token);
        $this->assertTrue(PersonalAccessToken::findToken($token)->tokenable->is($user));

        $this->useToken($token);
        $this->getJson('/api/v1/auth/user')
            ->assertStatus(200)
            ->assertJsonPath('user.email', 'admin@admin.com');
    }

    public function test_each_login_creates_a_new_token(): void
    {
        $user = User::factory()->create(['password' => 'admin']);

        $first = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'admin'])->json('token');
        $second = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'admin'])->json('token');

        $this->assertNotSame($first, $second);
        $this->assertSame(2, $user->tokens()->count());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('invalidLoginPayloads')]
    public function test_login_rejects_invalid_credentials(array $payload, string $error): void
    {
        User::factory()->create(['email' => 'admin@admin.com', 'password' => 'admin']);

        $response = $this->postJson('/api/v1/auth/login', $payload);

        $response->assertStatus(422);
        $response->assertExactJson(['error' => $error]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidLoginPayloads(): array
    {
        return [
            'wrong password' => [
                ['email' => 'admin@admin.com', 'password' => 'wrong'],
                'The credentials sent are incorrect. ',
            ],
            'unknown email' => [
                ['email' => 'nobody@admin.com', 'password' => 'admin'],
                'The credentials sent are incorrect. ',
            ],
            'empty payload' => [
                [],
                'The email field is required. The password field is required. ',
            ],
            'missing password' => [
                ['email' => 'admin@admin.com'],
                'The password field is required. ',
            ],
            'password is not text' => [
                ['email' => 'admin@admin.com', 'password' => ['admin']],
                'The password must be a string. ',
            ],
            'email is a list of emails' => [
                ['email' => ['admin@admin.com'], 'password' => 'admin'],
                'The email must be a string. ',
            ],
        ];
    }

    public function test_user_returns_the_authenticated_user_without_sensitive_fields(): void
    {
        $user = User::factory()->create();
        $this->authenticate($user);

        $response = $this->getJson('/api/v1/auth/user');

        $response->assertStatus(200);
        $response->assertExactJson([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at->toJSON(),
                'created_at' => $user->created_at->toJSON(),
                'updated_at' => $user->updated_at->toJSON(),
            ],
        ]);
    }

    public function test_logout_revokes_only_the_token_used_in_the_request(): void
    {
        $user = User::factory()->create();
        $other = $user->createToken('token-name')->plainTextToken;
        $current = $this->authenticate($user);

        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertStatus(204);
        $this->assertSame('', $response->getContent());
        $this->assertNull(PersonalAccessToken::findToken($current));
        $this->assertNotNull(PersonalAccessToken::findToken($other));

        $this->useToken($current);
        $this->getJson('/api/v1/auth/user')->assertStatus(401);

        $this->useToken($other);
        $this->getJson('/api/v1/auth/user')->assertStatus(200);
    }

    public function test_logout_all_devices_revokes_every_token_of_the_user_only(): void
    {
        $user = User::factory()->create();
        $first = $user->createToken('token-name')->plainTextToken;
        $second = $user->createToken('token-name')->plainTextToken;
        $someoneElse = User::factory()->create()->createToken('token-name')->plainTextToken;

        $this->useToken($first);
        $response = $this->postJson('/api/v1/auth/logout-all-devices');

        $response->assertStatus(204);
        $this->assertSame('', $response->getContent());
        $this->assertSame(0, $user->tokens()->count());

        foreach ([$first, $second] as $token) {
            $this->useToken($token);
            $this->getJson('/api/v1/auth/user')->assertStatus(401);
        }

        $this->useToken($someoneElse);
        $this->getJson('/api/v1/auth/user')->assertStatus(200);
    }

    #[DataProvider('protectedRoutes')]
    public function test_protected_auth_routes_require_a_token(string $method, string $uri): void
    {
        $withoutAcceptHeader = $this->call($method, $uri);
        $withoutAcceptHeader->assertStatus(401);
        $withoutAcceptHeader->assertExactJson(['error' => 'Unauthenticated.']);

        $asJson = $this->json($method, $uri);
        $asJson->assertStatus(401);
        $asJson->assertExactJson(['error' => 'Unauthenticated.']);
    }

    #[DataProvider('protectedRoutes')]
    public function test_protected_auth_routes_reject_an_invalid_token(string $method, string $uri): void
    {
        User::factory()->create();

        $response = $this->withToken('1|token-that-does-not-exist')->json($method, $uri);

        $response->assertStatus(401);
        $response->assertExactJson(['error' => 'Unauthenticated.']);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function protectedRoutes(): array
    {
        return [
            'user' => ['GET', '/api/v1/auth/user'],
            'logout' => ['POST', '/api/v1/auth/logout'],
            'logout all devices' => ['POST', '/api/v1/auth/logout-all-devices'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Plano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiErrorTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_api_routes_return_the_standard_json_error(): void
    {
        $response = $this->get('/api/v1/nope');

        $response->assertStatus(404);
        $response->assertJsonStructure(['error']);
        $this->assertCount(1, $response->json());
    }

    public function test_methods_not_allowed_return_the_standard_json_error(): void
    {
        $response = $this->get('/api/v1/auth/login');

        $response->assertStatus(405);
        $response->assertJsonStructure(['error']);
        $this->assertStringContainsString('Supported methods: POST.', $response->json('error'));
    }

    public function test_errors_outside_the_api_keep_the_framework_default(): void
    {
        $response = $this->get('/nope');

        $response->assertStatus(404);
        $this->assertStringStartsWith('text/html', $response->headers->get('Content-Type'));
    }

    public function test_the_api_allows_sixty_requests_per_minute(): void
    {
        for ($i = 1; $i <= 60; $i++) {
            $response = $this->postJson('/api/v1/auth/login', []);
            $response->assertStatus(422);
            $response->assertHeader('X-RateLimit-Limit', 60);
            $response->assertHeader('X-RateLimit-Remaining', 60 - $i);
        }

        $blocked = $this->postJson('/api/v1/auth/login', []);

        $blocked->assertStatus(429);
        $blocked->assertExactJson(['error' => 'Too Many Attempts.']);

        $this->travel(61)->seconds();

        $this->postJson('/api/v1/auth/login', [])->assertStatus(422);
    }

    public function test_the_limit_is_counted_per_logged_in_user(): void
    {
        Plano::factory()->create();
        $this->autenticar();

        for ($i = 1; $i <= 60; $i++) {
            $this->getJson('/api/v1/planos')->assertStatus(200);
        }

        $this->getJson('/api/v1/planos')
            ->assertStatus(429)
            ->assertExactJson(['error' => 'Too Many Attempts.']);

        $this->autenticar();

        $this->getJson('/api/v1/planos')
            ->assertStatus(200)
            ->assertHeader('X-RateLimit-Remaining', 59);
    }

    public function test_requests_without_a_token_do_not_use_up_the_limit(): void
    {
        for ($i = 1; $i <= 61; $i++) {
            $this->getJson('/api/v1/planos')->assertStatus(401);
        }

        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertHeader('X-RateLimit-Remaining', 59);
    }

    public function test_the_api_answers_cors_preflight_requests_from_any_origin(): void
    {
        $response = $this->call('OPTIONS', '/api/v1/auth/login', server: [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
        ]);

        $response->assertStatus(204);
        $response->assertHeader('Access-Control-Allow-Origin', '*');
        $response->assertHeader('Access-Control-Allow-Methods', 'POST');
        $response->assertHeader('Access-Control-Allow-Headers', 'authorization,content-type');
    }

    public function test_api_responses_carry_the_cors_header(): void
    {
        $response = $this->withHeader('Origin', 'http://localhost:3000')->get('/api/v1/planos');

        $response->assertStatus(401);
        $response->assertHeader('Access-Control-Allow-Origin', '*');
    }
}

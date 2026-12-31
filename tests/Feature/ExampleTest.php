<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertExactJson([
            'app' => config('app.name'),
            'api' => url('/api/v1'),
        ]);
    }

    public function test_the_health_check_is_available(): void
    {
        $this->get('/up')->assertStatus(200);
    }
}

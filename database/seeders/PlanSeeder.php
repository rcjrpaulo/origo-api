<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Free',
                'monthly_price' => 0.00,
            ],
            [
                'name' => 'Basic',
                'monthly_price' => 100.00,
            ],
            [
                'name' => 'Plus',
                'monthly_price' => 187.00,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::factory()->create($plan);
        }
    }
}

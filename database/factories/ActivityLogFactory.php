<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fake()->numberBetween(1, 999999),
            'module' => fake()->randomElement(['material', 'valve', 'sales_order']),
            'module_ref_id' => fake()->numberBetween(1, 999999),
            'message' => fake()->sentence(),
        ];
    }
}

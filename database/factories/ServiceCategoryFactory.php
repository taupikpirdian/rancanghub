<?php

namespace Database\Factories;

use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceCategory>
 */
class ServiceCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->optional(0.7)->sentence(),
            'status' => ServiceCategory::STATUS_ACTIVE,
        ];
    }

    /**
     * Indicate an inactive service category.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ServiceCategory::STATUS_INACTIVE,
        ]);
    }
}

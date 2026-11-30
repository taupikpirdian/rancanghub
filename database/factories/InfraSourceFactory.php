<?php

namespace Database\Factories;

use App\Models\InfraSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InfraSource>
 */
class InfraSourceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'type' => fake()->randomElement(InfraSource::TYPES),
            'website' => fake()->optional(0.7)->url(),
            'notes' => fake()->optional(0.5)->sentence(),
            'status' => InfraSource::STATUS_ACTIVE,
        ];
    }

    /**
     * Indicate an internal infrastructure source.
     */
    public function internal(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => InfraSource::TYPE_INTERNAL,
        ]);
    }

    /**
     * Indicate an external infrastructure source.
     */
    public function external(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => InfraSource::TYPE_EXTERNAL,
        ]);
    }

    /**
     * Indicate an inactive source.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InfraSource::STATUS_INACTIVE,
        ]);
    }
}

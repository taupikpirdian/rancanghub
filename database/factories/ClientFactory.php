<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(Client::TYPES);

        return [
            'name' => $type === Client::TYPE_COMPANY ? fake()->company() : fake()->name(),
            'type' => $type,
            'pic_name' => $type === Client::TYPE_COMPANY ? fake()->name() : fake()->optional(0.4)->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'email' => fake()->safeEmail(),
            'billing_email' => fake()->optional(0.5)->safeEmail(),
            'address' => fake()->optional(0.7)->address(),
            'tax_number' => fake()->optional(0.5)->numerify('##.###.###.#-###.###'),
            'status' => Client::STATUS_ACTIVE,
            'notes' => fake()->optional(0.4)->sentence(),
        ];
    }

    /**
     * Indicate a company client.
     */
    public function company(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => fake()->company(),
            'type' => Client::TYPE_COMPANY,
            'pic_name' => fake()->name(),
        ]);
    }

    /**
     * Indicate an individual client.
     */
    public function individual(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => fake()->name(),
            'type' => Client::TYPE_INDIVIDUAL,
        ]);
    }

    /**
     * Indicate an inactive client.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Client::STATUS_INACTIVE,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\ServiceCatalog;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceCatalog>
 */
class ServiceCatalogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_category_id' => ServiceCategory::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->optional(0.7)->sentence(),
            'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
            'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
            'billing_unit' => fake()->randomElement(ServiceCatalog::DEFAULT_BILLING_UNITS),
            'default_price' => (string) (fake()->numberBetween(5, 250) * 10000).'.00',
            'currency' => ServiceCatalog::DEFAULT_CURRENCY,
            'status' => ServiceCatalog::STATUS_ACTIVE,
            'notes' => fake()->optional(0.4)->sentence(),
        ];
    }

    /**
     * Indicate a recurring service catalog.
     */
    public function recurring(string $cycle = ServiceCatalog::BILLING_CYCLE_MONTHLY): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
            'billing_cycle' => $cycle,
        ]);
    }

    /**
     * Indicate a one-time service catalog.
     */
    public function oneTime(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_cycle' => null,
        ]);
    }

    /**
     * Indicate a free service catalog.
     */
    public function free(): static
    {
        return $this->state(fn (array $attributes): array => [
            'default_price' => '0.00',
        ]);
    }

    /**
     * Indicate a custom-pricing service catalog.
     */
    public function customPricing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'default_price' => null,
        ]);
    }

    /**
     * Indicate an inactive service catalog.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ServiceCatalog::STATUS_INACTIVE,
        ]);
    }
}

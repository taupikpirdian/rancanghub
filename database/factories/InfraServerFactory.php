<?php

namespace Database\Factories;

use App\Models\InfraServer;
use App\Models\InfraSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InfraServer>
 */
class InfraServerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('SRV-####??'),
            'name' => fake()->domainWord().'-node',
            'type' => InfraServer::TYPE_VM,
            'infra_source_id' => InfraSource::factory(),
            'parent_id' => null,
            'hostname' => fake()->domainName(),
            'ip_address' => fake()->ipv4(),
            'management_ip' => null,
            'location' => null,
            'operating_system' => 'Ubuntu 24.04 LTS',
            'external_reference' => null,
            'cpu_model' => null,
            'cpu_cores' => 2,
            'ram_mb' => 4096,
            'storage_gb' => 80,
            'status' => InfraServer::STATUS_ACTIVE,
            'notes' => fake()->optional(0.4)->sentence(),
        ];
    }

    /**
     * Indicate a physical baremetal/HomeServer host.
     */
    public function physical(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => InfraServer::TYPE_PHYSICAL,
            'cpu_model' => 'AMD Ryzen 7 5700X',
            'cpu_cores' => 8,
            'ram_mb' => 32768,
            'storage_gb' => 1000,
            'location' => 'Rack HomeLab',
            'management_ip' => fake()->localIpv4(),
            'operating_system' => 'Proxmox VE 8',
        ]);
    }

    /**
     * Indicate an external VPS instance.
     */
    public function vps(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => InfraServer::TYPE_VPS,
            'infra_source_id' => InfraSource::factory()->external(),
            'external_reference' => fake()->bothify('VPS-####'),
        ]);
    }

    /**
     * Indicate an inactive server.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InfraServer::STATUS_INACTIVE,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\InfraServer;
use App\Models\InfraSource;
use Illuminate\Database\Seeder;

class InfraServerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(InfraSourceSeeder::class);

        $homelab = InfraSource::query()->where('name', 'HomeLab Proxmox')->first();
        $contabo = InfraSource::query()->where('name', 'Contabo VPS')->first();

        $host = InfraServer::firstOrCreate(
            ['name' => 'HomeServer Proxmox Node 01'],
            [
                'type' => InfraServer::TYPE_PHYSICAL,
                'infra_source_id' => $homelab?->id,
                'parent_id' => null,
                'hostname' => 'pve-01.homelab.local',
                'ip_address' => '192.168.10.10',
                'management_ip' => '192.168.10.2',
                'location' => 'Rack HomeLab Lt. 1',
                'operating_system' => 'Proxmox VE 8.2',
                'cpu_model' => 'AMD Ryzen 7 5700X',
                'cpu_cores' => 16,
                'ram_mb' => 65536,
                'storage_gb' => 2000,
                'status' => InfraServer::STATUS_ACTIVE,
                'notes' => 'Host utama untuk VM & container internal.',
            ],
        );

        InfraServer::firstOrCreate(
            ['name' => 'VM App Internal'],
            [
                'type' => InfraServer::TYPE_VM,
                'infra_source_id' => $homelab?->id,
                'parent_id' => $host->id,
                'hostname' => 'app-01.homelab.local',
                'ip_address' => '192.168.10.21',
                'operating_system' => 'Ubuntu 24.04 LTS',
                'cpu_cores' => 4,
                'ram_mb' => 8192,
                'storage_gb' => 120,
                'status' => InfraServer::STATUS_ACTIVE,
                'notes' => 'VM aplikasi internal.',
            ],
        );

        InfraServer::firstOrCreate(
            ['name' => 'VPS Production Gateway'],
            [
                'type' => InfraServer::TYPE_VPS,
                'infra_source_id' => $contabo?->id,
                'parent_id' => null,
                'hostname' => 'gw-prod.rancanghub.id',
                'ip_address' => '203.0.113.15',
                'operating_system' => 'Debian 12',
                'external_reference' => 'CTB-90421',
                'cpu_cores' => 4,
                'ram_mb' => 8192,
                'storage_gb' => 200,
                'status' => InfraServer::STATUS_ACTIVE,
                'notes' => 'VPS reverse proxy & gateway publik.',
            ],
        );
    }
}

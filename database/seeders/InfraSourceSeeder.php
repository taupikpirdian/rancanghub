<?php

namespace Database\Seeders;

use App\Models\InfraSource;
use Illuminate\Database\Seeder;

class InfraSourceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sources = [
            [
                'name' => 'HomeLab Proxmox',
                'type' => InfraSource::TYPE_INTERNAL,
                'website' => null,
                'notes' => 'Cluster HomeServer internal berbasis Proxmox VE.',
                'status' => InfraSource::STATUS_ACTIVE,
            ],
            [
                'name' => 'Server Rack Kantor',
                'type' => InfraSource::TYPE_INTERNAL,
                'website' => null,
                'notes' => 'Server fisik lokal pada jaringan internal kantor.',
                'status' => InfraSource::STATUS_ACTIVE,
            ],
            [
                'name' => 'Cloudflare',
                'type' => InfraSource::TYPE_EXTERNAL,
                'website' => 'https://dash.cloudflare.com',
                'notes' => 'DNS, CDN, dan Tunnel eksternal.',
                'status' => InfraSource::STATUS_ACTIVE,
            ],
            [
                'name' => 'Contabo VPS',
                'type' => InfraSource::TYPE_EXTERNAL,
                'website' => 'https://my.contabo.com',
                'notes' => 'Penyedia VPS eksternal untuk deployment cloud.',
                'status' => InfraSource::STATUS_ACTIVE,
            ],
        ];

        foreach ($sources as $source) {
            InfraSource::firstOrCreate(
                ['name' => $source['name']],
                $source,
            );
        }
    }
}

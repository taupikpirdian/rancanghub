<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $clients = [
            [
                'name' => 'PT Nusantara Digital Solusi',
                'type' => Client::TYPE_COMPANY,
                'pic_name' => 'Andi Wijaya',
                'phone' => '081234567890',
                'email' => 'ops@nusantaradigital.id',
                'billing_email' => 'finance@nusantaradigital.id',
                'address' => 'Jl. Jend. Sudirman Kav. 52, Jakarta Selatan',
                'tax_number' => '01.234.567.8-901.000',
                'status' => Client::STATUS_ACTIVE,
                'notes' => 'Client korporat dengan layanan dedicated server dan backup harian.',
            ],
            [
                'name' => 'CV Karya Mandiri Teknologi',
                'type' => Client::TYPE_COMPANY,
                'pic_name' => 'Rina Kartika',
                'phone' => '+62-811-2233-4455',
                'email' => 'it@karyamandiri.co.id',
                'billing_email' => 'it@karyamandiri.co.id',
                'address' => 'Jl. Asia Afrika No. 88, Bandung',
                'tax_number' => '02.345.678.9-402.000',
                'status' => Client::STATUS_ACTIVE,
                'notes' => 'Menggunakan cluster VPS dan maintenance bulanan.',
            ],
            [
                'name' => 'Budi Santoso',
                'type' => Client::TYPE_INDIVIDUAL,
                'pic_name' => null,
                'phone' => '085678901234',
                'email' => 'budi.santoso@example.com',
                'billing_email' => null,
                'address' => 'Perum Taman Melati Blok B4, Sleman',
                'tax_number' => null,
                'status' => Client::STATUS_ACTIVE,
                'notes' => 'Client individu untuk hosting aplikasi UMKM.',
            ],
            [
                'name' => 'PT Sinar Logistik Nusantara',
                'type' => Client::TYPE_COMPANY,
                'pic_name' => 'Hendra Kusuma',
                'phone' => '082199887766',
                'email' => 'admin@sinarlogistik.id',
                'billing_email' => 'ap@sinarlogistik.id',
                'address' => 'Kawasan Industri Jababeka Blok C2, Bekasi',
                'tax_number' => '03.456.789.0-431.000',
                'status' => Client::STATUS_INACTIVE,
                'notes' => 'Layanan ditangguhkan sementara menunggu perpanjangan kontrak.',
            ],
            [
                'name' => 'Siti Rahmawati',
                'type' => Client::TYPE_INDIVIDUAL,
                'pic_name' => null,
                'phone' => null,
                'email' => null,
                'billing_email' => null,
                'address' => null,
                'tax_number' => null,
                'status' => Client::STATUS_ACTIVE,
                'notes' => 'Client individu dengan data kontak minimal.',
            ],
        ];

        foreach ($clients as $client) {
            Client::withTrashed()->firstOrCreate(
                [
                    'name' => $client['name'],
                    'type' => $client['type'],
                ],
                $client,
            );
        }
    }
}

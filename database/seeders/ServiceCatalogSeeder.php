<?php

namespace Database\Seeders;

use App\Models\ServiceCatalog;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->call(ServiceCategorySeeder::class);

        $categories = ServiceCategory::query()->pluck('id', 'name');

        $catalogs = [
            [
                'name' => 'VPS Hosting',
                'category' => 'Infrastructure',
                'description' => 'Penyediaan dan pengelolaan virtual private server.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Instance',
                'default_price' => '500000.00',
                'notes' => 'Termasuk monitoring dasar dan snapshot mingguan.',
            ],
            [
                'name' => 'VPS Plan - 1 vCPU / 512 MB RAM',
                'category' => 'Infrastructure',
                'description' => '1 vCPU - 512 MB RAM - 10 GB SSD - 500 GB Transfer',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Instance',
                'default_price' => '65000.00',
                'currency' => 'IDR',
                'notes' => 'Paket VPS entry level.',
            ],
            [
                'name' => 'VPS Plan - 1 vCPU / 1 GB RAM',
                'category' => 'Infrastructure',
                'description' => '1 vCPU - 1 GB RAM - 25 GB SSD - 1000 GB Transfer',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Instance',
                'default_price' => '95000.00',
                'currency' => 'IDR',
                'notes' => 'Paket VPS ringan untuk aplikasi kecil.',
            ],
            [
                'name' => 'VPS Plan - 1 vCPU / 2 GB RAM',
                'category' => 'Infrastructure',
                'description' => '1 vCPU - 2 GB RAM - 50 GB SSD - 2 TB Transfer',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Instance',
                'default_price' => '190000.00',
                'currency' => 'IDR',
                'notes' => 'Paket VPS standar.',
            ],
            [
                'name' => 'VPS Plan - 2 vCPU / 2 GB RAM',
                'category' => 'Infrastructure',
                'description' => '2 vCPU - 2 GB RAM - 60 GB SSD - 3 TB Transfer',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Instance',
                'default_price' => '290000.00',
                'currency' => 'IDR',
                'notes' => 'Paket VPS multi-core ringan.',
            ],
            [
                'name' => 'VPS Plan - 2 vCPU / 4 GB RAM',
                'category' => 'Infrastructure',
                'description' => '2 vCPU - 4 GB RAM - 80 GB SSD - 4 TB Transfer',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Instance',
                'default_price' => '385000.00',
                'currency' => 'IDR',
                'notes' => 'Paket VPS produksi menengah.',
            ],
            [
                'name' => 'VPS Plan - 4 vCPU / 8 GB RAM',
                'category' => 'Infrastructure',
                'description' => '4 vCPU - 8 GB RAM - 160 GB SSD - 5 TB Transfer',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Instance',
                'default_price' => '770000.00',
                'currency' => 'IDR',
                'notes' => 'Paket VPS performa tinggi.',
            ],
            [
                'name' => 'Dedicated Server',
                'category' => 'Infrastructure',
                'description' => 'Server fisik khusus untuk beban kerja produksi.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Server',
                'default_price' => '2500000.00',
                'notes' => 'Alokasi hardware penuh pada rack atau node internal.',
            ],
            [
                'name' => 'Dedicated Server Custom',
                'category' => 'Infrastructure',
                'description' => 'Penyewaan dedicated server dengan spesifikasi dan harga sesuai kesepakatan client.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Server',
                'default_price' => null,
                'notes' => 'Harga final ditentukan saat pembuatan subscription sesuai spek server.',
            ],
            [
                'name' => 'Shared Hosting',
                'category' => 'Infrastructure',
                'description' => 'Paket hosting web terkelola untuk aplikasi ringan.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Package',
                'default_price' => '150000.00',
                'notes' => null,
            ],
            [
                'name' => 'Database Backup',
                'category' => 'Backup',
                'description' => 'Backup otomatis harian database dengan retensi 30 hari.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Database',
                'default_price' => '200000.00',
                'notes' => 'Mendukung PostgreSQL dan MySQL/MariaDB.',
            ],
            [
                'name' => 'Object Storage Backup',
                'category' => 'Backup',
                'description' => 'Penyimpanan backup terenkripsi berbasis S3 compatible.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Package',
                'default_price' => '350000.00',
                'notes' => null,
            ],
            [
                'name' => 'Application Maintenance',
                'category' => 'Maintenance',
                'description' => 'Pemeliharaan dan pengembangan berkelanjutan aplikasi sesuai kebutuhan operasional.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Application',
                'default_price' => null,
                'notes' => 'Harga dan cakupan final disesuaikan dengan kebutuhan serta kesepakatan client.',
                'maintenance_items' => [
                    'Pemeliharaan server dan infrastruktur, termasuk monitoring performa, backup data, dan memastikan layanan tetap berjalan.',
                    'Keamanan sistem, seperti update security server, patch kerentanan, dan perlindungan data konsumen.',
                    'Maintenance aplikasi, termasuk penanganan bug, troubleshooting, dan perbaikan jika ada kendala.',
                    'Pengembangan berkelanjutan, seperti penambahan fitur, penyempurnaan alur bisnis, dan penyesuaian aplikasi terhadap kebutuhan operasional.',
                    'Dukungan teknis, jadi kalau ada kendala atau kebutuhan penyesuaian, sudah ada pihak yang bertanggung jawab menanganinya.',
                ],
            ],
            [
                'name' => 'Server Maintenance',
                'category' => 'Maintenance',
                'description' => 'Pembaruan keamanan OS, tuning performa, dan audit log server.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
                'billing_unit' => 'Server',
                'default_price' => '125000.00',
                'notes' => null,
            ],
            [
                'name' => 'Domain Registration',
                'category' => 'Domain & SSL',
                'description' => 'Registrasi dan perpanjangan nama domain tahunan.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_YEARLY,
                'billing_unit' => 'Domain',
                'default_price' => '250000.00',
                'notes' => 'Harga referensi bervariasi per TLD.',
            ],
            [
                'name' => 'SSL Certificate',
                'category' => 'Domain & SSL',
                'description' => 'Penerbitan dan perpanjangan otomatis sertifikat SSL standar.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
                'billing_cycle' => ServiceCatalog::BILLING_CYCLE_YEARLY,
                'billing_unit' => 'Certificate',
                'default_price' => '0.00',
                'notes' => 'Paket gratis menggunakan Let\'s Encrypt terkelola.',
            ],
            [
                'name' => 'Technical Support',
                'category' => 'Technical Support',
                'description' => 'Dukungan teknis on-demand berbasis jam kerja engineer.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
                'billing_cycle' => null,
                'billing_unit' => 'Hour',
                'default_price' => '250000.00',
                'notes' => null,
            ],
            [
                'name' => 'Server Migration',
                'category' => 'Infrastructure',
                'description' => 'Migrasi server, database, dan konfigurasi layanan antar host.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
                'billing_cycle' => null,
                'billing_unit' => 'Project',
                'default_price' => '3000000.00',
                'notes' => null,
            ],
            [
                'name' => 'Application Development',
                'category' => 'Development',
                'description' => 'Pengembangan aplikasi atau modul kustom sesuai ruang lingkup proyek.',
                'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
                'billing_cycle' => null,
                'billing_unit' => 'Project',
                'default_price' => null,
                'notes' => 'Menggunakan skema Custom Pricing berdasarkan estimasi proyek.',
            ],
        ];

        foreach ($catalogs as $item) {
            $categoryId = $categories->get($item['category']);

            if ($categoryId === null) {
                continue;
            }

            ServiceCatalog::withTrashed()->firstOrCreate(
                [
                    'name' => $item['name'],
                    'service_category_id' => $categoryId,
                ],
                [
                    'description' => $item['description'],
                    'billing_type' => $item['billing_type'],
                    'billing_cycle' => $item['billing_cycle'],
                    'billing_unit' => $item['billing_unit'],
                    'default_price' => $item['default_price'],
                    'currency' => $item['currency'] ?? ServiceCatalog::DEFAULT_CURRENCY,
                    'status' => ServiceCatalog::STATUS_ACTIVE,
                    'notes' => $item['notes'],
                    'maintenance_items' => $item['maintenance_items'] ?? null,
                ],
            );
        }
    }
}

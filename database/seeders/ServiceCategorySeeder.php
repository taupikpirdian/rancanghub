<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Infrastructure',
                'description' => 'Layanan penyediaan dan pengelolaan server fisik, VPS, maupun hosting.',
                'status' => ServiceCategory::STATUS_ACTIVE,
            ],
            [
                'name' => 'Backup',
                'description' => 'Layanan pencadangan database, file aplikasi, dan object storage.',
                'status' => ServiceCategory::STATUS_ACTIVE,
            ],
            [
                'name' => 'Maintenance',
                'description' => 'Layanan pemeliharaan rutin server, sistem operasi, dan aplikasi.',
                'status' => ServiceCategory::STATUS_ACTIVE,
            ],
            [
                'name' => 'Domain & SSL',
                'description' => 'Layanan registrasi nama domain dan pengelolaan sertifikat SSL/TLS.',
                'status' => ServiceCategory::STATUS_ACTIVE,
            ],
            [
                'name' => 'Technical Support',
                'description' => 'Layanan bantuan teknis, konsultasi, dan troubleshooting.',
                'status' => ServiceCategory::STATUS_ACTIVE,
            ],
            [
                'name' => 'Development',
                'description' => 'Layanan pengembangan fitur, integrasi sistem, dan aplikasi kustom.',
                'status' => ServiceCategory::STATUS_ACTIVE,
            ],
            [
                'name' => 'Other',
                'description' => 'Layanan lain di luar kategori standar.',
                'status' => ServiceCategory::STATUS_ACTIVE,
            ],
        ];

        foreach ($categories as $category) {
            ServiceCategory::firstOrCreate(
                ['name' => $category['name']],
                $category,
            );
        }
    }
}

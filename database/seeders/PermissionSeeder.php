<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    public const PERMISSION_NAMES = [
        'view dashboard',
        'view users',
        'create users',
        'update users',
        'delete users',
        'view roles',
        'create roles',
        'update roles',
        'delete roles',
        'view permissions',
        'create permissions',
        'update permissions',
        'delete permissions',
        'view infra sources',
        'create infra sources',
        'update infra sources',
        'delete infra sources',
        'view infra servers',
        'create infra servers',
        'update infra servers',
        'delete infra servers',
        'view clients',
        'create clients',
        'update clients',
        'delete clients',
        'view service categories',
        'create service categories',
        'update service categories',
        'delete service categories',
        'view service catalogs',
        'create service catalogs',
        'update service catalogs',
        'delete service catalogs',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSION_NAMES as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

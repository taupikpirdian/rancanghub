<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->call(PermissionSeeder::class);

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', PermissionSeeder::PERMISSION_NAMES)
            ->get();

        $rolePermissions = [
            'superadmin' => PermissionSeeder::PERMISSION_NAMES,
            'admin' => [
                'view dashboard',
                'view users',
                'view clients',
                'create clients',
                'update clients',
                'delete clients',
                'view infra sources',
                'create infra sources',
                'update infra sources',
                'delete infra sources',
                'view infra servers',
                'create infra servers',
                'update infra servers',
                'delete infra servers',
            ],
            'user' => ['view dashboard', 'view clients', 'view infra sources', 'view infra servers'],
        ];

        foreach ($rolePermissions as $roleName => $names) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->givePermissionTo($permissions->whereIn('name', $names));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

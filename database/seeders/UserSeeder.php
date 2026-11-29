<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $accounts = [
            ['name' => 'SuperAdmin', 'email' => 'superadmin@rancanghub.test', 'password' => 'password', 'role' => 'superadmin'],
            ['name' => 'Admin', 'email' => 'admin@rancanghub.test', 'password' => 'password', 'role' => 'admin'],
            ['name' => 'User', 'email' => 'user@rancanghub.test', 'password' => 'password', 'role' => 'user'],
        ];

        DB::transaction(function () use ($accounts): void {
            foreach ($accounts as $account) {
                $user = User::withTrashed()->firstOrCreate(
                    ['email' => $account['email']],
                    [
                        'name' => $account['name'],
                        'password' => $account['password'],
                        'is_active' => true,
                        'email_verified_at' => now(),
                    ],
                );

                if ($user->wasRecentlyCreated || ! $user->hasRole($account['role'])) {
                    $user->syncRoles([Role::findByName($account['role'], 'web')]);
                }
            }
        });
    }
}

<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DummyUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $accounts = [
            ['name' => 'Super Admin', 'email' => 'superadmin@example.com', 'role' => 'superadmin'],
            ['name' => 'Admin', 'email' => 'admin@example.com', 'role' => 'admin'],
            ['name' => 'User', 'email' => 'user@example.com', 'role' => 'user'],
        ];

        DB::transaction(function () use ($accounts): void {
            foreach ($accounts as $account) {
                $user = User::withTrashed()->firstOrCreate(
                    ['email' => $account['email']],
                    [
                        'name' => $account['name'],
                        'password' => 'Password123!',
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

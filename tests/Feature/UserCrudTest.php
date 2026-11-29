<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['superadmin', 'admin', 'user'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    private function signInAs(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    public function test_only_superadmin_can_access_user_management(): void
    {
        $target = User::factory()->create();

        $this->get('/users')->assertRedirect('/login');

        $this->signInAs('admin');
        $this->get('/users')->assertForbidden();
        $this->post('/users', [
            'name' => 'Baru',
            'email' => 'baru@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'role' => 'user',
            'is_active' => true,
        ])->assertForbidden();
        $this->put('/users/'.$target->id, [
            'name' => 'Baru',
            'email' => 'baru@example.com',
            'role' => 'user',
            'is_active' => true,
        ])->assertForbidden();
        $this->patch('/users/'.$target->id.'/status', ['is_active' => false])->assertForbidden();
        $this->delete('/users/'.$target->id)->assertForbidden();
    }

    public function test_users_list_is_paginated_and_filtered_on_server(): void
    {
        $this->signInAs('superadmin');
        $admin = User::factory()->create([
            'name' => 'Admin Nonaktif',
            'email' => 'admin-off@example.com',
            'is_active' => false,
        ]);
        $admin->assignRole('admin');
        User::factory()->count(10)->create();

        $this->get('/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Users/Index')
                ->has('users.data', 10)
                ->where('users.meta.total', 12)
                ->where('auth.canManageUsers', true)
                ->where('navigation.users', '/users'));

        $this->get('/users?search=admin-off&role=admin&status=inactive')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $admin->id)
                ->where('users.data.0.role', 'admin')
                ->where('users.data.0.is_active', false));
    }

    public function test_superadmin_can_create_and_update_user_with_single_role(): void
    {
        $this->signInAs('superadmin');

        $this->post('/users', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ])->assertRedirect('/users');

        $user = User::query()->where('email', 'budi@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('password123', $user->password));

        $this->put('/users/'.$user->id, [
            'name' => 'Budi Updated',
            'email' => 'budi@example.com',
            'password' => '',
            'password_confirmation' => '',
            'role' => 'user',
            'is_active' => false,
        ])->assertRedirect('/users');

        $user->refresh();
        $this->assertSame('Budi Updated', $user->name);
        $this->assertFalse($user->is_active);
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_superadmin_can_toggle_status_and_delete_other_users_but_not_self_or_superadmin(): void
    {
        $actor = $this->signInAs('superadmin');
        $otherUser = User::factory()->create(['is_active' => true]);
        $otherUser->assignRole('user');
        $otherSuperadmin = User::factory()->create(['is_active' => true]);
        $otherSuperadmin->assignRole('superadmin');

        $this->patch('/users/'.$actor->id.'/status', ['is_active' => false])
            ->assertSessionHasErrors(['is_active']);

        $this->patch('/users/'.$otherUser->id.'/status', ['is_active' => false])
            ->assertRedirect();
        $this->assertFalse($otherUser->fresh()->is_active);

        $this->delete('/users/'.$actor->id)->assertForbidden();
        $this->delete('/users/'.$otherSuperadmin->id)->assertForbidden();

        $this->delete('/users/'.$otherUser->id)->assertRedirect('/users');
        $this->assertSoftDeleted($otherUser);
        $this->assertFalse($otherUser->fresh()->is_active);
    }
}

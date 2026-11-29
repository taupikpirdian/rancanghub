<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleCrudTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function signInAsSuperadmin(): void
    {
        Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $this->actingAs(User::factory()->create()->assignRole('superadmin'));
    }

    public function test_guests_are_redirected_and_other_roles_are_forbidden(): void
    {
        $this->get('/roles')->assertRedirect('/login');

        Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $this->actingAs(User::factory()->create()->assignRole('user'));
        $role = Role::factory()->create(['name' => 'custom-role']);

        $this->get('/roles')->assertForbidden();
        $this->post('/roles', ['name' => 'editor'])->assertForbidden();
        $this->put('/roles/'.$role->id, ['name' => 'editor'])->assertForbidden();
        $this->delete('/roles/'.$role->id)->assertForbidden();
    }

    public function test_superadmin_sees_roles_in_the_list(): void
    {
        $this->signInAsSuperadmin();
        $role = Role::factory()->create(['name' => 'editor']);
        $permission = Permission::factory()->create(['name' => 'edit articles']);
        $role->givePermissionTo($permission);

        $this->get('/roles')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Roles/Index')
                ->has('roles')
                ->where('auth.canManageRoles', true)
                ->where('navigation.roles', '/roles'));
    }

    public function test_admin_cannot_open_the_page_or_manage_roles(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->actingAs(User::factory()->create()->assignRole('admin'));

        $this->get('/roles')->assertForbidden();
        $this->post('/roles', ['name' => 'supervisor'])->assertForbidden();
        $this->assertDatabaseMissing('roles', ['name' => 'supervisor', 'guard_name' => 'web']);
    }

    public function test_superadmin_creates_a_role_with_permissions(): void
    {
        $this->signInAsSuperadmin();
        $perm1 = Permission::factory()->create(['name' => 'read posts']);
        $perm2 = Permission::factory()->create(['name' => 'write posts']);

        $this->post('/roles', [
            'name' => 'content editor',
            'permissions' => [$perm1->name, $perm2->name],
        ])->assertRedirect('/roles');

        $this->assertDatabaseHas('roles', ['name' => 'content editor', 'guard_name' => 'web']);
        $role = Role::findByName('content editor', 'web');
        $this->assertTrue($role->hasPermissionTo('read posts'));
        $this->assertTrue($role->hasPermissionTo('write posts'));
    }

    public function test_name_is_required_unique_and_guard_is_web(): void
    {
        $this->signInAsSuperadmin();
        Role::factory()->create(['name' => 'auditor']);

        $this->post('/roles', ['name' => ''])
            ->assertSessionHasErrors(['name']);

        $this->post('/roles', ['name' => 'auditor'])
            ->assertSessionHasErrors(['name']);

        $this->post('/roles', ['name' => 'moderator', 'guard_name' => 'api'])
            ->assertRedirect('/roles');

        $this->assertDatabaseHas('roles', ['name' => 'moderator', 'guard_name' => 'web']);
    }

    public function test_superadmin_updates_a_role_and_syncs_permissions(): void
    {
        $this->signInAsSuperadmin();
        $role = Role::factory()->create(['name' => 'old-name']);
        $perm1 = Permission::factory()->create(['name' => 'initial-perm']);
        $perm2 = Permission::factory()->create(['name' => 'new-perm']);
        $role->givePermissionTo($perm1);

        $this->put('/roles/'.$role->id, [
            'name' => 'new-name',
            'permissions' => [$perm2->name],
        ])->assertRedirect('/roles');

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'new-name']);
        $role->refresh();
        $this->assertFalse($role->hasPermissionTo('initial-perm'));
        $this->assertTrue($role->hasPermissionTo('new-perm'));
    }

    public function test_superadmin_cannot_delete_superadmin_role(): void
    {
        $this->signInAsSuperadmin();
        $superadminRole = Role::findByName('superadmin', 'web');

        $this->delete('/roles/'.$superadminRole->id)
            ->assertRedirect('/roles')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $superadminRole->id, 'name' => 'superadmin']);
    }

    public function test_superadmin_deletes_a_custom_role(): void
    {
        $this->signInAsSuperadmin();
        $role = Role::factory()->create(['name' => 'temporary-role']);

        $this->delete('/roles/'.$role->id)
            ->assertRedirect('/roles');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }
}

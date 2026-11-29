<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PermissionCrudTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function signInAsSuperadmin(): void
    {
        Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $this->actingAs(User::factory()->create()->assignRole('superadmin'));
    }

    public function test_guests_are_redirected_and_other_roles_are_forbidden(): void
    {
        $this->get('/permissions')->assertRedirect('/login');

        Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $this->actingAs(User::factory()->create()->assignRole('user'));
        $permission = Permission::factory()->create();

        $this->get('/permissions')->assertForbidden();
        $this->post('/permissions', ['name' => 'view audit'])->assertForbidden();
        $this->put('/permissions/'.$permission->id, ['name' => 'view audit'])->assertForbidden();
        $this->delete('/permissions/'.$permission->id)->assertForbidden();
    }

    public function test_superadmin_sees_permissions_in_the_list(): void
    {
        $this->signInAsSuperadmin();
        $permission = Permission::factory()->create(['name' => 'view audit']);

        $this->get('/permissions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Permissions/Index')
                ->where('permissions.0.id', $permission->id)
                ->where('permissions.0.name', 'view audit')
                ->where('permissions.0.guard_name', 'web')
                ->where('auth.canManagePermissions', true)
                ->where('navigation.permissions', '/permissions'));
    }

    public function test_admin_cannot_open_the_page_or_manage_permissions(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->actingAs(User::factory()->create()->assignRole('admin'));

        $this->get('/permissions')->assertForbidden();
        $this->post('/permissions', ['name' => 'view audit'])->assertForbidden();
        $this->assertDatabaseMissing('permissions', ['name' => 'view audit', 'guard_name' => 'web']);
    }

    public function test_superadmin_creates_a_web_permission(): void
    {
        $this->signInAsSuperadmin();

        $this->post('/permissions', ['name' => 'view audit'])
            ->assertRedirect('/permissions');

        $this->assertDatabaseHas('permissions', ['name' => 'view audit', 'guard_name' => 'web']);
    }

    public function test_name_is_required_unique_and_guard_is_web(): void
    {
        $this->signInAsSuperadmin();
        Permission::factory()->create(['name' => 'view audit']);

        $this->post('/permissions', ['name' => ''])
            ->assertSessionHasErrors(['name']);

        $this->post('/permissions', ['name' => 'view audit'])
            ->assertSessionHasErrors(['name']);

        $this->post('/permissions', ['name' => 'edit audit', 'guard_name' => 'api'])
            ->assertRedirect('/permissions');

        $this->assertDatabaseHas('permissions', ['name' => 'edit audit', 'guard_name' => 'web']);
    }

    public function test_superadmin_updates_and_deletes_a_permission(): void
    {
        $this->signInAsSuperadmin();
        $permission = Permission::factory()->create(['name' => 'old perm']);

        $this->put('/permissions/'.$permission->id, ['name' => 'new perm'])
            ->assertRedirect('/permissions');

        $this->assertDatabaseHas('permissions', ['id' => $permission->id, 'name' => 'new perm']);

        $this->delete('/permissions/'.$permission->id)
            ->assertRedirect('/permissions');

        $this->assertDatabaseMissing('permissions', ['id' => $permission->id]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\ServiceCatalog;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ServiceCategoryCrudTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function createUserWithRole(string $role): User
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_guests_cannot_access_service_categories(): void
    {
        $category = ServiceCategory::factory()->create();

        $this->get('/services/categories')->assertRedirect('/login');
        $this->post('/services/categories', [])->assertRedirect('/login');
        $this->put('/services/categories/'.$category->id, [])->assertRedirect('/login');
        $this->patch('/services/categories/'.$category->id.'/status', ['status' => ServiceCategory::STATUS_INACTIVE])
            ->assertRedirect('/login');
        $this->delete('/services/categories/'.$category->id)->assertRedirect('/login');
    }

    public function test_category_endpoints_enforce_permissions(): void
    {
        $this->seed(RoleSeeder::class);
        $category = ServiceCategory::factory()->create();

        $noPermUser = User::factory()->create();
        $this->actingAs($noPermUser);

        $this->get('/services/categories')->assertForbidden();
        $this->post('/services/categories', [
            'name' => 'Blocked',
            'status' => ServiceCategory::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->put('/services/categories/'.$category->id, [
            'name' => 'Blocked',
            'status' => ServiceCategory::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->patch('/services/categories/'.$category->id.'/status', ['status' => ServiceCategory::STATUS_INACTIVE])
            ->assertForbidden();
        $this->delete('/services/categories/'.$category->id)->assertForbidden();

        $viewer = User::factory()->create();
        $viewer->assignRole('user');
        $this->actingAs($viewer);

        $this->get('/services/categories')->assertOk();
        $this->post('/services/categories', [
            'name' => 'Viewer Blocked',
            'status' => ServiceCategory::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->put('/services/categories/'.$category->id, [
            'name' => 'Viewer Blocked',
            'status' => ServiceCategory::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->patch('/services/categories/'.$category->id.'/status', ['status' => ServiceCategory::STATUS_INACTIVE])
            ->assertForbidden();
        $this->delete('/services/categories/'.$category->id)->assertForbidden();
    }

    public function test_authorized_user_can_create_update_toggle_status_and_delete_unused_category(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $this->post('/services/categories', [
            'name' => '  Cloud Security  ',
            'description' => '  Firewall dan hardening  ',
            'status' => ServiceCategory::STATUS_ACTIVE,
        ])->assertRedirect('/services/catalogs');

        $category = ServiceCategory::query()->where('name', 'Cloud Security')->firstOrFail();
        $this->assertSame('Firewall dan hardening', $category->description);
        $this->assertSame(ServiceCategory::STATUS_ACTIVE, $category->status);

        $this->get('/services/categories')
            ->assertOk()
            ->assertJsonPath('categories.0.name', 'Cloud Security')
            ->assertJsonPath('categories.0.can_delete', true);

        $this->put('/services/categories/'.$category->id, [
            'name' => 'Managed Security',
            'description' => 'Updated desc',
            'status' => ServiceCategory::STATUS_ACTIVE,
        ])->assertRedirect('/services/catalogs');

        $this->assertSame('Managed Security', $category->fresh()->name);

        $this->patch('/services/categories/'.$category->id.'/status', [
            'status' => ServiceCategory::STATUS_INACTIVE,
        ])->assertRedirect('/services/catalogs');

        $this->assertSame(ServiceCategory::STATUS_INACTIVE, $category->fresh()->status);

        $this->delete('/services/categories/'.$category->id)
            ->assertRedirect('/services/catalogs');

        $this->assertDatabaseMissing('service_categories', ['id' => $category->id]);
    }

    public function test_category_name_must_be_unique(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $existing = ServiceCategory::factory()->create(['name' => 'Backup']);
        $other = ServiceCategory::factory()->create(['name' => 'Maintenance']);

        $this->post('/services/categories', [
            'name' => 'Backup',
            'status' => ServiceCategory::STATUS_ACTIVE,
        ])->assertSessionHasErrors('name');

        $this->put('/services/categories/'.$other->id, [
            'name' => 'Backup',
            'status' => ServiceCategory::STATUS_ACTIVE,
        ])->assertSessionHasErrors('name');

        $this->put('/services/categories/'.$existing->id, [
            'name' => 'Backup',
            'status' => ServiceCategory::STATUS_ACTIVE,
        ])->assertRedirect('/services/catalogs');
    }

    public function test_category_cannot_be_deleted_when_used_by_active_or_soft_deleted_catalog(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $activeCatalogCategory = ServiceCategory::factory()->create(['name' => 'Active Used']);
        ServiceCatalog::factory()->create(['service_category_id' => $activeCatalogCategory->id]);

        $this->delete('/services/categories/'.$activeCatalogCategory->id)
            ->assertRedirect('/services/catalogs')
            ->assertSessionHasErrors('category');
        $this->assertDatabaseHas('service_categories', ['id' => $activeCatalogCategory->id]);

        $trashedCatalogCategory = ServiceCategory::factory()->create(['name' => 'Trashed Used']);
        $catalog = ServiceCatalog::factory()->create(['service_category_id' => $trashedCatalogCategory->id]);
        $catalog->delete();

        $this->delete('/services/categories/'.$trashedCatalogCategory->id)
            ->assertRedirect('/services/catalogs')
            ->assertSessionHasErrors('category');
        $this->assertDatabaseHas('service_categories', ['id' => $trashedCatalogCategory->id]);
    }

    public function test_service_category_seeder_is_idempotent_and_preserves_custom_changes(): void
    {
        $this->seed(ServiceCategorySeeder::class);
        $infra = ServiceCategory::query()->where('name', 'Infrastructure')->firstOrFail();
        $infra->update(['description' => 'Custom edited description']);

        $this->seed(ServiceCategorySeeder::class);

        $this->assertSame(7, ServiceCategory::query()->count());
        $this->assertSame('Custom edited description', $infra->fresh()->description);
    }
}

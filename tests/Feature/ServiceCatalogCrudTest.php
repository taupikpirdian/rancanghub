<?php

namespace Tests\Feature;

use App\Models\ServiceCatalog;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceCatalogCrudTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function createUserWithRole(string $role): User
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_guests_cannot_access_service_catalogs(): void
    {
        $catalog = ServiceCatalog::factory()->create();

        $this->get('/services/catalogs')->assertRedirect('/login');
        $this->post('/services/catalogs', [])->assertRedirect('/login');
        $this->put('/services/catalogs/'.$catalog->id, [])->assertRedirect('/login');
        $this->patch('/services/catalogs/'.$catalog->id.'/status', ['status' => ServiceCatalog::STATUS_INACTIVE])
            ->assertRedirect('/login');
        $this->delete('/services/catalogs/'.$catalog->id)->assertRedirect('/login');
    }

    public function test_catalog_endpoints_enforce_permissions(): void
    {
        $this->seed(RoleSeeder::class);
        $category = ServiceCategory::factory()->create();
        $catalog = ServiceCatalog::factory()->create(['service_category_id' => $category->id]);

        $noPermUser = User::factory()->create();
        $this->actingAs($noPermUser);

        $this->get('/services/catalogs')->assertForbidden();
        $this->post('/services/catalogs', [
            'service_category_id' => $category->id,
            'name' => 'Blocked Service',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_unit' => 'Project',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->put('/services/catalogs/'.$catalog->id, [
            'service_category_id' => $category->id,
            'name' => 'Blocked Update',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_unit' => 'Project',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->patch('/services/catalogs/'.$catalog->id.'/status', ['status' => ServiceCatalog::STATUS_INACTIVE])
            ->assertForbidden();
        $this->delete('/services/catalogs/'.$catalog->id)->assertForbidden();

        $viewer = User::factory()->create();
        $viewer->assignRole('user');
        $this->actingAs($viewer);

        $this->get('/services/catalogs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Services/Catalogs/Index')
                ->where('navigation.serviceCatalogs', '/services/catalogs')
                ->where('auth.canManageServices', true)
                ->where('auth.canViewServiceCatalogs', true)
                ->where('auth.canCreateServiceCatalogs', false)
                ->where('auth.canUpdateServiceCatalogs', false)
                ->where('auth.canDeleteServiceCatalogs', false));

        $this->post('/services/catalogs', [
            'service_category_id' => $category->id,
            'name' => 'Viewer Blocked',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_unit' => 'Project',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->put('/services/catalogs/'.$catalog->id, [
            'service_category_id' => $category->id,
            'name' => 'Viewer Blocked',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_unit' => 'Project',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->patch('/services/catalogs/'.$catalog->id.'/status', ['status' => ServiceCatalog::STATUS_INACTIVE])
            ->assertForbidden();
        $this->delete('/services/catalogs/'.$catalog->id)->assertForbidden();
    }

    public function test_authorized_user_can_create_catalog_with_auto_generated_unique_immutable_code(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $category = ServiceCategory::factory()->create(['name' => 'Infrastructure']);

        $this->post('/services/catalogs', [
            'service_category_id' => $category->id,
            'name' => '  VPS Hosting  ',
            'description' => '  VPS cloud managed  ',
            'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
            'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
            'billing_unit' => '  Instance  ',
            'default_price' => '500000',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
            'notes' => '  Include monitoring  ',
        ])->assertRedirect('/services/catalogs');

        $first = ServiceCatalog::query()->where('name', 'VPS Hosting')->firstOrFail();
        $this->assertStringStartsWith('SVC-', $first->code);
        $this->assertSame('500000.00', $first->default_price);
        $this->assertSame('Instance', $first->billing_unit);

        $this->post('/services/catalogs', [
            'service_category_id' => $category->id,
            'name' => 'VPS Hosting Free',
            'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
            'billing_cycle' => ServiceCatalog::BILLING_CYCLE_YEARLY,
            'billing_unit' => 'Instance',
            'default_price' => '0',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertRedirect('/services/catalogs');

        $freeService = ServiceCatalog::query()->where('name', 'VPS Hosting Free')->firstOrFail();
        $this->assertSame('0.00', $freeService->default_price);
        $this->assertNotSame($first->code, $freeService->code);

        $this->post('/services/catalogs', [
            'service_category_id' => $category->id,
            'name' => 'Custom Migration',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_cycle' => null,
            'billing_unit' => 'Project',
            'default_price' => null,
            'currency' => 'USD',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertRedirect('/services/catalogs');

        $customService = ServiceCatalog::query()->where('name', 'Custom Migration')->firstOrFail();
        $this->assertNull($customService->default_price);
        $this->assertNull($customService->billing_cycle);

        $originalCode = $first->code;
        $this->put('/services/catalogs/'.$first->id, [
            'code' => 'SVC-TAMPERED',
            'service_category_id' => $category->id,
            'name' => 'VPS Hosting Updated',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_cycle' => null,
            'billing_unit' => 'Project',
            'default_price' => '750000.50',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertRedirect('/services/catalogs');

        $first->refresh();
        $this->assertSame($originalCode, $first->code);
        $this->assertSame('VPS Hosting Updated', $first->name);
        $this->assertSame(ServiceCatalog::BILLING_TYPE_ONE_TIME, $first->billing_type);
        $this->assertNull($first->billing_cycle);
        $this->assertSame('750000.50', $first->default_price);

        $first->update(['code' => 'SVC-DIRECT-MUTATION']);
        $this->assertSame($originalCode, $first->fresh()->code);

        $this->expectException(QueryException::class);
        ServiceCatalog::factory()->create(['code' => $originalCode]);
    }

    public function test_catalog_validation_enforces_required_category_billing_rules_and_price_precision(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $activeCategory = ServiceCategory::factory()->create(['status' => ServiceCategory::STATUS_ACTIVE]);
        $inactiveCategory = ServiceCategory::factory()->inactive()->create();

        $this->post('/services/catalogs', [
            'service_category_id' => '',
            'name' => '   ',
            'billing_type' => 'weekly_invalid',
            'billing_cycle' => 'invalid_cycle',
            'billing_unit' => '',
            'default_price' => '-100',
            'currency' => 'idr',
            'status' => 'unknown',
        ])->assertSessionHasErrors([
            'service_category_id',
            'name',
            'billing_type',
            'billing_cycle',
            'billing_unit',
            'default_price',
            'currency',
            'status',
        ]);

        // Inactive category rejected for new catalog
        $this->post('/services/catalogs', [
            'service_category_id' => $inactiveCategory->id,
            'name' => 'Inactive Cat Service',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_unit' => 'Project',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertSessionHasErrors('service_category_id');

        // Recurring requires billing_cycle
        $this->post('/services/catalogs', [
            'service_category_id' => $activeCategory->id,
            'name' => 'Recurring Missing Cycle',
            'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
            'billing_cycle' => null,
            'billing_unit' => 'Instance',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertSessionHasErrors('billing_cycle');

        // One Time prohibits non-null billing_cycle
        $this->post('/services/catalogs', [
            'service_category_id' => $activeCategory->id,
            'name' => 'One Time With Cycle',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_cycle' => ServiceCatalog::BILLING_CYCLE_MONTHLY,
            'billing_unit' => 'Project',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertSessionHasErrors('billing_cycle');

        // Price precision > 2 decimals rejected
        $this->post('/services/catalogs', [
            'service_category_id' => $activeCategory->id,
            'name' => 'Precision Too High',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_unit' => 'Project',
            'default_price' => '150000.123',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertSessionHasErrors('default_price');

        // Existing catalog using an inactive category can still be updated without switching category,
        // but cannot switch to a different inactive category.
        $existingUsingInactive = ServiceCatalog::factory()->create([
            'service_category_id' => $inactiveCategory->id,
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_cycle' => null,
        ]);
        $otherInactive = ServiceCategory::factory()->inactive()->create();

        $this->put('/services/catalogs/'.$existingUsingInactive->id, [
            'service_category_id' => $inactiveCategory->id,
            'name' => 'Still Editable',
            'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING,
            'billing_cycle' => ServiceCatalog::BILLING_CYCLE_QUARTERLY,
            'billing_unit' => 'Package',
            'default_price' => '250000',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertRedirect('/services/catalogs');

        $this->assertSame('Still Editable', $existingUsingInactive->fresh()->name);
        $this->assertSame(ServiceCatalog::BILLING_CYCLE_QUARTERLY, $existingUsingInactive->fresh()->billing_cycle);

        $this->put('/services/catalogs/'.$existingUsingInactive->id, [
            'service_category_id' => $otherInactive->id,
            'name' => 'Switch To Other Inactive',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_unit' => 'Package',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertSessionHasErrors('service_category_id');
    }

    public function test_authorized_user_can_toggle_status_and_soft_delete_catalog(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $catalog = ServiceCatalog::factory()->create(['status' => ServiceCatalog::STATUS_ACTIVE]);
        $code = $catalog->code;

        $this->patch('/services/catalogs/'.$catalog->id.'/status', ['status' => ServiceCatalog::STATUS_INACTIVE])
            ->assertRedirect();
        $this->assertSame(ServiceCatalog::STATUS_INACTIVE, $catalog->fresh()->status);

        $this->patch('/services/catalogs/'.$catalog->id.'/status', ['status' => ServiceCatalog::STATUS_ACTIVE])
            ->assertRedirect();
        $this->assertSame(ServiceCatalog::STATUS_ACTIVE, $catalog->fresh()->status);

        $this->delete('/services/catalogs/'.$catalog->id)->assertRedirect('/services/catalogs');
        $this->assertSoftDeleted('service_catalogs', ['id' => $catalog->id]);
        $this->assertSame($code, ServiceCatalog::withTrashed()->findOrFail($catalog->id)->code);

        $this->get('/services/catalogs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('catalogs.meta.total', 0)
                ->has('catalogs.data', 0));

        $this->put('/services/catalogs/'.$catalog->id, [
            'service_category_id' => $catalog->service_category_id,
            'name' => 'Deleted Edit',
            'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME,
            'billing_unit' => 'Project',
            'currency' => 'IDR',
            'status' => ServiceCatalog::STATUS_ACTIVE,
        ])->assertNotFound();
    }

    public function test_catalogs_list_supports_search_filters_and_pagination(): void
    {
        $superadmin = $this->createUserWithRole('superadmin');
        $this->actingAs($superadmin);

        $backupCategory = ServiceCategory::factory()->create(['name' => 'Backup Suite']);
        $infraCategory = ServiceCategory::factory()->create(['name' => 'Infra Suite']);

        $target = ServiceCatalog::factory()
            ->recurring(ServiceCatalog::BILLING_CYCLE_YEARLY)
            ->inactive()
            ->create([
                'service_category_id' => $backupCategory->id,
                'name' => 'Archive Vault Pro',
                'description' => 'Offsite S3 cold storage backup',
            ]);

        ServiceCatalog::factory()
            ->count(11)
            ->recurring(ServiceCatalog::BILLING_CYCLE_MONTHLY)
            ->create(['service_category_id' => $infraCategory->id]);

        $this->get('/services/catalogs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Services/Catalogs/Index')
                ->has('catalogs.data', 10)
                ->where('catalogs.meta.total', 12)
                ->where('catalogs.meta.last_page', 2));

        $this->get('/services/catalogs?page=2&category='.$infraCategory->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('catalogs.data', 1)
                ->where('catalogs.meta.current_page', 2)
                ->where('filters.category', (string) $infraCategory->id));

        foreach ([
            $target->code,
            'Archive Vault',
            'cold storage',
            'Backup Suite',
        ] as $term) {
            $this->get('/services/catalogs?search='.urlencode($term).'&category='.$backupCategory->id.'&billing_type=recurring&billing_cycle=yearly&status=inactive')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->has('catalogs.data', 1)
                    ->where('catalogs.data.0.id', $target->id));
        }
    }

    public function test_service_catalog_seeder_is_idempotent_and_seeds_free_and_custom_pricing(): void
    {
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);

        $this->assertSame(19, ServiceCatalog::query()->count());
        $this->assertDatabaseHas('service_catalogs', ['name' => 'VPS Hosting', 'billing_type' => ServiceCatalog::BILLING_TYPE_RECURRING]);
        $this->assertDatabaseHas('service_catalogs', ['name' => 'VPS Plan - 1 vCPU / 512 MB RAM', 'default_price' => '65000.00', 'currency' => 'IDR']);
        $this->assertDatabaseHas('service_catalogs', ['name' => 'VPS Plan - 4 vCPU / 8 GB RAM', 'default_price' => '770000.00', 'currency' => 'IDR']);
        $this->assertDatabaseHas('service_catalogs', ['name' => 'Server Maintenance', 'default_price' => '125000.00', 'currency' => 'IDR']);
        $this->assertDatabaseHas('service_catalogs', ['name' => 'Dedicated Server Custom', 'default_price' => null]);
        $this->assertDatabaseHas('service_catalogs', ['name' => 'Technical Support', 'billing_type' => ServiceCatalog::BILLING_TYPE_ONE_TIME, 'billing_cycle' => null]);
        $this->assertTrue(ServiceCatalog::query()->where('default_price', 0)->exists());
        $this->assertTrue(ServiceCatalog::query()->whereNull('default_price')->exists());
    }

    public function test_maintenance_catalog_is_seeded_with_custom_pricing_and_scope(): void
    {
        $this->seed(ServiceCatalogSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);

        $catalog = ServiceCatalog::query()->where('name', 'Application Maintenance')->sole();
        $this->assertDatabaseMissing('service_catalogs', ['name' => 'Maintenance Aplikasi']);

        $this->assertNull($catalog->default_price);
        $this->assertSame('Maintenance', $catalog->category->name);
        $this->assertSame('monthly', $catalog->billing_cycle);
        $this->assertCount(5, $catalog->maintenance_items);
        $this->assertSame('Pemeliharaan server dan infrastruktur, termasuk monitoring performa, backup data, dan memastikan layanan tetap berjalan.', $catalog->maintenance_items[0]);
    }

    public function test_catalog_maintenance_details_can_be_created_read_updated_and_cleared(): void
    {
        $this->actingAs($this->createUserWithRole('admin'));
        $category = ServiceCategory::factory()->create();
        $payload = [
            'service_category_id' => $category->id,
            'name' => 'Application Maintenance',
            'billing_type' => 'recurring',
            'billing_cycle' => 'monthly',
            'billing_unit' => 'Application',
            'default_price' => null,
            'currency' => 'IDR',
            'status' => 'active',
            'maintenance_items' => ['  Monitoring server dan backup data  ', 'Perbaikan bug'],
        ];

        $this->post('/services/catalogs', $payload)->assertRedirect('/services/catalogs');

        $catalog = ServiceCatalog::query()->where('name', 'Application Maintenance')->sole();
        $this->assertNull($catalog->default_price);
        $this->assertSame(['Monitoring server dan backup data', 'Perbaikan bug'], $catalog->maintenance_items);

        $this->get('/services/catalogs')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('catalogs.data.0.maintenance_items', ['Monitoring server dan backup data', 'Perbaikan bug']));

        $payload['maintenance_items'] = ['Dukungan teknis'];
        $this->put('/services/catalogs/'.$catalog->id, $payload)->assertRedirect('/services/catalogs');
        $this->assertSame(['Dukungan teknis'], $catalog->fresh()->maintenance_items);

        $payload['maintenance_items'] = [];
        $this->put('/services/catalogs/'.$catalog->id, $payload)->assertRedirect('/services/catalogs');
        $this->assertSame([], $catalog->fresh()->maintenance_items);
    }

    public function test_invalid_maintenance_details_are_rejected_without_changing_the_catalog(): void
    {
        $this->actingAs($this->createUserWithRole('admin'));
        $catalog = ServiceCatalog::factory()->create();
        $payload = [
            'service_category_id' => $catalog->service_category_id,
            'name' => $catalog->name,
            'billing_type' => 'one_time',
            'billing_unit' => 'Application',
            'currency' => 'IDR',
            'status' => 'active',
        ];

        foreach ([
            ['not an array', 'maintenance_items'],
            [['scope' => 'Backup'], 'maintenance_items'],
            [array_fill(0, 51, 'Backup'), 'maintenance_items'],
            [['   '], 'maintenance_items.0'],
            [[['nested' => 'Backup']], 'maintenance_items.0'],
            [[str_repeat('a', 2001)], 'maintenance_items.0'],
        ] as [$items, $error]) {
            $invalidPayload = [...$payload, 'maintenance_items' => $items];
            $this->post('/services/catalogs', $invalidPayload)->assertSessionHasErrors($error);
            $this->put('/services/catalogs/'.$catalog->id, $invalidPayload)->assertSessionHasErrors($error);
        }

        $this->assertSame(1, ServiceCatalog::query()->count());
        $this->assertNull($catalog->fresh()->maintenance_items);
    }
}

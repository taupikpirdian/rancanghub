<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Database\Seeders\ClientSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientCrudTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function createUserWithRole(string $role): User
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $client = Client::factory()->create();

        $this->get('/clients')->assertRedirect('/login');
        $this->post('/clients', [])->assertRedirect('/login');
        $this->put('/clients/'.$client->id, [])->assertRedirect('/login');
        $this->patch('/clients/'.$client->id.'/status', ['status' => Client::STATUS_INACTIVE])->assertRedirect('/login');
        $this->delete('/clients/'.$client->id)->assertRedirect('/login');
    }

    public function test_user_with_permission_can_view_clients_list_and_master_data_navigation(): void
    {
        $viewer = $this->createUserWithRole('user');
        $this->actingAs($viewer);

        $this->get('/clients')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Index')
                ->where('navigation.clients', '/clients')
                ->where('auth.canManageUserManagement', false)
                ->where('auth.canManageMasterData', true)
                ->where('auth.canViewClients', true)
                ->where('auth.canCreateClients', false)
                ->where('auth.canUpdateClients', false)
                ->where('auth.canDeleteClients', false));
    }

    public function test_user_without_permission_gets_403_on_all_client_endpoints(): void
    {
        $this->seed(RoleSeeder::class);
        $client = Client::factory()->create();

        $noPermissionUser = User::factory()->create();
        $this->actingAs($noPermissionUser);

        $this->get('/clients')->assertForbidden();
        $this->post('/clients', [
            'name' => 'PT Ditolak',
            'type' => Client::TYPE_COMPANY,
            'status' => Client::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->put('/clients/'.$client->id, [
            'name' => 'PT Diubah',
            'type' => Client::TYPE_COMPANY,
            'status' => Client::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->patch('/clients/'.$client->id.'/status', ['status' => Client::STATUS_INACTIVE])->assertForbidden();
        $this->delete('/clients/'.$client->id)->assertForbidden();

        $readOnlyUser = User::factory()->create();
        $readOnlyUser->assignRole('user');
        $this->actingAs($readOnlyUser);

        $this->get('/clients')->assertOk();
        $this->post('/clients', [
            'name' => 'PT ReadOnly',
            'type' => Client::TYPE_COMPANY,
            'status' => Client::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->put('/clients/'.$client->id, [
            'name' => 'PT ReadOnly Edit',
            'type' => Client::TYPE_COMPANY,
            'status' => Client::STATUS_ACTIVE,
        ])->assertForbidden();
        $this->patch('/clients/'.$client->id.'/status', ['status' => Client::STATUS_INACTIVE])->assertForbidden();
        $this->delete('/clients/'.$client->id)->assertForbidden();
    }

    public function test_authorized_user_can_create_client_with_auto_generated_unique_immutable_code(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $this->post('/clients', [
            'name' => '  PT Maju Bersama  ',
            'type' => Client::TYPE_COMPANY,
            'pic_name' => '  Dewi Lestari  ',
            'phone' => '  +62 812-0000-1111  ',
            'email' => '  contact@majubersama.id  ',
            'billing_email' => '  billing@majubersama.id  ',
            'address' => '  Jl. Merdeka No. 10  ',
            'tax_number' => '  01.999.888.7-123.000  ',
            'status' => Client::STATUS_ACTIVE,
            'notes' => '  Client prioritas  ',
        ])->assertRedirect('/clients');

        $first = Client::query()->where('name', 'PT Maju Bersama')->firstOrFail();
        $this->assertStringStartsWith('CLT-', $first->code);
        $this->assertSame('Dewi Lestari', $first->pic_name);
        $this->assertSame('+62 812-0000-1111', $first->phone);
        $this->assertSame('01.999.888.7-123.000', $first->tax_number);

        $this->post('/clients', [
            'name' => 'PT Maju Bersama',
            'type' => Client::TYPE_COMPANY,
            'email' => 'contact@majubersama.id',
            'status' => Client::STATUS_ACTIVE,
        ])->assertRedirect('/clients');

        $second = Client::query()->where('id', '!=', $first->id)->firstOrFail();
        $this->assertStringStartsWith('CLT-', $second->code);
        $this->assertNotSame($first->code, $second->code);

        $originalCode = $first->code;
        $this->put('/clients/'.$first->id, [
            'code' => 'CLT-TAMPERED-CODE',
            'name' => 'PT Maju Bersama Updated',
            'type' => Client::TYPE_INDIVIDUAL,
            'status' => Client::STATUS_INACTIVE,
        ])->assertRedirect('/clients');

        $first->refresh();
        $this->assertSame($originalCode, $first->code);
        $this->assertSame('PT Maju Bersama Updated', $first->name);

        $first->update(['code' => 'CLT-DIRECT-MUTATION']);
        $this->assertSame($originalCode, $first->fresh()->code);

        $this->expectException(QueryException::class);
        Client::factory()->create(['code' => $originalCode]);
    }

    public function test_client_validation_enforces_required_fields_type_status_and_email_formats(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $this->post('/clients', [
            'name' => '   ',
            'type' => 'enterprise',
            'email' => 'not-an-email',
            'billing_email' => 'also-invalid',
            'status' => 'pending',
        ])->assertSessionHasErrors(['name', 'type', 'email', 'billing_email', 'status']);
    }

    public function test_authorized_user_can_update_status_and_soft_delete_client(): void
    {
        $admin = $this->createUserWithRole('admin');
        $this->actingAs($admin);

        $client = Client::factory()->company()->create([
            'name' => 'PT Arsip Sejahtera',
            'status' => Client::STATUS_ACTIVE,
        ]);
        $code = $client->code;

        $this->patch('/clients/'.$client->id.'/status', ['status' => Client::STATUS_INACTIVE])
            ->assertRedirect();
        $this->assertSame(Client::STATUS_INACTIVE, $client->fresh()->status);

        $this->patch('/clients/'.$client->id.'/status', ['status' => Client::STATUS_ACTIVE])
            ->assertRedirect();
        $this->assertSame(Client::STATUS_ACTIVE, $client->fresh()->status);

        $this->delete('/clients/'.$client->id)->assertRedirect('/clients');
        $this->assertSoftDeleted('clients', ['id' => $client->id]);
        $this->assertSame($code, Client::withTrashed()->findOrFail($client->id)->code);

        $this->get('/clients')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('clients.meta.total', 0)
                ->has('clients.data', 0));

        $this->put('/clients/'.$client->id, [
            'name' => 'Deleted Client Edit',
            'type' => Client::TYPE_COMPANY,
            'status' => Client::STATUS_ACTIVE,
        ])->assertNotFound();
    }

    public function test_clients_list_supports_search_filters_and_pagination(): void
    {
        $superadmin = $this->createUserWithRole('superadmin');
        $this->actingAs($superadmin);

        $companyTarget = Client::factory()->company()->inactive()->create([
            'name' => 'PT Target Pencarian',
            'pic_name' => 'Bambang Pamungkas',
            'phone' => '081987654321',
            'email' => 'pic@targetclient.test',
            'billing_email' => 'finance@targetclient.test',
        ]);
        Client::factory()->individual()->count(11)->create();

        $this->get('/clients')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Index')
                ->has('clients.data', 10)
                ->where('clients.meta.total', 12)
                ->where('clients.meta.last_page', 2)
                ->where('options.types.0.value', 'individual')
                ->where('options.types.1.value', 'company'));

        $this->get('/clients?page=2&type=individual')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('clients.data', 1)
                ->where('clients.meta.current_page', 2)
                ->where('filters.type', 'individual'));

        foreach ([
            $companyTarget->code,
            'Target Pencarian',
            'Bambang Pamungkas',
            '081987654321',
            'pic@targetclient.test',
            'finance@targetclient.test',
        ] as $term) {
            $this->get('/clients?search='.urlencode($term).'&type=company&status=inactive')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->has('clients.data', 1)
                    ->where('clients.data.0.id', $companyTarget->id));
        }
    }

    public function test_client_seeder_is_idempotent_and_covers_required_scenarios(): void
    {
        $this->seed(ClientSeeder::class);
        $this->seed(ClientSeeder::class);

        $this->assertSame(5, Client::query()->count());
        $this->assertDatabaseHas('clients', ['type' => Client::TYPE_COMPANY, 'status' => Client::STATUS_ACTIVE]);
        $this->assertDatabaseHas('clients', ['type' => Client::TYPE_COMPANY, 'status' => Client::STATUS_INACTIVE]);
        $this->assertDatabaseHas('clients', ['type' => Client::TYPE_INDIVIDUAL, 'status' => Client::STATUS_ACTIVE]);
        $this->assertTrue(Client::query()->whereColumn('billing_email', '!=', 'email')->exists());
        $this->assertTrue(Client::query()->whereNull('email')->whereNull('phone')->exists());
    }
}

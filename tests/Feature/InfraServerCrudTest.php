<?php

namespace Tests\Feature;

use App\Models\InfraServer;
use App\Models\InfraSource;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InfraServerCrudTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $server = InfraServer::factory()->create();

        $this->get('/infra/servers')->assertRedirect('/login');
        $this->post('/infra/servers', [])->assertRedirect('/login');
        $this->put('/infra/servers/'.$server->id, [])->assertRedirect('/login');
        $this->patch('/infra/servers/'.$server->id.'/status', ['status' => 'inactive'])->assertRedirect('/login');
        $this->delete('/infra/servers/'.$server->id)->assertRedirect('/login');
    }

    public function test_servers_list_is_paginated_filtered_and_calculates_child_allocation_summary(): void
    {
        $this->actingAs(User::factory()->create());

        $internalSource = InfraSource::factory()->internal()->create(['name' => 'HomeLab Proxmox']);
        $host = InfraServer::factory()->physical()->create([
            'name' => 'Proxmox Host 01',
            'infra_source_id' => $internalSource->id,
            'cpu_cores' => 8,
            'ram_mb' => 16384,
            'storage_gb' => 500,
            'status' => 'active',
        ]);
        InfraServer::factory()->create([
            'name' => 'VM Overcommit Test',
            'type' => 'vm',
            'infra_source_id' => $internalSource->id,
            'parent_id' => $host->id,
            'cpu_cores' => 10,
            'ram_mb' => 8192,
            'storage_gb' => 100,
            'status' => 'active',
        ]);
        InfraServer::factory()->vps()->count(10)->create();

        $this->get('/infra/servers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Infra/Servers/Index')
                ->has('servers.data', 10)
                ->where('servers.meta.total', 12)
                ->where('navigation.infraServers', '/infra/servers'));

        $this->get('/infra/servers?search=Proxmox&type=physical&source='.$internalSource->id.'&status=active')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('servers.data', 1)
                ->where('servers.data.0.id', $host->id)
                ->where('servers.data.0.ram_gb', 16)
                ->where('servers.data.0.children_count', 1)
                ->where('servers.data.0.can_delete', false)
                ->where('servers.data.0.allocation.vcpu', 10)
                ->where('servers.data.0.allocation.ram_gb', 8)
                ->where('servers.data.0.allocation.cpu_overcommitted', true)
                ->where('servers.data.0.allocation.ram_overcommitted', false));
    }

    public function test_authenticated_user_can_create_update_toggle_status_and_delete_server(): void
    {
        $this->actingAs(User::factory()->create());
        $source = InfraSource::factory()->internal()->create();

        $this->post('/infra/servers', [
            'name' => 'HomeServer Main',
            'type' => 'physical',
            'infra_source_id' => $source->id,
            'hostname' => 'pve-01.local',
            'ip_address' => '192.168.10.10',
            'management_ip' => '192.168.10.2',
            'location' => 'Rack 1',
            'operating_system' => 'Proxmox VE 8',
            'cpu_model' => 'AMD Ryzen 7 5700X',
            'cpu_cores' => 16,
            'ram_gb' => 32,
            'storage_gb' => 1000,
            'status' => 'active',
            'notes' => 'Host utama',
        ])->assertRedirect('/infra/servers');

        $host = InfraServer::query()->where('name', 'HomeServer Main')->firstOrFail();
        $this->assertStringStartsWith('SRV-', $host->code);
        $this->assertSame(32768, $host->ram_mb);

        $this->post('/infra/servers', [
            'name' => 'VM App 01',
            'type' => 'vm',
            'infra_source_id' => $source->id,
            'parent_id' => $host->id,
            'cpu_cores' => 4,
            'ram_gb' => 8,
            'storage_gb' => 80,
            'status' => 'active',
        ])->assertRedirect('/infra/servers');

        $vm = InfraServer::query()->where('name', 'VM App 01')->firstOrFail();
        $this->assertSame($host->id, $vm->parent_id);

        $this->put('/infra/servers/'.$vm->id, [
            'name' => 'VM App 01 Updated',
            'type' => 'vm',
            'infra_source_id' => $source->id,
            'parent_id' => $host->id,
            'cpu_cores' => 6,
            'ram_gb' => 12,
            'storage_gb' => 120,
            'status' => 'planned',
        ])->assertRedirect('/infra/servers');

        $vm->refresh();
        $this->assertSame('VM App 01 Updated', $vm->name);
        $this->assertSame(12288, $vm->ram_mb);
        $this->assertSame('planned', $vm->status);

        $this->patch('/infra/servers/'.$vm->id.'/status', ['status' => 'inactive'])
            ->assertRedirect();
        $this->assertSame('inactive', $vm->fresh()->status);

        $this->delete('/infra/servers/'.$host->id)
            ->assertSessionHasErrors('server');
        $this->assertDatabaseHas('infra_servers', ['id' => $host->id]);

        $this->delete('/infra/servers/'.$vm->id)->assertRedirect('/infra/servers');
        $this->delete('/infra/servers/'.$host->id)->assertRedirect('/infra/servers');
        $this->assertDatabaseMissing('infra_servers', ['id' => $host->id]);
    }

    public function test_circular_parent_relationship_and_invalid_inputs_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        $parent = InfraServer::factory()->create(['type' => 'vm']);
        $child = InfraServer::factory()->create(['type' => 'docker', 'parent_id' => $parent->id]);

        $this->put('/infra/servers/'.$parent->id, [
            'name' => $parent->name,
            'type' => 'vm',
            'parent_id' => $child->id,
            'status' => 'active',
        ])->assertSessionHasErrors('parent_id');

        $this->post('/infra/servers', [
            'name' => '',
            'type' => 'invalid_type',
            'ip_address' => 'bad-ip',
            'management_ip' => 'bad-ip',
            'cpu_cores' => -1,
            'ram_gb' => -4,
            'storage_gb' => -10,
            'status' => 'unknown',
        ])->assertSessionHasErrors(['name', 'type', 'ip_address', 'management_ip', 'cpu_cores', 'ram_gb', 'storage_gb', 'status']);

        $this->expectException(ValidationException::class);
        $parent->parent_id = $child->id;
        $parent->save();
    }
}

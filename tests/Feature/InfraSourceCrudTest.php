<?php

namespace Tests\Feature;

use App\Models\InfraServer;
use App\Models\InfraSource;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InfraSourceCrudTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $source = InfraSource::factory()->create();

        $this->get('/infra/sources')->assertRedirect('/login');
        $this->post('/infra/sources', [])->assertRedirect('/login');
        $this->put('/infra/sources/'.$source->id, [])->assertRedirect('/login');
        $this->patch('/infra/sources/'.$source->id.'/status', ['status' => 'inactive'])->assertRedirect('/login');
        $this->delete('/infra/sources/'.$source->id)->assertRedirect('/login');
    }

    public function test_sources_list_is_paginated_and_filtered_on_server(): void
    {
        $this->actingAs(User::factory()->create());

        $target = InfraSource::factory()->internal()->inactive()->create([
            'name' => 'HomeLab Proxmox',
            'website' => 'https://pve.internal.test',
            'notes' => 'Server utama ruangan rack',
        ]);
        InfraSource::factory()->external()->count(11)->create();

        $this->get('/infra/sources')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Infra/Sources/Index')
                ->has('sources.data', 10)
                ->where('sources.meta.total', 12)
                ->where('navigation.infraSources', '/infra/sources')
                ->where('options.types.0.value', 'internal')
                ->where('options.types.1.value', 'external')
                ->has('options.types', 2));

        $this->get('/infra/sources?search=Proxmox&type=internal&status=inactive')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('sources.data', 1)
                ->where('sources.data.0.id', $target->id)
                ->where('sources.data.0.type', 'internal')
                ->where('sources.data.0.status', 'inactive'));
    }

    public function test_authenticated_user_can_create_update_toggle_status_and_delete_source(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/infra/sources', [
            'name' => 'Rack Internal',
            'type' => 'internal',
            'website' => 'https://rack.local',
            'status' => 'active',
            'notes' => 'Rack lantai 2',
        ])->assertRedirect('/infra/sources');

        $source = InfraSource::query()->where('name', 'Rack Internal')->firstOrFail();
        $this->assertSame('internal', $source->type);
        $this->assertSame('active', $source->status);

        $this->put('/infra/sources/'.$source->id, [
            'name' => 'Rack Internal',
            'type' => 'external',
            'website' => 'https://cloud.example.com',
            'status' => 'inactive',
            'notes' => 'Dipindah ke cloud',
        ])->assertRedirect('/infra/sources');

        $source->refresh();
        $this->assertSame('external', $source->type);
        $this->assertSame('inactive', $source->status);
        $this->assertSame('https://cloud.example.com', $source->website);

        $this->patch('/infra/sources/'.$source->id.'/status', ['status' => 'active'])
            ->assertRedirect();
        $this->assertSame('active', $source->fresh()->status);

        $this->delete('/infra/sources/'.$source->id)
            ->assertRedirect('/infra/sources');
        $this->assertDatabaseMissing('infra_sources', ['id' => $source->id]);
    }

    public function test_source_validation_rejects_invalid_type_duplicate_name_and_bad_url(): void
    {
        $this->actingAs(User::factory()->create());
        InfraSource::factory()->create(['name' => 'Cloudflare']);

        $this->post('/infra/sources', [
            'name' => '',
            'type' => 'homeserver',
            'website' => 'not-a-url',
            'status' => 'unknown',
        ])->assertSessionHasErrors(['name', 'type', 'website', 'status']);

        $this->post('/infra/sources', [
            'name' => 'Cloudflare',
            'type' => 'external',
            'status' => 'active',
        ])->assertSessionHasErrors(['name']);
    }

    public function test_source_cannot_be_deleted_when_used_by_servers(): void
    {
        $this->actingAs(User::factory()->create());
        $source = InfraSource::factory()->internal()->create();
        InfraServer::factory()->create(['infra_source_id' => $source->id]);

        $this->delete('/infra/sources/'.$source->id)
            ->assertRedirect('/infra/sources')
            ->assertSessionHasErrors('source');

        $this->assertDatabaseHas('infra_sources', ['id' => $source->id]);
    }
}

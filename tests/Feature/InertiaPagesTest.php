<?php

namespace Tests\Feature;

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaPagesTest extends TestCase
{
    public function test_home_loads_the_inertia_root_document_with_dashboard_component(): void
    {
        $this->actingAs(User::factory()->make());

        $this->get('/')
            ->assertOk()
            ->assertViewIs('app')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('appName', config('app.name'))
                ->where('navigation.home', '/')
                ->where('navigation.about', '/about')
            );
    }

    public function test_about_can_be_opened_directly(): void
    {
        $this->actingAs(User::factory()->make());

        $this->get('/about')
            ->assertOk()
            ->assertViewIs('app')
            ->assertInertia(fn (Assert $page) => $page->component('About'));
    }

    public function test_inertia_navigation_returns_page_data_instead_of_a_full_document(): void
    {
        $this->actingAs(User::factory()->make());
        $version = $this->get('/')->viewData('page')['version'];

        $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $version,
            'X-Requested-With' => 'XMLHttpRequest',
        ])
            ->get('/about')
            ->assertOk()
            ->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'About')
            ->assertJsonPath('url', '/about')
            ->assertJsonPath('props.navigation.home', '/');
    }

    public function test_farol_template_assets_are_installed(): void
    {
        $this->assertFileExists(public_path('assets/css/style.css'));
        $this->assertFileExists(public_path('assets/css/remixicon.css'));
        $this->assertFileExists(public_path('assets/js/bootstrap.bundle.min.js'));
        $this->assertFileExists(public_path('assets/js/feather.min.js'));
        $this->assertFileExists(resource_path('css/dashboard.css'));
        $this->assertFileExists(resource_path('css/data-tables.css'));
    }
}

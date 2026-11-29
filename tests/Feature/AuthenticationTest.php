<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_are_redirected_to_login_from_protected_pages(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/about')->assertRedirect('/login');
    }

    public function test_login_page_is_rendered_with_inertia(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('loginUrl', '/login'));
    }

    public function test_https_proxy_preserves_the_login_and_home_redirects(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.1'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('http://rancanghub.test/')
            ->assertRedirect('https://rancanghub.test/login')
            ->assertSessionHas('url.intended', 'https://rancanghub.test');

        $this->actingAs(User::factory()->create())
            ->withServerVariables(['REMOTE_ADDR' => '172.18.0.1'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('http://rancanghub.test/login')
            ->assertRedirect('https://rancanghub.test');
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/login')
            ->assertRedirect('/');
    }

    public function test_active_user_can_login_with_remember_and_logout(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->withSession(['url.intended' => url('/')])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
                'remember' => true,
            ])
            ->assertRedirect('/')
            ->assertSessionHasNoErrors()
            ->assertCookie(Auth::guard('web')->getRecallerName());

        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertOk();

        $this->actingAs($user)
            ->withSession(['private_data' => 'secret'])
            ->post('/logout')
            ->assertRedirect('/login')
            ->assertSessionMissing('private_data');

        $this->assertGuest();
        $this->get('/')->assertRedirect('/login');
    }

    public function test_wrong_password_is_rejected_without_flashing_password(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau password salah, atau akun tidak aktif.'])
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();
    }

    public function test_inactive_and_deleted_users_cannot_login(): void
    {
        $inactive = User::factory()->inactive()->create();
        $this->post('/login', ['email' => $inactive->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email']);
        $this->assertGuest();

        $deleted = User::factory()->create();
        $deleted->delete();
        $this->post('/login', ['email' => $deleted->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_login_validates_fields_and_throttles_after_five_failed_attempts(): void
    {
        $this->post('/login', [])->assertSessionHasErrors([
            'email' => 'Email wajib diisi.',
            'password' => 'Password wajib diisi.',
        ]);

        $this->post('/login', ['email' => 'invalid', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Format email tidak valid.']);

        $this->freezeTime();
        $credentials = ['email' => 'unknown@example.com', 'password' => 'wrong-password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', $credentials)->assertSessionHasErrors('email');
        }

        $this->post('/login', $credentials)->assertSessionHasErrors([
            'email' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam 60 detik.',
        ]);

        $this->assertGuest();
    }

    public function test_active_session_is_ended_when_user_is_deactivated(): void
    {
        Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $active = User::factory()->create(['is_active' => true]);
        $active->assignRole('superadmin');

        $this->actingAs($active);
        $active->update(['is_active' => false]);

        $this->get('/users')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['account' => EnsureUserIsActive::MESSAGE]);

        $this->assertGuest();
    }

    public function test_database_seeder_creates_default_roles_permissions_and_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('roles', ['name' => 'superadmin', 'guard_name' => 'web']);
        $this->assertDatabaseHas('roles', ['name' => 'admin', 'guard_name' => 'web']);
        $this->assertDatabaseHas('roles', ['name' => 'user', 'guard_name' => 'web']);
        $this->assertDatabaseHas('permissions', ['name' => 'view users', 'guard_name' => 'web']);

        $superadmin = User::query()->where('email', 'superadmin@rancanghub.test')->firstOrFail();
        $this->assertTrue($superadmin->hasRole('superadmin'));
        $this->assertTrue($superadmin->can('view users'));
        $this->assertTrue($superadmin->can('view roles'));
        $this->assertTrue($superadmin->can('view permissions'));

        $dummySuperadmin = User::query()->where('email', 'superadmin@example.com')->firstOrFail();
        $this->assertTrue($dummySuperadmin->hasRole('superadmin'));
        $this->assertTrue($dummySuperadmin->is_active);
    }
}

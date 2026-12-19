<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available_without_a_registration_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Gunakan akun yang telah disediakan.')
            ->assertSee('@view-transition', false)
            ->assertSee('page-enter', false)
            ->assertSee('@media (max-width: 860px)', false)
            ->assertSee('@media (max-width: 480px)', false)
            ->assertSee('.login-form > * { width: min(100%, 480px); }', false)
            ->assertSee('.submit-button { display: inline-flex; width: min(100%, 480px);', false)
            ->assertSee('name="remember" type="checkbox" value="1" checked', false)
            ->assertSee('images/perhutani-favicon.png')
            ->assertSee('images/pakawan-perhutani-logo.png')
            ->assertSee('images/login-fire.jpg')
            ->assertSee('background-size: cover', false)
            ->assertDontSee('regional-map')
            ->assertDontSee('register');
    }

    public function test_existing_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'email' => 'provided@example.com',
            'password' => 'provided-password',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'provided@example.com',
            'password' => 'provided-password',
            'remember' => '1',
        ])->assertRedirect(url('/'));

        $rememberCookieName = Auth::guard('web')->getRecallerName();
        $this->assertNotNull(collect($response->headers->getCookies())->first(
            fn ($cookie) => $cookie->getName() === $rememberCookieName
        ));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_only_super_admin_can_access_settings_and_see_its_navigation_link(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('monitoring.settings'))
            ->assertForbidden();

        $this->put(route('monitoring.settings.update'), [])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => User::ROLE_ADMIN,
        ]);

        $this->assertStringNotContainsString(
            'Pengaturan',
            view('components.settings-nav-link')->render()
        );

        $superAdmin = User::factory()->create();
        $superAdmin->role = User::ROLE_SUPER_ADMIN;
        $superAdmin->save();

        $this->assertDatabaseHas('users', [
            'id' => $superAdmin->id,
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('monitoring.settings'))
            ->assertOk()
            ->assertSee('Pengaturan Sistem');

        $this->assertStringContainsString(
            'Pengaturan',
            view('components.settings-nav-link')->render()
        );
    }

    public function test_invalid_credentials_do_not_authenticate(): void
    {
        User::factory()->create([
            'email' => 'provided@example.com',
            'password' => 'provided-password',
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'provided@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        User::factory()->create([
            'email' => 'provided@example.com',
            'password' => 'provided-password',
        ]);

        foreach (range(1, 5) as $attempt) {
            $this->from(route('login'))
                ->post(route('login.store'), [
                    'email' => 'provided@example.com',
                    'password' => 'wrong-password',
                ]);
        }

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'provided@example.com',
                'password' => 'provided-password',
            ])
            ->assertStatus(429);

        $this->assertGuest();
    }

    public function test_login_responses_include_security_headers(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Security-Policy', "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; script-src 'none'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com")
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_secure_responses_include_hsts(): void
    {
        $secureLoginUrl = str_replace('http://', 'https://', route('login'));

        $this->get($secureLoginUrl)
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_forwarded_https_proxy_generates_https_login_redirect(): void
    {
        $this->get('/', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'pakawan.divrejanten.my.id',
        ])->assertRedirect();

        $location = $this->get('/', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'pakawan.divrejanten.my.id',
        ])->headers->get('Location');

        $this->assertStringStartsWith('https://', (string) $location);
    }

    public function test_http_requests_are_redirected_to_https(): void
    {
        config([
            'app.env' => 'production',
            'app.url' => 'https://localhost',
        ]);

        $this->get('http://localhost/login')
            ->assertRedirect('https://localhost/login');
    }

    public function test_guests_cannot_access_application_pages_or_apis(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->getJson('/api/hotspots')->assertUnauthorized();
        $this->getJson('/api/hotspots/snapshot')->assertUnauthorized();
    }
}
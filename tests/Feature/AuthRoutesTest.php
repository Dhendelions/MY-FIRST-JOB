<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_serves_unified_sliding_auth_page_in_login_mode_with_cleaned_branding(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        // Unified sliding container + default Login mode
        $response->assertSee('data-auth-mode="login"', false);
        $response->assertSee('auth-sliding-overlay', false);
        $response->assertSee('Selamat Datang Kembali');
        $response->assertSee('Daftar Akun Baru');
        $response->assertSee('Masuk ke Akun');

        // Preserved branding items
        $response->assertSee('Dadhen Mandiri');
        $response->assertSee('Aplikasi Spreadsheet Kolaboratif Modern');
        $response->assertSee('Kelola spreadsheet dokumen, anggaran, dan proyek tim Anda dalam satu ruang kerja fleksibel.');
        $response->assertSee('Hak Cipta Dilindungi.');

        // Three removed branding blocks must not appear
        $response->assertDontSee('Spreadsheet Andal, Formula Cepat &amp; Kolaborasi Real-Time', false);
        $response->assertDontSee('Ringan &amp; Cepat', false);
        $response->assertDontSee('Sheet Dokumen Tim');
        $response->assertDontSee('SUM, AVG, MIN, MAX');
        $response->assertDontSee('<span>Aplikasi Spreadsheet Kolaboratif</span>', false);
    }

    public function test_authenticated_user_visiting_root_redirects_to_dashboard(): void
    {
        $user = User::create([
            'name' => 'Logged In User',
            'email' => 'authed@example.test',
            'password' => 'correct-password',
        ]);

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_register_route_redirects_to_unified_page_in_register_mode(): void
    {
        $redirect = $this->get(route('register'));
        $redirect->assertRedirect(route('home', ['mode' => 'register']));

        $page = $this->get(route('home', ['mode' => 'register']));
        $page->assertOk();
        $page->assertSee('data-auth-mode="register"', false);
        $page->assertSee('is-register', false);
        $page->assertSee('Daftar Akun Baru');
        $page->assertSee('Masuk ke Akun');
    }

    public function test_login_route_resolves_the_existing_controller_and_renders_the_login_form(): void
    {
        $this->assertTrue(class_exists(AuthController::class));
        $this->assertTrue(method_exists(AuthController::class, 'showRoot'));
        $this->assertTrue(method_exists(AuthController::class, 'showLogin'));
        $this->assertTrue(method_exists(AuthController::class, 'login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-auth-mode="login"', false)
            ->assertSee('Selamat Datang Kembali');
    }

    public function test_valid_credentials_authenticate_and_redirect_to_the_dashboard(): void
    {
        $user = User::create([
            'name' => 'Login User',
            'email' => 'login-user@example.test',
            'password' => 'correct-password',
        ]);

        RateLimiter::clear('login-user@example.test|127.0.0.1');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_are_rejected_without_authenticating(): void
    {
        $user = User::create([
            'name' => 'Login User',
            'email' => 'login-user@example.test',
            'password' => 'correct-password',
        ]);

        RateLimiter::clear('login-user@example.test|127.0.0.1');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_register_validation_error_preserves_register_mode_on_unified_page(): void
    {
        $resp = $this->from(route('home'))->post(route('register'), [
            '_auth_mode' => 'register',
            'name' => 'Tester',
            'email' => 'invalid-email',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $resp->assertRedirect(route('home'));
        $follow = $this->followRedirects($resp);
        $follow->assertOk();
        $follow->assertSee('data-auth-mode="register"', false);
    }

    public function test_authenticated_user_can_log_out_and_return_to_the_login_page(): void
    {
        $user = User::create([
            'name' => 'Login User',
            'email' => 'login-user@example.test',
            'password' => 'correct-password',
        ]);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}

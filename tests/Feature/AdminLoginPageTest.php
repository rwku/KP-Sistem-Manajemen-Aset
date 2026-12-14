<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_login_page_renders_clean_editorial_split_layout(): void
    {
        $response = $this->get('/admin/login');

        $response->assertSuccessful();
        $response->assertSee('Sistem Manajemen Aset');
        $response->assertSee('Universitas Darma Persada');
        $response->assertSee('Username atau Email');
        $response->assertSee('sma-auth');
        $response->assertSee('sma-spec-list');
        $response->assertSee('Portal UPT-IJK');
        $response->assertSee(config('app.portal_url'));
        $response->assertSee('images/logo-unsada.png');
        $response->assertSee('rel="icon"', false);
        $response->assertSee('images/kampus-unsada.jpg');
        $this->assertFileExists(public_path('images/logo-unsada.png'));
        $this->assertFileExists(public_path('images/kampus-unsada.jpg'));
    }

    public function test_root_url_redirects_guest_to_admin_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_root_url_redirects_authenticated_user_to_admin_dashboard(): void
    {
        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();

        $response = $this->actingAs($admin)->get('/');

        $response->assertRedirect('/admin');
    }

    public function test_user_can_authenticate_with_email_via_custom_login_page(): void
    {
        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $admin->email,
                'password' => 'password',
                'remember' => true,
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_user_can_authenticate_with_username_via_custom_login_page(): void
    {
        $kepala = User::where('username', 'kepala_ijk')->firstOrFail();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'kepala_ijk',
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($kepala);
    }

    public function test_inactive_user_is_blocked_from_logging_in(): void
    {
        $staff = User::where('username', 'teknisi_ijk')->firstOrFail();
        $staff->update(['status' => User::STATUS_NONAKTIF]);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'teknisi_ijk',
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_invalid_password_fails_authentication(): void
    {
        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $admin->email,
                'password' => 'wrong-password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }
}

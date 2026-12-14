<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\RequestPasswordReset;
use App\Filament\Pages\Auth\ResetPassword;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_login_page_shows_forgot_password_link(): void
    {
        $response = $this->get(route('filament.admin.auth.login'));

        $response->assertSuccessful();
        $response->assertSee('Lupa kata sandi?');
        $response->assertSee(route('filament.admin.auth.password-reset.request'));
    }

    public function test_request_password_reset_page_renders_editorial_split_layout(): void
    {
        $response = $this->get(route('filament.admin.auth.password-reset.request'));

        $response->assertSuccessful();
        $response->assertSee('Lupa Kata Sandi');
        $response->assertSee('Email Terdaftar');
        $response->assertSee('sma-auth');
        $response->assertSee('Universitas Darma Persada');
    }

    public function test_active_user_can_request_password_reset_link_via_email(): void
    {
        Mail::fake();

        $user = User::where('email', 'kepala.ijk@kp.ac.id')->firstOrFail();

        Livewire::test(RequestPasswordReset::class)
            ->fillForm([
                'email' => $user->email,
            ])
            ->call('request')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user->email,
        ]);

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user): bool {
            return $mail->hasTo($user->email)
                && $mail->user->is($user)
                && str_contains($mail->resetUrl, '/admin/password-reset/reset')
                && str_contains($mail->resetUrl, 'signature=');
        });
    }

    public function test_inactive_user_does_not_receive_password_reset_email(): void
    {
        Mail::fake();

        $user = User::where('email', 'teknisi@kp.ac.id')->firstOrFail();
        $user->update(['status' => User::STATUS_NONAKTIF]);

        Livewire::test(RequestPasswordReset::class)
            ->fillForm([
                'email' => $user->email,
            ])
            ->call('request')
            ->assertHasNoFormErrors();

        Mail::assertNothingSent();
    }

    public function test_unknown_email_does_not_send_mail_or_expose_validation_error(): void
    {
        Mail::fake();

        Livewire::test(RequestPasswordReset::class)
            ->fillForm([
                'email' => 'tidak.ada@unsada.ac.id',
            ])
            ->call('request')
            ->assertHasNoFormErrors();

        Mail::assertNothingSent();
    }

    public function test_user_can_reset_password_using_valid_signed_link_and_login_with_new_password(): void
    {
        $user = User::where('email', 'kepala.ijk@kp.ac.id')->firstOrFail();
        $token = Password::broker()->createToken($user);
        $signedResetUrl = Filament::getResetPasswordUrl($token, $user);

        $pageResponse = $this->get($signedResetUrl);
        $pageResponse->assertSuccessful();
        $pageResponse->assertSee('Atur Ulang Kata Sandi');
        $pageResponse->assertSee($user->email);

        Livewire::test(ResetPassword::class, [
            'email' => $user->email,
            'token' => $token,
        ])
            ->fillForm([
                'password' => 'SandiBaru2026!',
                'passwordConfirmation' => 'SandiBaru2026!',
            ])
            ->call('resetPassword')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.auth.login'));

        $user->refresh();
        $this->assertTrue(Hash::check('SandiBaru2026!', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $user->email,
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'SandiBaru2026!',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }

    public function test_reset_password_fails_with_invalid_token_and_keeps_existing_password(): void
    {
        $user = User::where('email', 'kepala.ijk@kp.ac.id')->firstOrFail();

        Livewire::test(ResetPassword::class, [
            'email' => $user->email,
            'token' => 'token-tidak-valid-sama-sekali',
        ])
            ->fillForm([
                'password' => 'SandiBaru2026!',
                'passwordConfirmation' => 'SandiBaru2026!',
            ])
            ->call('resetPassword')
            ->assertNoRedirect();

        $user->refresh();
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_reset_password_validates_minimum_length_and_confirmation(): void
    {
        $user = User::where('email', 'kepala.ijk@kp.ac.id')->firstOrFail();
        $token = Password::broker()->createToken($user);

        Livewire::test(ResetPassword::class, [
            'email' => $user->email,
            'token' => $token,
        ])
            ->fillForm([
                'password' => 'pendek',
                'passwordConfirmation' => 'berbeda',
            ])
            ->call('resetPassword')
            ->assertHasFormErrors(['password']);

        $user->refresh();
        $this->assertTrue(Hash::check('password', $user->password));
    }
}

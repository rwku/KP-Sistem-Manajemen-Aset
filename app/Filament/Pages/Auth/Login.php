<?php

namespace App\Filament\Pages\Auth;

use App\Models\EmailOtp;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class Login extends BaseLogin
{
    protected string $view = 'filament.pages.auth.login';

    public function hasLogo(): bool
    {
        return false;
    }

    public function getMaxWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function getTitle(): string|Htmlable
    {
        return 'Masuk — Sistem Manajemen Aset';
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return null;
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Username atau Email')
            ->placeholder('admin atau nama@kp.ac.id')
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->validationMessages([
                'required' => 'Username atau email wajib diisi.',
            ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Kata Sandi')
            ->placeholder('Masukkan kata sandi')
            ->hint(filament()->hasPasswordReset() ? new HtmlString(Blade::render('<x-filament::link :href="filament()->getRequestPasswordResetUrl()" tabindex="-1">Lupa kata sandi?</x-filament::link>')) : null)
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->autocomplete('current-password')
            ->required()
            ->validationMessages([
                'required' => 'Kata sandi wajib diisi.',
            ]);
    }

    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();

        if ($response === null) {
            return null;
        }

        $user = Filament::auth()->user();

        if ($user instanceof User) {
            $assignments = $user->availableRoleAssignments();

            if ($assignments->count() === 1) {
                $user->setActiveRoleAssignment($assignments->first());
            } elseif ($assignments->count() > 1) {
                session()->forget(User::ACTIVE_ROLE_SESSION_KEY);
                session([User::ROLE_SELECTION_PENDING_SESSION_KEY => true]);

                $this->redirect(route('filament.admin.auth.select-role'), navigate: false);

                return null;
            } else {
                $user->clearActiveRoleAssignment();
            }
        }

        return $response;
    }

    protected function getAuthenticateFormAction(): Action
    {
        return Action::make('authenticate')
            ->label('Masuk')
            ->submit('authenticate');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $identifier = trim((string) ($data['email'] ?? ''));
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        return [
            $field => $identifier,
            'password' => $data['password'],
        ];
    }

    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        if ($user instanceof User && ! $user->isAktif()) {
            $hasPendingRegistrationOtp = $user->email_verified_at === null
                && $user->emailOtps()
                    ->where('purpose', EmailOtp::PURPOSE_REGISTER)
                    ->exists();

            if ($hasPendingRegistrationOtp) {
                session(['otp_verification_email' => $user->email]);

                throw ValidationException::withMessages([
                    'data.email' => 'Email Anda belum diverifikasi dengan kode OTP. Silakan selesaikan verifikasi OTP terlebih dahulu.',
                ]);
            }

            throw ValidationException::withMessages([
                'data.email' => 'Akun Anda sedang dinonaktifkan. Hubungi administrator.',
            ]);
        }

        return parent::isUserAllowedToAccessPanel($user);
    }
}

<?php

namespace App\Filament\Pages\Auth;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Models\Contracts\FilamentUser;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Support\Enums\Width;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use SensitiveParameter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RequestPasswordReset extends BaseRequestPasswordReset
{
    protected string $view = 'filament.pages.auth.request-password-reset';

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
        return 'Lupa Kata Sandi — Sistem Manajemen Aset';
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
            ->label('Email Terdaftar')
            ->placeholder('nama@unsada.ac.id')
            ->email()
            ->required()
            ->maxLength(255)
            ->autocomplete('email')
            ->autofocus()
            ->validationMessages([
                'required' => 'Alamat email terdaftar wajib diisi.',
                'email' => 'Format alamat email tidak valid.',
            ]);
    }

    protected function getRequestFormAction(): Action
    {
        return Action::make('request')
            ->label('Kirim Tautan Reset Kata Sandi')
            ->submit('request');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'email' => strtolower(trim((string) ($data['email'] ?? ''))),
        ];
    }

    public function request(): void
    {
        try {
            $this->rateLimit(3);
        } catch (TooManyRequestsException $exception) {
            Notification::make()
                ->title('Terlalu banyak permintaan')
                ->body("Silakan tunggu {$exception->secondsUntilAvailable} detik sebelum mencoba kembali.")
                ->danger()
                ->send();

            return;
        }

        $data = $this->form->getState();
        $brokerName = Filament::getAuthPasswordBroker() ?? (string) config('auth.defaults.passwords', 'users');
        $expiresInMinutes = (int) config("auth.passwords.{$brokerName}.expire", 60);

        try {
            $status = Password::broker(Filament::getAuthPasswordBroker())->sendResetLink(
                $this->getCredentialsFromFormData($data),
                function (CanResetPassword $user, #[SensitiveParameter] string $token) use ($expiresInMinutes): void {
                    if (
                        ($user instanceof FilamentUser) &&
                        (! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel()))
                    ) {
                        return;
                    }

                    if (! $user instanceof User) {
                        return;
                    }

                    $resetUrl = Filament::getResetPasswordUrl($token, $user);

                    Mail::to($user->email)->send(new ResetPasswordMail(
                        user: $user,
                        resetUrl: $resetUrl,
                        expiresInMinutes: $expiresInMinutes,
                    ));

                    event(new PasswordResetLinkSent($user));
                },
            );
        } catch (TransportExceptionInterface $exception) {
            Log::error('Gagal mengirim email reset kata sandi.', [
                'email' => strtolower(trim((string) ($data['email'] ?? ''))),
                'error' => $exception->getMessage(),
            ]);

            Notification::make()
                ->title('Gagal mengirim email reset')
                ->body('Terjadi gangguan saat mengirim email. Periksa konfigurasi SMTP server atau hubungi administrator UPT-IJK.')
                ->danger()
                ->send();

            return;
        }

        if ($status === Password::RESET_THROTTLED) {
            Notification::make()
                ->title('Mohon tunggu sebentar')
                ->body('Tautan reset kata sandi baru saja dikirim. Periksa kotak masuk atau folder spam Anda sebelum meminta ulang.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title('Permintaan reset kata sandi diproses')
            ->body('Jika alamat email terdaftar dan akun aktif, tautan atur ulang kata sandi telah dikirim ke email Anda.')
            ->success()
            ->send();

        $this->form->fill();
    }
}

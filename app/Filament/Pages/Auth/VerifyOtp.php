<?php

namespace App\Filament\Pages\Auth;

use App\Models\EmailOtp;
use App\Models\User;
use App\Services\EmailOtpService;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * @property-read Schema $form
 */
class VerifyOtp extends SimplePage
{
    use WithRateLimiting;

    protected string $view = 'filament.pages.auth.verify-otp';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public function mount(): void
    {
        if (Filament::auth()->check()) {
            $this->redirect(Filament::getUrl(), navigate: false);

            return;
        }

        $prefilledEmail = (string) session('otp_verification_email', request()->query('email', ''));

        $this->form->fill([
            'email' => strtolower(trim($prefilledEmail)),
            'otp_code' => '',
        ]);
    }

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
        return 'Verifikasi Kode OTP — Sistem Manajemen Aset';
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return null;
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')
                    ->label('Email Terdaftar')
                    ->placeholder('nama@unsada.ac.id')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->validationMessages([
                        'required' => 'Alamat email terdaftar wajib diisi.',
                        'email' => 'Format alamat email tidak valid.',
                    ]),
                TextInput::make('otp_code')
                    ->label('Kode Verifikasi OTP (6 Digit)')
                    ->placeholder('000000')
                    ->required()
                    ->length(EmailOtpService::OTP_LENGTH)
                    ->regex('/^\d{6}$/')
                    ->validationMessages([
                        'required' => 'Kode OTP 6 digit wajib diisi.',
                        'length' => 'Kode OTP harus terdiri dari 6 digit angka.',
                        'regex' => 'Kode OTP hanya boleh berisi 6 digit angka.',
                    ])
                    ->extraInputAttributes([
                        'inputmode' => 'numeric',
                        'autocomplete' => 'one-time-code',
                        'maxlength' => '6',
                        'style' => 'letter-spacing: 0.35em; font-weight: 600; font-size: 1.125rem; text-align: center;',
                    ])
                    ->autofocus(),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getFormContentComponent(),
            ]);
    }

    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('verify')
            ->footer([
                Actions::make([
                    Action::make('verify')
                        ->label('Verifikasi & Masuk')
                        ->submit('verify'),
                ])
                    ->fullWidth(true)
                    ->key('form-actions'),
            ]);
    }

    public function verify(): void
    {
        try {
            $this->rateLimit(10);
        } catch (TooManyRequestsException $exception) {
            Notification::make()
                ->title('Terlalu banyak percobaan')
                ->body("Silakan coba lagi dalam {$exception->secondsUntilAvailable} detik.")
                ->danger()
                ->send();

            return;
        }

        $data = $this->form->getState();
        $otpService = app(EmailOtpService::class);
        $result = $otpService->verifyRegistrationOtp(
            email: (string) $data['email'],
            plainCode: (string) $data['otp_code'],
        );

        if (! $result['ok'] || ! isset($result['user'])) {
            throw ValidationException::withMessages([
                'data.otp_code' => $result['message'],
            ]);
        }

        session()->forget('otp_verification_email');

        Filament::auth()->login($result['user']);
        session()->regenerate();

        Notification::make()
            ->title('Verifikasi OTP berhasil')
            ->body('Akun Anda aktif dengan peran Viewer. Hubungi Super Admin jika memerlukan peningkatan peran atau satker.')
            ->success()
            ->send();

        $this->redirect(Filament::getUrl(), navigate: false);
    }

    public function resendOtp(): void
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            Notification::make()
                ->title('Terlalu banyak permintaan')
                ->body("Silakan tunggu {$exception->secondsUntilAvailable} detik sebelum mengirim ulang.")
                ->danger()
                ->send();

            return;
        }

        $email = strtolower(trim((string) ($this->data['email'] ?? '')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'data.email' => 'Masukkan alamat email yang valid untuk mengirim ulang kode OTP.',
            ]);
        }

        $otpService = app(EmailOtpService::class);
        $cooldown = $otpService->secondsUntilResendAllowed($email, EmailOtp::PURPOSE_REGISTER);

        if ($cooldown > 0) {
            Notification::make()
                ->title('Mohon tunggu sebentar')
                ->body("Anda dapat mengirim ulang kode OTP dalam {$cooldown} detik.")
                ->warning()
                ->send();

            return;
        }

        $user = User::query()
            ->where('email', $email)
            ->whereNull('email_verified_at')
            ->first();

        if ($user) {
            try {
                $otpService->generateAndSend($user, EmailOtp::PURPOSE_REGISTER);
                session(['otp_verification_email' => $user->email]);
            } catch (TransportExceptionInterface $exception) {
                Log::error('Gagal mengirim ulang email OTP melalui SMTP.', [
                    'email' => $user->email,
                    'error' => $exception->getMessage(),
                ]);

                Notification::make()
                    ->title('Gagal mengirim email OTP via SMTP')
                    ->body('Koneksi SMTP gagal. Periksa konfigurasi MAIL_* pada file .env dan koneksi internet Anda.')
                    ->danger()
                    ->send();

                return;
            }
        }

        Notification::make()
            ->title('Kode OTP dikirim ulang')
            ->body("Jika {$email} terdaftar dan belum terverifikasi, kode OTP 6 digit baru telah dikirim.")
            ->info()
            ->send();
    }
}

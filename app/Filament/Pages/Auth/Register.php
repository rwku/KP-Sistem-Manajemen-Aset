<?php

namespace App\Filament\Pages\Auth;

use App\Models\EmailOtp;
use App\Models\Role;
use App\Models\Satker;
use App\Models\User;
use App\Models\UserRoleSatker;
use App\Services\EmailOtpService;
use Closure;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Auth\Events\Registered;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class Register extends BaseRegister
{
    protected string $view = 'filament.pages.auth.register';

    protected bool $isValidatingInline = false;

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
        return 'Daftar Akun — Sistem Manajemen Aset';
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                $this->getUsernameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getSatkerFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    protected function getNameFormComponent(): Component
    {
        return TextInput::make('name')
            ->label('Nama Lengkap')
            ->placeholder('Contoh: Ridwan Wahyu Kurniawan')
            ->required()
            ->minLength(3)
            ->maxLength(120)
            ->autofocus()
            ->live(onBlur: true)
            ->afterStateUpdated(function (): void {
                $this->validateFieldInline('data.name');
            })
            ->validationMessages([
                'required' => 'Nama lengkap wajib diisi.',
                'min' => 'Nama lengkap minimal terdiri dari 3 karakter.',
                'min.string' => 'Nama lengkap minimal terdiri dari 3 karakter.',
                'max' => 'Nama lengkap maksimal 120 karakter.',
                'max.string' => 'Nama lengkap maksimal 120 karakter.',
            ]);
    }

    protected function getUsernameFormComponent(): Component
    {
        return TextInput::make('username')
            ->label('Username')
            ->placeholder('Contoh: ridwan_ijk')
            ->helperText('Minimal 3 karakter. Hanya huruf, angka, tanda hubung (-), atau garis bawah (_).')
            ->required()
            ->minLength(3)
            ->maxLength(50)
            ->alphaDash()
            ->live(onBlur: true)
            ->afterStateUpdated(function (): void {
                $this->validateFieldInline('data.username');
            })
            ->rule(static function (): Closure {
                return static function (string $attribute, mixed $value, Closure $fail): void {
                    $normalized = strtolower(trim((string) $value));
                    if ($normalized === '') {
                        return;
                    }

                    if (User::query()->whereRaw('LOWER(username) = ?', [$normalized])->exists()) {
                        $fail('Peringatan: Username ini sudah digunakan. Silakan pilih username lain.');
                    }
                };
            })
            ->dehydrateStateUsing(fn (?string $state): string => strtolower(trim((string) $state)))
            ->validationMessages([
                'required' => 'Username wajib diisi.',
                'min' => 'Username minimal terdiri dari 3 karakter.',
                'min.string' => 'Username minimal terdiri dari 3 karakter.',
                'max' => 'Username maksimal 50 karakter.',
                'max.string' => 'Username maksimal 50 karakter.',
                'alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            ]);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Email')
            ->placeholder('nama@unsada.ac.id')
            ->email()
            ->required()
            ->maxLength(255)
            ->live(onBlur: true)
            ->afterStateUpdated(function (): void {
                $this->validateFieldInline('data.email');
            })
            ->rule(static function (): Closure {
                return static function (string $attribute, mixed $value, Closure $fail): void {
                    $normalized = strtolower(trim((string) $value));
                    if ($normalized === '') {
                        return;
                    }

                    $existingUser = User::query()
                        ->whereRaw('LOWER(email) = ?', [$normalized])
                        ->first();

                    if (! $existingUser) {
                        return;
                    }

                    if ($existingUser->email_verified_at === null && ! $existingUser->isAktif()) {
                        $fail('Peringatan: Email ini sudah terdaftar tetapi belum diverifikasi OTP. Silakan buka halaman Verifikasi OTP untuk mengirim ulang kode.');

                        return;
                    }

                    $fail('Peringatan: Email ini sudah terdaftar di sistem. Silakan masuk atau gunakan alamat email lain.');
                };
            })
            ->dehydrateStateUsing(fn (?string $state): string => strtolower(trim((string) $state)))
            ->validationMessages([
                'required' => 'Alamat email wajib diisi.',
                'email' => 'Format alamat email tidak valid (contoh: nama@unsada.ac.id).',
                'max' => 'Alamat email maksimal 255 karakter.',
                'max.string' => 'Alamat email maksimal 255 karakter.',
            ]);
    }

    protected function getSatkerFormComponent(): Component
    {
        return Select::make('satker_id')
            ->label('Satuan Kerja (Satker)')
            ->placeholder('Pilih satuan kerja Anda')
            ->options(fn (): array => Satker::query()
                ->where('is_active', true)
                ->orderBy('nama_satker')
                ->get()
                ->mapWithKeys(fn (Satker $satker): array => [
                    $satker->id => "{$satker->kode_satker} — {$satker->nama_satker}",
                ])
                ->all())
            ->searchable()
            ->preload()
            ->required()
            ->live()
            ->afterStateUpdated(function (): void {
                $this->validateFieldInline('data.satker_id');
            })
            ->validationMessages([
                'required' => 'Silakan pilih Satuan Kerja (Satker) Anda terlebih dahulu.',
            ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Kata Sandi')
            ->placeholder('Minimal 8 karakter')
            ->helperText('Gunakan minimal 8 karakter agar akun lebih aman.')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->minLength(8)
            ->live(onBlur: true)
            ->afterStateUpdated(function (): void {
                $this->validateFieldInline('data.password');

                if (filled($this->data['passwordConfirmation'] ?? null)) {
                    $this->validateFieldInline('data.passwordConfirmation');
                }
            })
            ->dehydrateStateUsing(fn (#[SensitiveParameter] $state): string => Hash::make((string) $state))
            ->validationAttribute('kata sandi')
            ->validationMessages([
                'required' => 'Kata sandi wajib diisi.',
                'min' => 'Kata sandi minimal terdiri dari 8 karakter.',
                'min.string' => 'Kata sandi minimal terdiri dari 8 karakter.',
            ]);
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label('Konfirmasi Kata Sandi')
            ->placeholder('Ulangi kata sandi')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->same('password')
            ->live(onBlur: true)
            ->afterStateUpdated(function (): void {
                $this->validateFieldInline('data.passwordConfirmation');
            })
            ->dehydrated(false)
            ->validationMessages([
                'required' => 'Konfirmasi kata sandi wajib diisi.',
                'same' => 'Peringatan: Konfirmasi kata sandi tidak cocok dengan kata sandi.',
            ]);
    }

    public function getRegisterFormAction(): Action
    {
        return Action::make('register')
            ->label('Daftar & Kirim Kode OTP')
            ->submit('register');
    }

    public function register(): ?RegistrationResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        if ($this->isRegisterRateLimited((string) ($this->data['email'] ?? ''))) {
            return null;
        }

        /** @var User $user */
        $user = $this->wrapInDatabaseTransaction(function (): Model {
            $this->callHook('beforeValidate');

            $data = $this->form->getState();

            $this->callHook('afterValidate');

            $satkerId = isset($data['satker_id']) ? (int) $data['satker_id'] : null;
            unset($data['satker_id']);

            $data = $this->mutateFormDataBeforeRegister($data);

            $this->callHook('beforeRegister');

            /** @var User $user */
            $user = $this->handleRegistration($data);

            $this->attachPendingViewerAssignment($user, $satkerId);

            $this->callHook('afterRegister');

            return $user;
        });

        event(new Registered($user));

        session(['otp_verification_email' => $user->email]);

        try {
            app(EmailOtpService::class)->generateAndSend($user, EmailOtp::PURPOSE_REGISTER);
        } catch (TransportExceptionInterface $exception) {
            Log::error('Gagal mengirim email OTP registrasi melalui SMTP.', [
                'email' => $user->email,
                'error' => $exception->getMessage(),
            ]);

            Notification::make()
                ->title('Akun terdaftar, tetapi pengiriman email OTP gagal')
                ->body('Periksa konfigurasi SMTP pada file .env lalu klik "Kirim ulang kode OTP" di halaman verifikasi.')
                ->danger()
                ->send();

            $this->redirect(route('filament.admin.auth.verify-otp'), navigate: false);

            return null;
        }

        Notification::make()
            ->title('Kode OTP telah dikirim')
            ->body("Periksa email {$user->email} untuk memasukkan 6 digit kode verifikasi.")
            ->success()
            ->send();

        $this->redirect(route('filament.admin.auth.verify-otp'), navigate: false);

        return null;
    }

    protected function validateFieldInline(string $field): void
    {
        $this->resetErrorBag($field);
        $this->isValidatingInline = true;

        try {
            $this->validateOnly(
                $field,
                $this->form->getValidationRules(),
                $this->form->getValidationMessages(),
                $this->form->getValidationAttributes(),
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }
        } finally {
            $this->isValidatingInline = false;
        }
    }

    protected function onValidationError(ValidationException $exception): void
    {
        if ($this->isValidatingInline) {
            return;
        }

        $messages = collect($exception->errors())
            ->flatten()
            ->unique()
            ->values();

        Notification::make()
            ->title('Formulir pendaftaran belum lengkap atau masih ada kesalahan')
            ->body($messages->implode(' '))
            ->danger()
            ->send();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeRegister(#[SensitiveParameter] array $data): array
    {
        $data['status'] = User::STATUS_NONAKTIF;
        $data['email_verified_at'] = null;

        return $data;
    }

    protected function attachPendingViewerAssignment(User $user, ?int $satkerId): void
    {
        if (! $satkerId) {
            return;
        }

        $viewerRole = Role::query()
            ->where('name', 'Viewer')
            ->where('guard_name', 'web')
            ->first();

        if (! $viewerRole) {
            return;
        }

        UserRoleSatker::updateOrCreate(
            [
                'user_id' => $user->id,
                'role_id' => $viewerRole->id,
                'satker_id' => $satkerId,
            ],
            [
                'is_active' => false,
            ]
        );
    }
}

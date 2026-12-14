<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\Register;
use App\Filament\Pages\Auth\VerifyOtp;
use App\Mail\OtpVerificationMail;
use App\Models\EmailOtp;
use App\Models\Satker;
use App\Models\User;
use App\Services\EmailOtpService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AdminRegistrationAndOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_register_and_verify_otp_pages_render_cleanly(): void
    {
        $this->get('/admin/login')
            ->assertSuccessful()
            ->assertSee('Daftar sekarang')
            ->assertSee('Verifikasi OTP');

        $this->get('/admin/register')
            ->assertSuccessful()
            ->assertSee('Daftar Akun')
            ->assertSee('Satuan Kerja');

        $this->get('/admin/verify-otp')
            ->assertSuccessful()
            ->assertSee('Verifikasi Kode OTP');
    }

    public function test_user_registration_creates_inactive_user_and_sends_six_digit_otp(): void
    {
        Mail::fake();

        $satker = Satker::where('kode_satker', 'FT')->firstOrFail();

        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Mahasiswa Baru',
                'username' => 'mhs_baru',
                'email' => 'mhs.baru@unsada.ac.id',
                'satker_id' => $satker->id,
                'password' => 'Password123!',
                'passwordConfirmation' => 'Password123!',
            ])
            ->call('register')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.auth.verify-otp'));

        $this->assertGuest();

        $user = User::where('email', 'mhs.baru@unsada.ac.id')->firstOrFail();
        $this->assertSame('mhs_baru', $user->username);
        $this->assertSame(User::STATUS_NONAKTIF, $user->status);
        $this->assertNull($user->email_verified_at);

        $otp = EmailOtp::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(EmailOtp::PURPOSE_REGISTER, $otp->purpose);
        $this->assertFalse($otp->is_used);
        $this->assertSame(0, $otp->attempts);

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use ($user, $otp): bool {
            return $mail->hasTo($user->email)
                && strlen($mail->otpCode) === 6
                && ctype_digit($mail->otpCode)
                && Hash::check($mail->otpCode, $otp->otp_code);
        });
    }

    public function test_unverified_user_cannot_login_before_verifying_otp(): void
    {
        Mail::fake();

        $satker = Satker::where('kode_satker', 'UPT-IJK')->firstOrFail();

        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Belum Verifikasi',
                'username' => 'belum_verif',
                'email' => 'belum.verif@unsada.ac.id',
                'satker_id' => $satker->id,
                'password' => 'Password123!',
                'passwordConfirmation' => 'Password123!',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'belum_verif',
                'password' => 'Password123!',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_valid_otp_activates_user_assigns_viewer_role_and_logs_in(): void
    {
        Mail::fake();

        $satker = Satker::where('kode_satker', 'BPK')->firstOrFail();
        $capturedCode = null;

        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Staff Baru BPK',
                'username' => 'staff_bpk_baru',
                'email' => 'staff.bpk@unsada.ac.id',
                'satker_id' => $satker->id,
                'password' => 'Password123!',
                'passwordConfirmation' => 'Password123!',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->otpCode;

            return true;
        });

        $this->assertNotNull($capturedCode);

        Livewire::test(VerifyOtp::class)
            ->fillForm([
                'email' => 'staff.bpk@unsada.ac.id',
                'otp_code' => $capturedCode,
            ])
            ->call('verify')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin');

        $user = User::where('email', 'staff.bpk@unsada.ac.id')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(User::STATUS_AKTIF, $user->status);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('Viewer'));
        $this->assertSame([$satker->id], $user->accessibleSatkerIds('aset.view'));
        $this->assertTrue($user->hasUnitPermission('aset.view', $satker->id));
        $this->assertFalse($user->hasUnitPermission('aset.create', $satker->id));

        $otp = EmailOtp::where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertTrue($otp->is_used);
    }

    public function test_wrong_and_expired_otp_codes_are_rejected(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'uji.otp@unsada.ac.id',
            'status' => User::STATUS_NONAKTIF,
        ]);

        $otp = EmailOtp::factory()->withCode('654321')->create([
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        Livewire::test(VerifyOtp::class)
            ->fillForm([
                'email' => $user->email,
                'otp_code' => '111111',
            ])
            ->call('verify')
            ->assertHasFormErrors(['otp_code']);

        $this->assertGuest();
        $this->assertSame(1, $otp->fresh()->attempts);

        $otp->update(['expires_at' => now()->subMinute()]);

        Livewire::test(VerifyOtp::class)
            ->fillForm([
                'email' => $user->email,
                'otp_code' => '654321',
            ])
            ->call('verify')
            ->assertHasFormErrors(['otp_code']);

        $this->assertGuest();
        $this->assertTrue($otp->fresh()->is_used);
    }

    public function test_resend_otp_enforces_cooldown_and_invalidates_previous_code(): void
    {
        Mail::fake();

        $user = User::factory()->unverified()->create([
            'email' => 'resend.otp@unsada.ac.id',
            'status' => User::STATUS_NONAKTIF,
        ]);

        $service = app(EmailOtpService::class);
        $firstOtp = $service->generateAndSend($user);

        // Within cooldown window -> should not send another mail
        Livewire::test(VerifyOtp::class)
            ->fillForm(['email' => $user->email])
            ->call('resendOtp')
            ->assertNotified();

        Mail::assertSentTimes(OtpVerificationMail::class, 1);

        // Travel past cooldown -> resend succeeds and marks previous OTP used
        $this->travel(EmailOtpService::RESEND_COOLDOWN_SECONDS + 2)->seconds();

        Livewire::test(VerifyOtp::class)
            ->fillForm(['email' => $user->email])
            ->call('resendOtp')
            ->assertNotified();

        Mail::assertSentTimes(OtpVerificationMail::class, 2);
        $this->assertTrue($firstOtp->fresh()->is_used);
        $this->assertSame(2, EmailOtp::where('user_id', $user->id)->count());
    }

    public function test_otp_mailable_renders_user_name_and_code(): void
    {
        $user = User::factory()->make(['name' => 'Ridwan Wahyu']);
        $mailable = new OtpVerificationMail($user, '987654', 10);

        $mailable->assertSeeInHtml('Ridwan Wahyu');
        $mailable->assertSeeInHtml('987654');
        $mailable->assertSeeInText('987654');
    }

    public function test_register_form_shows_clear_indonesian_warnings_for_duplicate_email_username_and_password_mismatch(): void
    {
        User::factory()->unverified()->create([
            'email' => 'pending@unsada.ac.id',
            'username' => 'pending_user',
            'status' => User::STATUS_NONAKTIF,
        ]);

        // 1. Duplicate active email + duplicate username + short/mismatched password + empty satker
        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Pengguna Uji',
                'username' => 'admin',
                'email' => 'admin@kp.ac.id',
                'satker_id' => null,
                'password' => '1234',
                'passwordConfirmation' => '5678',
            ])
            ->call('register')
            ->assertHasFormErrors([
                'username',
                'email',
                'satker_id',
                'password',
                'passwordConfirmation',
            ])
            ->assertSee('Peringatan: Username ini sudah digunakan.')
            ->assertSee('Peringatan: Email ini sudah terdaftar di sistem.')
            ->assertSee('Peringatan: Konfirmasi kata sandi tidak cocok dengan kata sandi.');

        // 2. Duplicate unverified email displays OTP-specific warning
        Livewire::test(Register::class)
            ->set('data.email', 'pending@unsada.ac.id')
            ->assertHasFormErrors(['email'])
            ->assertSee('belum diverifikasi OTP');
    }

    public function test_register_inline_validation_never_exposes_raw_validation_keys_and_shows_clear_indonesian_messages(): void
    {
        $component = Livewire::test(Register::class)
            ->set('data.name', 'ab')
            ->set('data.username', 'ab')
            ->set('data.email', 'hjgyg')
            ->set('data.password', 'jijj')
            ->set('data.passwordConfirmation', 'abc');

        $component
            ->assertHasFormErrors([
                'name',
                'username',
                'email',
                'password',
                'passwordConfirmation',
            ])
            ->assertSee('Nama lengkap minimal terdiri dari 3 karakter.')
            ->assertSee('Username minimal terdiri dari 3 karakter.')
            ->assertSee('Format alamat email tidak valid (contoh: nama@unsada.ac.id).')
            ->assertSee('Kata sandi minimal terdiri dari 8 karakter.')
            ->assertSee('Peringatan: Konfirmasi kata sandi tidak cocok dengan kata sandi.')
            ->assertDontSee('validation.email')
            ->assertDontSee('validation.min.string')
            ->assertDontSee('validation.same')
            ->assertDontSee('validation.required');

        $component
            ->call('register')
            ->assertHasFormErrors(['satker_id'])
            ->assertSee('Silakan pilih Satuan Kerja (Satker) Anda terlebih dahulu.')
            ->assertDontSee('validation.');
    }
}

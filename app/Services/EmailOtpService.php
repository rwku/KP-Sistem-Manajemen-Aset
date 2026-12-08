<?php

namespace App\Services;

use App\Mail\OtpVerificationMail;
use App\Models\EmailOtp;
use App\Models\Role;
use App\Models\Satker;
use App\Models\User;
use App\Models\UserRoleSatker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailOtpService
{
    public const OTP_LENGTH = 6;

    public const EXPIRES_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public function generateAndSend(User $user, string $purpose = EmailOtp::PURPOSE_REGISTER): EmailOtp
    {
        $normalizedEmail = $this->normalizeEmail($user->email);
        $plainCode = str_pad((string) random_int(0, 999999), self::OTP_LENGTH, '0', STR_PAD_LEFT);

        $otp = DB::transaction(function () use ($user, $normalizedEmail, $plainCode, $purpose): EmailOtp {
            EmailOtp::query()
                ->where('email', $normalizedEmail)
                ->where('purpose', $purpose)
                ->where('is_used', false)
                ->update(['is_used' => true]);

            return EmailOtp::create([
                'user_id' => $user->id,
                'email' => $normalizedEmail,
                'otp_code' => Hash::make($plainCode),
                'purpose' => $purpose,
                'attempts' => 0,
                'is_used' => false,
                'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
            ]);
        });

        try {
            Mail::to($user->email)->send(new OtpVerificationMail(
                user: $user,
                otpCode: $plainCode,
                expiresInMinutes: self::EXPIRES_MINUTES,
            ));
        } catch (Throwable $exception) {
            $otp->delete();

            throw $exception;
        }

        return $otp;
    }

    /**
     * @return array{ok: bool, status: string, message: string, user?: User}
     */
    public function verifyRegistrationOtp(string $email, string $plainCode): array
    {
        $normalizedEmail = $this->normalizeEmail($email);
        $cleanCode = preg_replace('/\D+/', '', trim($plainCode)) ?? '';

        if (strlen($cleanCode) !== self::OTP_LENGTH) {
            return [
                'ok' => false,
                'status' => 'invalid_format',
                'message' => 'Kode OTP harus terdiri dari 6 digit angka.',
            ];
        }

        $otp = EmailOtp::query()
            ->with('user')
            ->where('email', $normalizedEmail)
            ->where('purpose', EmailOtp::PURPOSE_REGISTER)
            ->where('is_used', false)
            ->latest('id')
            ->first();

        if (! $otp || ! $otp->user) {
            return [
                'ok' => false,
                'status' => 'not_found',
                'message' => 'Kode OTP tidak ditemukan atau sudah digunakan. Silakan kirim ulang kode baru.',
            ];
        }

        if ($otp->isExpired()) {
            $otp->update(['is_used' => true]);

            return [
                'ok' => false,
                'status' => 'expired',
                'message' => 'Kode OTP sudah kedaluwarsa. Silakan klik "Kirim Ulang Kode OTP".',
            ];
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            $otp->update(['is_used' => true]);

            return [
                'ok' => false,
                'status' => 'max_attempts',
                'message' => 'Batas percobaan kode OTP telah tercapai. Silakan kirim ulang kode baru.',
            ];
        }

        if (! Hash::check($cleanCode, $otp->otp_code)) {
            $newAttempts = $otp->attempts + 1;
            $otp->update([
                'attempts' => $newAttempts,
                'is_used' => $newAttempts >= self::MAX_ATTEMPTS,
            ]);

            $remaining = max(0, self::MAX_ATTEMPTS - $newAttempts);
            $message = $remaining > 0
                ? "Kode OTP tidak sesuai. Sisa percobaan: {$remaining} kali."
                : 'Kode OTP salah dan batas percobaan tercapai. Silakan kirim ulang kode baru.';

            return [
                'ok' => false,
                'status' => 'invalid_code',
                'message' => $message,
            ];
        }

        /** @var User $user */
        $user = DB::transaction(function () use ($otp): User {
            $otp->update(['is_used' => true]);

            $user = $otp->user;
            $user->forceFill([
                'email_verified_at' => $user->email_verified_at ?? now(),
                'status' => User::STATUS_AKTIF,
            ])->save();

            $this->activateOrAssignDefaultViewerRole($user);

            return $user->fresh();
        });

        return [
            'ok' => true,
            'status' => 'verified',
            'message' => 'Email berhasil diverifikasi. Akun Anda kini aktif dengan peran Viewer.',
            'user' => $user,
        ];
    }

    public function secondsUntilResendAllowed(string $email, string $purpose = EmailOtp::PURPOSE_REGISTER): int
    {
        $normalizedEmail = $this->normalizeEmail($email);
        $latest = EmailOtp::query()
            ->where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if (! $latest || ! $latest->created_at) {
            return 0;
        }

        $elapsed = (int) $latest->created_at->diffInSeconds(now(), false);

        return max(0, self::RESEND_COOLDOWN_SECONDS - $elapsed);
    }

    protected function activateOrAssignDefaultViewerRole(User $user): void
    {
        $existingAssignments = $user->userRoleSatkers()->get();
        if ($existingAssignments->isNotEmpty()) {
            $user->userRoleSatkers()->update(['is_active' => true]);
            $user->syncSpatieRolesFromAssignments();

            return;
        }

        $viewerRole = Role::query()
            ->where('name', 'Viewer')
            ->where('guard_name', 'web')
            ->first();

        $defaultSatker = Satker::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN kode_satker = 'UPT-IJK' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        if ($viewerRole && $defaultSatker) {
            UserRoleSatker::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'role_id' => $viewerRole->id,
                    'satker_id' => $defaultSatker->id,
                ],
                [
                    'is_active' => true,
                ]
            );
        } elseif ($viewerRole) {
            $user->syncRoles([$viewerRole->name]);
        }
    }

    public function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }
}

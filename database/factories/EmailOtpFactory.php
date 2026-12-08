<?php

namespace Database\Factories;

use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<EmailOtp>
 */
class EmailOtpFactory extends Factory
{
    protected $model = EmailOtp::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'email' => fake()->safeEmail(),
            'otp_code' => Hash::make('123456'),
            'purpose' => EmailOtp::PURPOSE_REGISTER,
            'attempts' => 0,
            'is_used' => false,
            'expires_at' => now()->addMinutes(10),
        ];
    }

    public function withCode(string $plainCode): static
    {
        return $this->state(fn (array $attributes): array => [
            'otp_code' => Hash::make($plainCode),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subMinutes(5),
        ]);
    }

    public function used(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_used' => true,
        ]);
    }
}

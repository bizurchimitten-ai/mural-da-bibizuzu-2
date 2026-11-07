<?php

namespace Database\Factories;

use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'donor_name' => fake()->name(),
            'message' => fake()->optional(0.8)->sentence(12),
            'amount_cents' => fake()->randomElement([500, 1000, 2000, 5000, 10000, 25000]),
            'is_anonymous' => false,
            'hide_amount' => false,
            'payer_email' => fake()->safeEmail(),
            'consented_at' => now(),
            'expires_at' => now()->addMinutes(config('donations.pix_expiration_minutes')),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [])->afterMaking(function (Donation $donation) {
            $donation->status = DonationStatus::Approved;
            $donation->approved_at = now()->subMinutes(fake()->numberBetween(1, 60 * 24 * 7));
            $donation->mp_payment_id = (string) fake()->unique()->numberBetween(10_000_000_000, 99_999_999_999);
        });
    }

    public function expired(): static
    {
        return $this->afterMaking(function (Donation $donation) {
            $donation->status = DonationStatus::Expired;
            $donation->expires_at = now()->subMinute();
        });
    }

    public function overdue(): static
    {
        return $this->afterMaking(function (Donation $donation) {
            $donation->expires_at = now()->subMinute();
        });
    }

    public function anonymous(): static
    {
        return $this->state(['is_anonymous' => true]);
    }

    public function hiddenAmount(): static
    {
        return $this->state(['hide_amount' => true]);
    }

    public function hiddenByModeration(): static
    {
        return $this->afterMaking(function (Donation $donation) {
            $donation->hidden_at = now();
            $donation->hidden_reason = Donation::HIDDEN_MANUAL;
        });
    }
}

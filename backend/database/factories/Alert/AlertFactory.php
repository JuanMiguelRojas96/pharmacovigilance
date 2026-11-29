<?php

namespace Database\Factories\Alert;

use App\Enums\Alert\AlertChannelCode;
use App\Enums\Alert\AlertStatusCode;
use App\Models\Alert\Alert;
use App\Models\Alert\AlertChannel;
use App\Models\Alert\AlertStatus;
use App\Models\Medication\Medication;
use App\Models\Order\Order;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
class AlertFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            // Always the order's own customer, to satisfy the composite FK.
            'customer_id' => fn (array $attributes) => Order::findOrFail($attributes['order_id'])->customer_id,
            'medication_id' => Medication::factory(),
            'user_id' => User::factory(),
            'alert_channel_id' => fn () => AlertChannel::idFor(AlertChannelCode::Email),
            'alert_status_id' => fn () => AlertStatus::idFor(AlertStatusCode::Sent),
            'message' => 'Important recall notice. Please contact the pharmacy immediately.',
            'sent_at' => now(),
        ];
    }

    public function queued(): static
    {
        return $this->withStatus(AlertStatusCode::Queued, ['sent_at' => null]);
    }

    public function failed(): static
    {
        return $this->withStatus(AlertStatusCode::Failed, [
            'sent_at' => null,
            'error_message' => 'Mailbox unavailable',
        ]);
    }

    public function viaSms(): static
    {
        return $this->state(fn () => ['alert_channel_id' => AlertChannel::idFor(AlertChannelCode::Sms)]);
    }

    private function withStatus(AlertStatusCode $code, array $extra = []): static
    {
        return $this->state(fn () => ['alert_status_id' => AlertStatus::idFor($code), ...$extra]);
    }
}

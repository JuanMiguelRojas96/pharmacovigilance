<?php

namespace Database\Seeders\Alert;

use App\Enums\Alert\AlertChannelCode;
use App\Enums\Alert\AlertStatusCode;
use App\Enums\User\RoleCode;
use App\Models\Alert\Alert;
use App\Models\Alert\AlertChannel;
use App\Models\Alert\AlertStatus;
use App\Models\Medication\Medication;
use App\Models\Order\Order;
use App\Models\User\User;
use Database\Seeders\Medication\MedicationSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

/**
 * A recall already in progress: the pharmacist alerted some of the customers
 * who bought the recalled lot in the last 30 days (6 emails sent, 1 email
 * failed, 1 SMS sent), so the "already notified" state is visible.
 */
class AlertSeeder extends Seeder
{
    /** @var list<array{AlertChannelCode, AlertStatusCode}> */
    private const OUTCOMES = [
        [AlertChannelCode::Email, AlertStatusCode::Sent],
        [AlertChannelCode::Email, AlertStatusCode::Sent],
        [AlertChannelCode::Email, AlertStatusCode::Sent],
        [AlertChannelCode::Email, AlertStatusCode::Sent],
        [AlertChannelCode::Email, AlertStatusCode::Sent],
        [AlertChannelCode::Email, AlertStatusCode::Sent],
        [AlertChannelCode::Email, AlertStatusCode::Failed],
        [AlertChannelCode::Sms, AlertStatusCode::Sent],
    ];

    public function run(): void
    {
        $pharmacist = User::query()->whereRelation('role', 'code', RoleCode::Pharmacist)->firstOrFail();
        $recalled = Medication::query()->where('lot_number', MedicationSeeder::RECALLED_LOT)->firstOrFail();

        $orders = Order::query()
            ->whereHas('medications', fn (Builder $query) => $query->whereKey($recalled->id))
            ->where('purchase_date', '>=', now()->subDays(30))
            ->orderBy('id')
            ->limit(count(self::OUTCOMES))
            ->get();

        foreach ($orders->values() as $i => $order) {
            [$channel, $status] = self::OUTCOMES[$i];
            $triggeredAt = now()->subDays(fake()->numberBetween(1, 3));

            // forceCreate: created_at is not mass assignable (the API must never
            // accept it), but the seed needs past dates.
            Alert::query()->forceCreate([
                'customer_id' => $order->customer_id,
                'order_id' => $order->id,
                'medication_id' => $recalled->id,
                'user_id' => $pharmacist->id,
                'alert_channel_id' => AlertChannel::idFor($channel),
                'alert_status_id' => AlertStatus::idFor($status),
                'message' => "Important recall notice: {$recalled->name} {$recalled->strength}, lot #{$recalled->lot_number}. Stop using it and contact the pharmacy immediately.",
                'error_message' => $status === AlertStatusCode::Failed ? 'Mailbox unavailable (550)' : null,
                'sent_at' => $status === AlertStatusCode::Sent ? $triggeredAt->copy()->addMinute() : null,
                'created_at' => $triggeredAt,
                'updated_at' => $triggeredAt,
            ]);
        }
    }
}

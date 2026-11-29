<?php

namespace App\Models\Alert;

use App\Models\Customer\Customer;
use App\Models\Medication\Medication;
use App\Models\Order\Order;
use App\Models\User\User;
use Database\Factories\Alert\AlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id', 'order_id', 'medication_id', 'user_id',
    'alert_channel_id', 'alert_status_id', 'message', 'error_message', 'sent_at',
])]
class Alert extends Model
{
    /** @use HasFactory<AlertFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(AlertChannel::class, 'alert_channel_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(AlertStatus::class, 'alert_status_id');
    }
}

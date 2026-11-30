<?php

namespace App\Models\Alert;

use App\Enums\Alert\AlertChannelCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property AlertChannelCode $code
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Alert> $alerts
 */
#[Fillable(['code', 'name', 'description'])]
class AlertChannel extends Model
{
    protected function casts(): array
    {
        return ['code' => AlertChannelCode::class];
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public static function idFor(AlertChannelCode $code): int
    {
        return static::query()->where('code', $code)->valueOrFail('id');
    }
}

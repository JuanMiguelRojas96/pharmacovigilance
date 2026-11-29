<?php

namespace App\Models\Alert;

use App\Enums\Alert\AlertStatusCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description'])]
class AlertStatus extends Model
{
    protected function casts(): array
    {
        return ['code' => AlertStatusCode::class];
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public static function idFor(AlertStatusCode $code): int
    {
        return static::query()->where('code', $code)->valueOrFail('id');
    }
}

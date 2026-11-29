<?php

namespace App\Models\User;

use App\Enums\User\RoleCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description'])]
class Role extends Model
{
    protected function casts(): array
    {
        return ['code' => RoleCode::class];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public static function idFor(RoleCode $code): int
    {
        return static::query()->where('code', $code)->valueOrFail('id');
    }
}

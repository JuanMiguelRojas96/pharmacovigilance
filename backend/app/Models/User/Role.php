<?php

namespace App\Models\User;

use App\Enums\User\RoleCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property RoleCode $code
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, User> $users
 */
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

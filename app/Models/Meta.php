<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $key
 * @property string $value
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Meta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Meta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Meta query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Meta whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Meta whereValue($value)
 * @mixin \Eloquent
 */
#[Fillable(["key", "value"])]
class Meta extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    public $primaryKey = "key";

    public $keyType = "string";

    public static function get(string $key, mixed $default = null): mixed
    {
        // Setup metadata may not exist until the first setup transaction creates it.
        return static::find($key)->value ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(["key" => $key], ["value" => $value]);
    }
}

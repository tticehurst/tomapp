<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string $key
 * @property string $value
 * @property int|null $updated_by
 * @property string|null $valid_entries
 * @property int $sort_order
 * @property-read User|null $updatedBy
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereUpdatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereValidEntries($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereValue($value)
 * @property int|null $setting_category_id
 * @property int|null $category_id
 * @property-read \App\Models\SettingCategory|null $category
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereCategoryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereSettingCategoryId($value)
 * @mixin \Eloquent
 */
#[Fillable(["key", "value", "updated_by"])]
class Setting extends Model
{
    public $incrementing = false;

    public $timestamps = true;

    public $primaryKey = "key";

    public $keyType = "string";

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::find($key)->value ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(["key" => $key], ["value" => $value]);
    }

    /**
     * @return BelongsTo<User, Setting>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, "updated_by");
    }

    /**
     * @return BelongsTo<SettingCategory, Setting>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(SettingCategory::class, "setting_category_id");
    }
}

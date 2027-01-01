<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string $name
 * @property string $icon
 * @property int $sort_order
 * @property array<int, string>|null $permissions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Setting> $settings
 * @property-read int|null $settings_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory whereIcon($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory wherePermissions($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory whereUpdatedAt($value)
 * @property string $slug
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SettingCategory whereSlug($value)
 * @mixin \Eloquent
 */

class SettingCategory extends Model
{
    protected function casts(): array
    {
        return [
            "permissions" => "array",
            "sort_order" => "integer"
        ];
    }
    /**
     * @return HasMany<Setting, SettingCategory>
     */
    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class, "setting_category_id")->orderBy("key");
    }
}

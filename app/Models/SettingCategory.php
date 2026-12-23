<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(["name", "slug", "icon", "sort_order"])]
class SettingCategory extends Model
{
    /**
     * @return HasMany<Setting, SettingCategory>
     */
    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class, "category_id")->orderBy("sort_order");
    }

    /**
     * @return Collection<int, string>
     */
    public function keys(): Collection
    {
        return $this->settings()->pluck("key");
    }
}

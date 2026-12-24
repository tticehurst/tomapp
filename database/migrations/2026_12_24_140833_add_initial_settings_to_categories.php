<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    private $settingsMap = [
        "rooms_ou" => 3,
        "local_auth_enabled" => 2,
        "default_theme" => 1,
        "login_group" => 3
    ];

    public function up(): void
    {
        foreach ($this->settingsMap as $key => $categoryId) {
            DB::table("settings")
                ->where("key", $key)
                ->update(["setting_category_id" => $categoryId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->settingsMap as $key => $categoryId) {
            DB::table("settings")
                ->where("key", $key)
                ->update(["setting_category_id" => null]);
        }
    }
};

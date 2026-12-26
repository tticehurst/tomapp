<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const array CATEGORIES = [
        ["general", "General", "heroicon-o-cog-6-tooth"],
        ["security", "Security", "heroicon-o-shield-check"],
        ["ldap", "LDAP / Active Directory", "heroicon-o-server-stack"],
        ["user_management", "User Management", "heroicon-o-users"]
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::CATEGORIES as $index => [$slug, $name, $icon]) {
            DB::table("setting_categories")->insert([
                "slug" => $slug,
                "name" => $name,
                "icon" => $icon,
                "sort_order" => $index + 1,
                "permissions" => json_encode(["settings:{$slug}"], JSON_THROW_ON_ERROR),
                "created_at" => $now,
                "updated_at" => $now
            ]);
        }
    }

    public function down(): void
    {
        DB::table("setting_categories")->whereIn("slug", array_column(self::CATEGORIES, 0))->delete();
    }
};

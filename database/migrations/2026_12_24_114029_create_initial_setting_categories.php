<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * @var list<string>
     */
    public function up(): void
    {
        $now = now();

        DB::table("setting_categories")->insert([
            [
                "name" => "General",
                "icon" => "heroicon-o-cog-6-tooth",
                "sort_order" => 1,
                "permissions" => json_encode(["settings:general"], JSON_THROW_ON_ERROR),
                "created_at" => $now,
                "updated_at" => $now
            ],
            [
                "name" => "Security",
                "icon" => "heroicon-o-shield-check",
                "sort_order" => 2,
                "permissions" => json_encode(["settings:security"], JSON_THROW_ON_ERROR),
                "created_at" => $now,
                "updated_at" => $now
            ],
            [
                "name" => "LDAP / Active Directory",
                "icon" => "heroicon-o-server-stack",
                "sort_order" => 3,
                "permissions" => json_encode(["settings:ldap"], JSON_THROW_ON_ERROR),
                "created_at" => $now,
                "updated_at" => $now
            ]
        ]);
    }

    public function down(): void
    {
        DB::table("setting_categories")->delete();
        match (DB::getDriverName()) {
            "mysql", "mariadb" => DB::statement("ALTER TABLE `setting_categories` AUTO_INCREMENT = 1"),
            "pgsql" => DB::statement("ALTER SEQUENCE setting_categories_id_seq RESTART WITH 1"),
            "sqlite" => DB::table("sqlite_sequence")->where("name", "setting_categories")->delete(),
            default => null
        };
    }
};

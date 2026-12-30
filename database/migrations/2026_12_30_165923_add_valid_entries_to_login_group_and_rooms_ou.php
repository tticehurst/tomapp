<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table("settings")
            ->where("key", "=", "login_group")
            ->update(["valid_entries" => "[\"Administrators\",\"Domain Admins\",\"Users\",\"Tomapp users\"]"]);

        DB::table("settings")
            ->where("key", "=", "rooms_ou")
            ->update(["valid_entries" => "[\"Computers\",\"Rooms\",\"Endpoints\",\"Tomapp computers\"]"]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table("settings")
            ->where("key", "=", "login_group")
            ->update(["valid_entries" => null]);

        DB::table("settings")
            ->where("key", "=", "rooms_ou")
            ->update(["valid_entries" => null]);
    }
};

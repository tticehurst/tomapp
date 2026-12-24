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
        Schema::table("rooms", function (Blueprint $table) {
            Schema::table("rooms", function (Blueprint $table) {
                // Keep sync identity separate from the room DN, which can change when a directory entry moves.
                $table->string("ldap_identifier")->nullable()->after("room_dn");
            });

            Schema::table("rooms", function (Blueprint $table) {
                $table->unique("ldap_identifier");
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table("rooms", function (Blueprint $table) {
            Schema::table("rooms", function (Blueprint $table) {
                $table->dropUnique(["ldap_identifier"]);
            });

            Schema::table("rooms", function (Blueprint $table) {
                $table->dropColumn("ldap_identifier");
            });
        });
    }
};

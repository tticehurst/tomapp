<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop the unique index only if it exists
        if (Schema::hasIndex('rooms', 'rooms_room_guid_unique')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->dropUnique('rooms_room_guid_unique');
            });
        }

        // Drop the column only if it exists
        if (Schema::hasColumn('rooms', 'room_guid')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->dropColumn('room_guid');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            // Re-add the column and unique index if they don't exist
            if (! Schema::hasColumn('rooms', 'room_guid')) {
                // Adjust the column type (e.g., string, uuid) and constraints to match your original schema
                $table->string('room_guid')->nullable()->unique('rooms_room_guid_unique');
            }
        });
    }
};

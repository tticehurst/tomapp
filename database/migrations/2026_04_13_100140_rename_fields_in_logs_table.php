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
        Schema::table('logs', function (Blueprint $table) {
            $table->renameColumn('room_id', 'target_room_id');
            // $table->renameColumn('ticket_id', 'target_ticket_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('logs', function (Blueprint $table) {
            $table->renameColumn('target_room_id', 'room_id');
            // $table->renameColumn('target_ticket_id', 'ticket_id');
        });
    }
};

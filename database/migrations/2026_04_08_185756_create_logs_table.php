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
        Schema::create('logs', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->text('log_content')->nullable(false);
            $table->foreignId('actor_id')->constrained('users')->noActionOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->noActionOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->noActionOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('logs');
    }
};

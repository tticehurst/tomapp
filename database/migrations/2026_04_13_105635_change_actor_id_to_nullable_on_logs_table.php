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
            $table->dropForeign('logs_actor_id_foreign');
        });

        Schema::table('logs', function (Blueprint $table) {
            $table->unsignedBigInteger('actor_id')->nullable()->change();
        });

        Schema::table('logs', function (Blueprint $table) {
            $table->foreign('actor_id')->references('id')->on('users')->noActionOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('logs', function (Blueprint $table) {
            $table->dropForeign('logs_actor_id_foreign');
        });

        Schema::table('logs', function (Blueprint $table) {
            $table->unsignedBigInteger('actor_id')->nullable(false)->change();
        });

        Schema::table('logs', function (Blueprint $table) {
            $table->foreign('actor_id')->references('id')->on('users')->noActionOnDelete();
        });
    }
};

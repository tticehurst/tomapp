<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['updated_by']);
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('logs', function (Blueprint $table) {
            $table->dropForeign(['actor_id']);
            $table->dropForeign(['target_user_id']);
            $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('target_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('room_managers', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->unsignedBigInteger('created_by')->nullable()->change();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['updated_by']);
            $table->foreign('updated_by')->references('id')->on('users')->noActionOnDelete();
        });

        Schema::table('logs', function (Blueprint $table) {
            $table->dropForeign(['actor_id']);
            $table->dropForeign(['target_user_id']);
            $table->foreign('actor_id')->references('id')->on('users')->noActionOnDelete();
            $table->foreign('target_user_id')->references('id')->on('users')->noActionOnDelete();
        });

        Schema::table('room_managers', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->unsignedBigInteger('created_by')->nullable(false)->change();
            $table->foreign('created_by')->references('id')->on('users')->noActionOnDelete();
        });
    }
};

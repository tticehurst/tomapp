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
        Schema::table('domain_controllers', function (Blueprint $table) {
            $table->boolean('skip_certificate_verification')->default(false);
            $table->boolean('use_tls')->default(false);
            $table->boolean('use_ssl')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('domain_controllers', function (Blueprint $table) {
            $table->dropColumn(['skip_certificate_verification', 'use_tls', 'use_ssl']);
        });
    }
};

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
            $table->renameColumn('use_ssl', 'use_starttls');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('domain_controllers', function (Blueprint $table) {
            $table->renameColumn('use_starttls', 'use_ssl');
        });
    }
};

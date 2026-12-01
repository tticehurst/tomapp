<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The encrypted Foghorn API token is stored here and is longer than
     * 255 characters, which a VARCHAR(255) would cut short on MySQL or SQL Server.
     */
    public function up(): void
    {
        Schema::table('metas', function (Blueprint $table) {
            $table->text('value')->change();
        });
    }

    public function down(): void
    {
        Schema::table('metas', function (Blueprint $table) {
            $table->string('value')->change();
        });
    }
};

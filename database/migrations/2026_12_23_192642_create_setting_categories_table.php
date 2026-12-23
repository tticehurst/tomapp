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
        Schema::create("setting_categories", function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string("name");
            $table->string("icon");
            $table->unsignedSmallInteger("sort_order")->default(0);
            $table->json("permissions");
        });

        Schema::table("settings", function (Blueprint $table) {
            $table
                ->foreignId("setting_category_id")
                ->nullable()
                ->constrained("setting_categories")
                ->onDelete("set null");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("setting_categories");
    }
};

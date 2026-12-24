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
            $table->string("name")->unique();
            $table->string("icon");
            $table->unsignedSmallInteger("sort_order")->default(0);
            $table->json("permissions");
            $table->string("slug")->unique();
        });

        Schema::table("settings", function (Blueprint $table) {
            $table->foreignId("setting_category_id")->nullable()->constrained("setting_categories")->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (["category_id", "setting_category_id"] as $column) {
            if (Schema::hasColumn("settings", $column)) {
                Schema::table("settings", function (Blueprint $table) use ($column) {
                    $table->dropConstrainedForeignId($column);
                });
            }
        }

        Schema::dropIfExists("setting_categories");
    }
};

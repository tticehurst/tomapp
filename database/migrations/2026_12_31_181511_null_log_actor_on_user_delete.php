<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table("logs", function (Blueprint $table) {
            $table->dropForeign(["actor_id"]);
        });

        Schema::table("logs", function (Blueprint $table) {
            $table->unsignedBigInteger("actor_id")->nullable()->change();
        });

        Schema::table("logs", function (Blueprint $table) {
            $table->foreign("actor_id")->references("id")->on("users")->nullOnDelete();
        });
    }

    public function down(): void
    {
        // actor_id stays nullable, as deleted users will have left NULLs behind
        Schema::table("logs", function (Blueprint $table) {
            $table->dropForeign(["actor_id"]);
        });

        Schema::table("logs", function (Blueprint $table) {
            $table->foreign("actor_id")->references("id")->on("users");
        });
    }
};

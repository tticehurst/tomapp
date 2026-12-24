<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // SQL Server keeps its no-action behavior here; other supported drivers can null out attribution references.
        $deleteAction = DB::connection()->getDriverName() === "sqlsrv" ? "no action" : "set null";

        Schema::table("users", function (Blueprint $table) use ($deleteAction) {
            $table->dropForeign(["updated_by"]);
            $table->foreign("updated_by")->references("id")->on("users")->onDelete($deleteAction);
        });

        Schema::table("logs", function (Blueprint $table) use ($deleteAction) {
            $table->dropForeign(["actor_id"]);
            $table->dropForeign(["target_user_id"]);
            $table->foreign("actor_id")->references("id")->on("users")->onDelete($deleteAction);
            $table->foreign("target_user_id")->references("id")->on("users")->onDelete($deleteAction);
        });

        Schema::table("room_managers", function (Blueprint $table) use ($deleteAction) {
            $table->dropForeign(["created_by"]);
            $table->unsignedBigInteger("created_by")->nullable()->change();
            $table->foreign("created_by")->references("id")->on("users")->onDelete($deleteAction);
        });
    }

    public function down(): void
    {
        Schema::table("users", function (Blueprint $table) {
            $table->dropForeign(["updated_by"]);
            $table->foreign("updated_by")->references("id")->on("users")->noActionOnDelete();
        });

        Schema::table("logs", function (Blueprint $table) {
            $table->dropForeign(["actor_id"]);
            $table->dropForeign(["target_user_id"]);
            $table->foreign("actor_id")->references("id")->on("users")->noActionOnDelete();
            $table->foreign("target_user_id")->references("id")->on("users")->noActionOnDelete();
        });

        Schema::table("room_managers", function (Blueprint $table) {
            $table->dropForeign(["created_by"]);
            $table->unsignedBigInteger("created_by")->nullable(false)->change();
            $table->foreign("created_by")->references("id")->on("users")->noActionOnDelete();
        });
    }
};

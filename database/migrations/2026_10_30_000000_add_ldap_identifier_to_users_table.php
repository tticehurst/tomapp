<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn("users", "ldap_identifier")) {
            Schema::table("users", function (Blueprint $table) {
                $table->string("ldap_identifier")->nullable();
            });
        }

        $users = User::query()->whereNull("ldap_identifier")->get();

        // Backfill existing rows before the identifier is treated as a required matching key by new code.
        foreach ($users as $user) {
            /** @var User $user */
            $user->forceFill(["ldap_identifier" => (string) $user->id])->saveQuietly();
        }
    }

    public function down(): void
    {
        Schema::table("users", function (Blueprint $table) {
            $table->dropUnique("users_ldap_identifier_unique");
            $table->dropColumn("ldap_identifier");
        });
    }
};

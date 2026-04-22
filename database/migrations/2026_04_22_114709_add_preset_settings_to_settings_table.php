<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Setting::insert([
            [
                'key' => 'rooms_ou',
                'value' => 'rooms',
                'valid_entries' => null,
            ],
            [
                'key' => 'local_auth_enabled',
                'value' => 'true',
                'valid_entries' => json_encode(['true', 'false']),
            ],
            [
                'key' => 'default_theme',
                'value' => 'light',
                'valid_entries' => json_encode(['light', 'dark']),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Setting::whereIn('key', [
            'rooms_ou',
            'local_auth_enabled',
            'default_theme',
        ])->delete();
    }
};

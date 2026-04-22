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
            'default_theme',
        ])->delete();
    }
};

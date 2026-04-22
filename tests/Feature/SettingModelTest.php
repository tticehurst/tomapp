<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_settings_can_be_set(): void
    {
        Setting::set('testkey', 'testvalue');

        $this->assertDatabaseHas('settings', [
            'key' => 'testkey',
            'value' => 'testvalue',
        ]);
    }

    public function test_settings_can_be_retrieved(): void
    {
        Setting::set('testkey', 'testvalue');

        $value = Setting::get('testkey');

        $this->assertEquals('testvalue', $value);
    }

    public function test_settings_updated_by_belongs_to_user(): void
    {
        $user = User::factory()->create();
        Setting::set('testkey', 'testvalue');
        $setting = Setting::find('testkey');
        $setting->updated_by = $user->id;
        $setting->save();

        $this->assertEquals($user->id, $setting->updatedBy->id);
    }
}

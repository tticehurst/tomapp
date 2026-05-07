<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;

class AdminSettingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $rules = Setting::all()->keyBy('key')->map(function (Setting $setting) {
            $validEntries = json_decode($setting->valid_entries, true);

            return $validEntries
                ? ['sometimes', 'in:'.implode(',', $validEntries)]
                : ['sometimes', 'string'];
        })->mapWithKeys(fn ($rule, $key) => ["settings.$key" => $rule])->all();

        foreach ($request->validate($rules)['settings'] as $key => $value) {
            Setting::set($key, $value);
        }

        return response()->redirectToRoute('admin')->with('success', 'Settings updated.');
    }
}

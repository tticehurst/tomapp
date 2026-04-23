<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'required|string',
        ]);

        foreach ($validated['settings'] as $key => $value) {
            Setting::where('key', $key)->update(['value' => $value]);
        }

        return response()->redirectToRoute('admin')->with('success', collect($validated['settings'])->map(
            fn ($value, $key) => ucfirst(str_replace('_', ' ', $key)).' → '.$value
        )->values()->toArray());
    }
}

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
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'required|string',
        ]);

        foreach ($validated['settings'] as $key => $value) {
            Setting::where('key', $key)->update(['value' => $value]);
        }

        /** @var array<string, string> $settings */
        $settings = $validated['settings'];

        return response()->redirectToRoute('admin')->with('success', collect($settings)->map(
            fn (string $value, string $key) => ucfirst(str_replace('_', ' ', $key)).' → '.$value
        )->values()->toArray());
    }
}

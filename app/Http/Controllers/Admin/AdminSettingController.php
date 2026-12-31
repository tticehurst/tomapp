<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DomainController;
use App\Models\Setting;
use App\Models\User;
use App\Services\LdapConnectionService;
use App\Services\LoggerService;
use App\Support\LdapConnectionManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use LdapRecord\Auth\BindException;
use LdapRecord\ConnectionException;
use LdapRecord\LdapRecordException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminSettingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $settings = Setting::all()->keyBy("key");

        $rules = ["settings" => ["required", "array"]];

        foreach ($settings as $key => $setting) {
            $validEntries = json_decode($setting->valid_entries ?? "", true);

            $rules["settings.$key"] = $validEntries
                ? ["sometimes", Rule::in($validEntries)]
                : ["sometimes", "nullable", "string"];
        }

        $validated = $request->validate($rules)["settings"];

        $normalise = fn(mixed $value): string => trim(str_replace("\r\n", "\n", (string) $value));

        DB::transaction(function () use ($settings, $validated, $normalise) {
            foreach ($validated as $key => $value) {
                $setting = $settings->get($key);

                if (!$setting) {
                    continue;
                }

                $value = $normalise($value);

                if ($normalise($setting->value) === $value) {
                    continue;
                }

                $setting->value = $value;
                $setting->updated_by = Auth::id();
                $setting->save();

                LoggerService::settingUpdate($key, $value, User::find($setting->updated_by));
            }
        });

        return redirect()->route("settings")->with("success", "Settings updated.");
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\DomainController;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\SettingCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use App\Models\Setting;
use App\Support\SettingField;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
class SettingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $user = auth()->user();
        /** @var Collection<int, SettingCategory> $categories */
        $categories = SettingCategory::query()
            ->orderBy("sort_order")
            ->get()
            ->filter(static function (mixed $category) use ($user): bool {
                if (!($category instanceof SettingCategory)) {
                    return false;
                }

                $permissions = $category->permissions;

                if (!\is_array($permissions)) {
                    return false;
                }

                foreach ($permissions as $permission) {
                    if (\is_string($permission) &&
                        ($user?->hasPermissionTo($permission, "web") ?? false)
                    ) {
                        return true;
                    }
                }

                return false;
            })
            ->values();

        return view("settings.settings", compact("categories", "user"));
    }

    public function indexCategory(Request $request, SettingCategory $category): View
    {
        abort_unless(!empty($category->permissions) && $request->user()->can($category->permissions), 403);

        return view("settings.category", [
            "user" => $request->user(),
            "category" => $category,
            "settings" => $category->settings
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = Setting::whereIn("key", array_keys((array) $request->input("settings", [])))->get();

        $categories = SettingCategory::whereKey($settings->pluck("setting_category_id"))->get()->keyBy("id");

        foreach ($settings as $setting) {
            $permissions = $categories->get($setting->setting_category_id)?->permissions;

            if (\is_string($permissions)) {
                $permissions = json_decode($permissions, true);
            }

            abort_if(empty($permissions), 403);
            abort_unless($request->user()->can($permissions), 403);
        }

        $validated = $request->validate(SettingField::rules($settings));

        DB::transaction(function () use ($settings, $validated, $request) {
            foreach ($settings as $setting) {
                if (!\array_key_exists($setting->key, $validated["settings"])) {
                    continue;
                }

                $value = $validated["settings"][$setting->key] ?? "";

                $setting->value = \is_array($value) ? json_encode($value) : $value;

                if ($setting->isDirty("value")) {
                    $setting->updated_by = $request->user()->id;
                    $setting->save();
                }
            }
        });

        return back()->with("success", "Settings saved.");
    }

    /**
     * Display the specified resource.
     */

    /**
     * Show the form for creating a new resource.
     */
    public function create(): void
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): void
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): void
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id): void
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): void
    {
        //
    }
}

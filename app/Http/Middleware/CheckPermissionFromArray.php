<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermissionFromArray
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(
        Request $request,
        Closure $next,
        string $model,
        string $value,
        string $all = "true",
        string $column = "slug"
    ): Response {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $record = $model::query()->where($column, $value)->firstOrFail();
        $permissions = $record->getAttribute("permissions");
        $permissions = \is_array($permissions) ? array_values($permissions) : [];
        $check = fn(string $permission) => $user->checkPermissionTo($permission, "web");

        $allowed = false;
        foreach ($permissions as $permission) {
            if (!\is_string($permission)) {
                continue;
            }

            $permissionAllowed = $check($permission);
            if (filter_var($all, FILTER_VALIDATE_BOOLEAN)) {
                if (!$permissionAllowed) {
                    $allowed = false;
                    break;
                }

                $allowed = true;
            } elseif ($permissionAllowed) {
                $allowed = true;
                break;
            }
        }

        abort_unless($allowed, 403, "You do not have permission to access this page.");

        return $next($request);
    }

    public static function using(string $model, string $value, bool $all = true, string $column = "slug"): string
    {
        return static::class . ":" . implode(",", [$model, $value, $all ? "true" : "false", $column]);
    }
}

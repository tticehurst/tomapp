{{-- resources/views/auth/verify-email.blade.php --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Verify email - {{ config("app.name") }}</title>
    @vite (["resources/css/app.css", "resources/js/app.js"])
</head>

<body class="bg-base-200 flex min-h-screen items-center justify-center p-4">
    <div class="card bg-base-100 w-full max-w-md shadow-xl">
        <div class="card-body">
            <h2 class="card-title">Verify your email address</h2>

            <p class="text-sm opacity-80">Before continuing, please check your inbox for a verification link. If you didn't receive it, we can send another.</p>

            @if (session("success"))
                <div role="alert" class="alert alert-success mt-2">
                    <span>
                        {{
                            session("success") ??
                                "A new verification link has been sent to your email address."
                        }}</span
                    >
                </div>
            @endif

            <div class="card-actions mt-4 items-center justify-between">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Resend verification email</button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Log out</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>

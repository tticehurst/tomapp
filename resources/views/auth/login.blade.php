<x-layout>
    <div class="flex items-center justify-center min-h-[calc(100vh-12rem)]">
        <div class="card bg-base-100 shadow-sm border border-base-content/10 w-full max-w-sm">
            <div class="card-body gap-4">
                <div>
                    <h1 class="text-lg font-semibold text-base-content">Sign in</h1>
                    <p class="text-xs text-base-content/50 mt-0.5">Welcome back to {{ config('app.name') }}</p>
                </div>

                <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-3">
                    @csrf

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Email</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com"
                            class="input input-bordered input-sm w-full @error('email') input-error @enderror"
                            autofocus />
                        @error('email')
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Password</span>
                        </label>
                        <input type="password" name="password" placeholder="••••••••"
                            class="input input-bordered input-sm w-full @error('password') input-error @enderror" />
                        @error('password')
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <label class="label cursor-pointer gap-2 p-0 w-fit">
                        <input type="checkbox" name="remember" class="checkbox checkbox-xs checkbox-primary" />
                        <span class="label-text text-xs">Remember me</span>
                    </label>

                    <button type="submit" class="btn btn-primary btn-sm w-full mt-1">
                        Sign in
                    </button>
                </form>

                <p class="text-xs text-center text-base-content/50">
                    Don't have an account?
                    <a href="{{ route('register') }}" class="text-primary hover:underline font-medium">Sign up</a>
                </p>
            </div>
        </div>
    </div>
</x-layout>

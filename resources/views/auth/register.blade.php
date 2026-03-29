<x-layout>
    <div class="flex items-center justify-center min-h-[calc(100vh-12rem)]">
        <div class="card bg-base-100 shadow-sm border border-base-content/10 w-full max-w-sm">
            <div class="card-body gap-4">
                <div>
                    <h1 class="text-lg font-semibold text-base-content">Create account</h1>
                    <p class="text-xs text-base-content/50 mt-0.5">Get started with {{ config('app.name') }}</p>
                </div>

                <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-3">
                    @csrf

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Name</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="Your name"
                            class="input input-bordered input-sm w-full @error('name') input-error @enderror"
                            autofocus />
                        @error('name')
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Email</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com"
                            class="input input-bordered input-sm w-full @error('email') input-error @enderror" />
                        @error('email')
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Password</span>
                        </label>
                        <input type="password" name="password" placeholder="Min. 8 characters"
                            class="input input-bordered input-sm w-full @error('password') input-error @enderror" />
                        @error('password')
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Confirm Password</span>
                        </label>
                        <input type="password" name="password_confirmation" placeholder="Repeat password"
                            class="input input-bordered input-sm w-full" />
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-full mt-1">
                        Create account
                    </button>
                </form>

                <p class="text-xs text-center text-base-content/50">
                    Already have an account?
                    <a href="{{ route('login') }}" class="text-primary hover:underline font-medium">Sign in</a>
                </p>
            </div>
        </div>
    </div>
</x-layout>

<x-layout.layout>
    <div class="flex min-h-[calc(100vh-12rem)] items-center justify-center">
        <div class="card border-base-content/10 bg-base-100 w-full max-w-sm border shadow-sm">
            <div class="card-body gap-4">
                <div>
                    <h1 class="text-base-content text-lg font-semibold">Create account</h1>
                </div>

                <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-3">
                    @csrf

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Name</span>
                        </label>
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Your name"
                            class="input input-bordered input-sm w-full @error('name') input-error @enderror"
                            autofocus />
                        @error ("name")
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Email</span>
                        </label>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="you@example.com"
                            class="input input-bordered input-sm w-full @error('email') input-error @enderror" />
                        @error ("email")
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Password</span>
                        </label>
                        <input
                            type="password"
                            name="password"
                            placeholder="Min. 8 characters"
                            class="input input-bordered input-sm w-full @error('password') input-error @enderror" />
                        @error ("password")
                            <span class="text-error text-xs">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-control gap-1">
                        <label class="label py-0">
                            <span class="label-text text-xs font-medium">Confirm Password</span>
                        </label>
                        <input
                            type="password"
                            name="password_confirmation"
                            placeholder="Repeat password"
                            class="input-bordered input input-sm w-full" />
                    </div>

                    <button data-pest="register-submit" type="submit" class="btn btn-primary btn-sm mt-1 w-full">
                        Create account
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layout.layout>

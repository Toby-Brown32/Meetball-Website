<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Meetball Website</title>
    <link rel="icon" type="image/png" href="{{ asset('images/meetball_logo.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="min-h-full bg-gray-900 font-body text-white flex flex-col">
    <header class="border-b border-white/20 bg-[#EAD63D] text-[#50482D]">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-center px-4">
            <img src="{{ asset('images/meetball_logo.png') }}" alt="" class="mr-2 h-16 w-auto">
            <span class="text-xl font-bold tracking-wide">Meetball Admin</span>
        </div>
    </header>

    <main class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
        <div class="w-full max-w-sm">
            <h1 class="font-display text-3xl font-extrabold tracking-[-0.03em]">Admin Sign In</h1>
            <x-team-bar class="mt-4 w-40" />

            <form class="mt-8 space-y-5" method="POST" action="{{ route('admin.login.store') }}">
                @csrf

                @if (session('status'))
                    <div class="rounded-2xl bg-team-greens/15 px-5 py-3 text-white ring-1 ring-team-greens/50" role="status">{{ session('status') }}</div>
                @endif

                <x-form-field name="email" label="Email" type="email" required autocomplete="email" />
                <x-form-field name="password" label="Password" type="password" required autocomplete="current-password" />

                <label for="remember_me" class="flex items-center gap-2 text-sm text-white/80">
                    <input id="remember_me" name="remember" type="checkbox" class="h-4 w-4 rounded border-white/30 bg-white/5 text-brand focus:ring-brand">
                    Remember me
                </label>

                <x-button class="w-full">Sign in</x-button>
            </form>
        </div>
    </main>
</body>
</html>

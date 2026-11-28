<!DOCTYPE html>
<html lang="en" x-data="{ mobileOpen: false }" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Football Stats')</title>

    <link rel="icon" type="image/png" href="{{ asset('images/meetball_logo.png') }}">

    {{-- Tailwind --}}
    @vite('resources/css/app.css')

    @stack('scripts')

    {{-- Alpine --}}
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="min-h-full bg-gray-900 font-body text-white flex flex-col">

    <header class="relative border-b border-white/20 bg-[#EAD63D] text-[#50482D]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">

                <a href="{{ route('admin.weekly_draw') }}" class="flex items-center">
                    <img src="{{ asset('images/meetball_logo.png') }}" alt="" class="mr-2 h-16 w-auto">
                    <span class="text-xl font-bold tracking-wide">Meetball Admin</span>
                </a>

                <nav class="hidden items-center gap-1 font-medium md:flex">
                    <x-nav-link :href="route('admin.weekly_draw')" pattern="admin.weekly_draw*">Weekly Draw</x-nav-link>
                    <x-nav-link :href="route('admin.matches.index')" pattern="admin.matches.*">Matches</x-nav-link>
                    <x-nav-link :href="route('admin.players.index')" pattern="admin.players.*">Players</x-nav-link>
                    <x-nav-link :href="route('admin.new_season')" pattern="admin.new_season*">New Season</x-nav-link>
                    <x-nav-link :href="route('admin.match_played')" pattern="admin.match_played*">Match Played</x-nav-link>
                </nav>

                <form method="POST" action="{{ route('admin.logout') }}" class="hidden md:block">
                    @csrf
                    <button type="submit" class="rounded-full bg-[#50482D] px-5 py-2 font-semibold text-[#EAD63D] transition hover:bg-[#3F3923]">Logout</button>
                </form>

                <button
                    @click="mobileOpen = !mobileOpen"
                    class="inline-flex items-center justify-center rounded-lg p-2 transition hover:bg-[#50482D]/10 md:hidden"
                    aria-label="Open Menu"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <div
            x-show="mobileOpen"
            x-transition
            @click.outside="mobileOpen = false"
            class="absolute left-0 top-16 z-40 w-full border-t border-[#50482D]/20 bg-[#EAD63D] shadow-xl md:hidden"
        >
            <nav class="space-y-2 px-4 py-4">
                <x-nav-link :href="route('admin.weekly_draw')" pattern="admin.weekly_draw*" mobile>Weekly Draw</x-nav-link>
                <x-nav-link :href="route('admin.matches.index')" pattern="admin.matches.*" mobile>Matches</x-nav-link>
                <x-nav-link :href="route('admin.players.index')" pattern="admin.players.*" mobile>Players</x-nav-link>
                <x-nav-link :href="route('admin.new_season')" pattern="admin.new_season*" mobile>New Season</x-nav-link>
                <x-nav-link :href="route('admin.match_played')" pattern="admin.match_played*" mobile>Match Played</x-nav-link>

                <form method="POST" action="{{ route('admin.logout') }}" class="pt-2">
                    @csrf
                    <button type="submit" class="block w-full rounded-full bg-[#50482D] px-4 py-2 text-center font-semibold text-[#EAD63D] transition hover:bg-[#3F3923]">Logout</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            @yield('content')
        </div>
    </main>

    <footer class="border-t border-white/20">
        <div class="mx-auto max-w-7xl px-4 py-6 text-center text-sm sm:px-6 lg:px-8">
            @yield('footer')
        </div>
    </footer>

</body>
</html>

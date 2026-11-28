<header {{ $attributes->class('mb-8 md:mb-10') }}>
    <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-5">
        <div>
            <h1 class="font-display text-3xl font-extrabold tracking-[-0.03em] md:text-4xl">{{ $title }}</h1>
            <x-team-bar class="mt-4 w-40" />
        </div>

        @isset($controls)
            <div class="ml-auto flex flex-wrap items-center gap-x-6 gap-y-3">{{ $controls }}</div>
        @endisset
    </div>
</header>

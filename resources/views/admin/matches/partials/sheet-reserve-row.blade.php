<li class="relative flex items-center justify-between gap-3 px-4 py-3 sm:py-2" x-data="{ menu: false }" :class="menu && 'z-20'">
    <div class="min-w-0">
        <span class="block truncate font-medium leading-tight" x-text="p.name"></span>
        <span class="block text-xs text-white/50" x-text="p.wasReserve ? `Missed ${p.missed}` : `Missed ${p.missed}, ${p.missed + 1} once saved`"></span>
    </div>

    @include('admin.matches.partials.sheet-row-menu')
</li>

<div class="relative order-3 justify-self-end sm:order-none">
    <button type="button" class="flex h-8 w-8 items-center justify-center rounded-full text-white/50 hover:bg-white/10 hover:text-white" x-on:click="menu = !menu" aria-label="Move player" aria-haspopup="true" :aria-expanded="menu">
        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><circle cx="4" cy="10" r="1.6"/><circle cx="10" cy="10" r="1.6"/><circle cx="16" cy="10" r="1.6"/></svg>
    </button>
    <ul class="absolute right-0 top-full z-30 mt-1 w-48 rounded-xl bg-gray-800 p-1 text-sm shadow-xl ring-1 ring-white/15" x-show="menu" x-on:click.outside="menu = false" x-on:keydown.escape.window="menu = false" role="menu">
        <template x-for="option in moveOptions(p)" :key="option.slot">
            <li role="none">
                <button type="button" class="w-full rounded-lg px-3 py-2 text-left hover:bg-white/10" role="menuitem" x-text="option.label" x-on:click="place(p, option.slot); menu = false"></button>
            </li>
        </template>
    </ul>
</div>

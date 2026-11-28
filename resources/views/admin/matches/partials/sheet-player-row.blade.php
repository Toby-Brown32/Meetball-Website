<li class="relative grid grid-cols-[minmax(0,1fr)_auto_auto] items-center gap-x-1 gap-y-2 px-4 py-3 sm:grid-cols-[minmax(0,1fr)_6.5rem_6.5rem_2rem_2rem] sm:gap-x-3 sm:py-2" x-data="{ menu: false }" :class="menu && 'z-20'">
    <div class="order-1 min-w-0 sm:order-none">
        <span class="block truncate font-medium leading-tight" x-text="p.name"></span>
        <span class="block truncate text-xs text-white/50" x-show="p.nickname" x-text="p.nickname"></span>
        <span class="block text-xs text-white/50" x-show="p.wasReserve">Was a reserve, the missed game is given back</span>
    </div>

    <div class="order-4 col-span-3 flex items-center gap-6 sm:contents">
        <div class="flex items-center gap-2 sm:justify-self-center">
            <span class="text-xs text-white/50 sm:hidden">Goals</span>
            <div class="inline-flex items-center rounded-full bg-white/10 p-0.5" role="group" aria-label="Goals">
                <button type="button" class="h-8 w-8 rounded-full text-lg leading-none text-white/70 hover:bg-white/15 hover:text-white sm:h-7 sm:w-7" x-on:click="step(p, 'goals', -1)" aria-label="One fewer goal">&minus;</button>
                <span class="w-6 text-center font-semibold tabular-nums" :class="p.goals > 0 ? 'text-white' : 'text-white/40'" x-text="p.goals" aria-live="polite"></span>
                <button type="button" class="h-8 w-8 rounded-full text-lg leading-none text-white/70 hover:bg-white/15 hover:text-white sm:h-7 sm:w-7" x-on:click="step(p, 'goals', 1)" aria-label="One more goal">+</button>
            </div>
        </div>

        <div class="flex items-center gap-2 sm:justify-self-center">
            <span class="text-xs text-white/50 sm:hidden">Assists</span>
            <div class="inline-flex items-center rounded-full bg-white/10 p-0.5" role="group" aria-label="Assists">
                <button type="button" class="h-8 w-8 rounded-full text-lg leading-none text-white/70 hover:bg-white/15 hover:text-white sm:h-7 sm:w-7" x-on:click="step(p, 'assists', -1)" aria-label="One fewer assist">&minus;</button>
                <span class="w-6 text-center font-semibold tabular-nums" :class="p.assists > 0 ? 'text-white' : 'text-white/40'" x-text="p.assists" aria-live="polite"></span>
                <button type="button" class="h-8 w-8 rounded-full text-lg leading-none text-white/70 hover:bg-white/15 hover:text-white sm:h-7 sm:w-7" x-on:click="step(p, 'assists', 1)" aria-label="One more assist">+</button>
            </div>
        </div>
    </div>

    <button type="button" class="order-2 flex h-8 w-8 items-center justify-center rounded-full hover:bg-white/10 sm:order-none" :class="potmId === p.id ? 'text-yellow-300' : 'text-white/30 hover:text-white/70'" :aria-pressed="potmId === p.id" x-on:click="togglePotm(p)" title="Man of the Match" aria-label="Man of the Match">
        <svg class="h-5 w-5" viewBox="0 0 20 20" aria-hidden="true" :fill="potmId === p.id ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"><path d="M10 2.5l2.2 4.7 5.1.7-3.7 3.6.9 5.1L10 14.1 5.5 16.6l.9-5.1L2.7 7.9l5.1-.7L10 2.5z"/></svg>
    </button>

    @include('admin.matches.partials.sheet-row-menu')
</li>

<a href="{{ route('matches.show', $match) }}" class="group flex h-full flex-col overflow-hidden rounded-2xl ring-1 ring-white/10 transition duration-200 hover:-translate-y-0.5 hover:ring-white/40">
    <div class="relative {{ $awayTeam->fillClasses() }}">
        <div class="absolute inset-0 {{ $homeTeam->fillClasses() }}" style="clip-path: {{ $boltClipPath }}" aria-hidden="true"></div>

        <div class="relative flex items-end justify-between gap-4 px-5 pb-4 pt-4">
            <div>
                <p class="text-sm font-bold">{{ $homeTeam->value }}</p>
                <p class="font-display text-6xl font-extrabold leading-none tabular-nums">{{ $homeGoals }}</p>
            </div>
            <div class="text-right">
                <p class="text-sm font-bold">{{ $awayTeam->value }}</p>
                <p class="font-display text-6xl font-extrabold leading-none tabular-nums">{{ $awayGoals }}</p>
            </div>
        </div>
    </div>

    <div class="flex-1 space-y-1 bg-white/[0.04] px-5 py-4 text-sm">
        <p class="text-white/80"><x-date-value :date="$match->match_date" /></p>
        @if($playerOfMatch)
            <p class="text-white/60">Player of the Match <span class="font-semibold text-brand">{{ $playerOfMatch }}</span></p>
        @endif
        <p class="text-white/40">{{ $match->season?->name ?? 'No Season' }} &middot; <span class="tabular-nums">{{ $match->players->count() }} players</span></p>
    </div>
</a>

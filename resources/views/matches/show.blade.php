@extends('layout')

@section('title', 'Match Details')

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6">
    <a href="{{ route('matches.index') }}" class="text-sm font-semibold text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand">&larr; Back to Matches</a>

    <x-page-heading title="Match Details" class="mt-4" />

    <p class="-mt-4 mb-6 text-white/70 md:-mt-6">
        <x-date-value :date="$match->match_date" style="weekday-long-month" /> &middot; {{ $match->season?->name ?? 'No Season' }}
    </p>

    <div class="grid grid-cols-1 gap-2 md:grid-cols-2 md:gap-3">
        <div class="rounded-3xl p-5 md:p-7 {{ \App\Enums\TeamsEnum::SALMONS->fillClasses() }}">
            <div class="grid grid-cols-[1fr_auto] items-end gap-x-4 md:grid-cols-1 md:gap-y-3">
                <h2 class="font-display text-lg font-semibold md:text-xl">Salmons</h2>
                <p class="font-display text-[clamp(3.5rem,11vw,6rem)] font-extrabold leading-none tabular-nums">{{ $match->salmon_goals ?? 0 }}</p>
            </div>
        </div>

        @if($match->green_goals !== null)
            <div class="rounded-3xl p-5 md:p-7 {{ \App\Enums\TeamsEnum::GREENS->fillClasses() }}">
                <div class="grid grid-cols-[1fr_auto] items-end gap-x-4 md:grid-cols-1 md:gap-y-3">
                    <h2 class="font-display text-lg font-semibold md:text-xl">Greens</h2>
                    <p class="font-display text-[clamp(3.5rem,11vw,6rem)] font-extrabold leading-none tabular-nums">{{ $match->green_goals }}</p>
                </div>
            </div>
        @elseif($match->lemon_goals !== null)
            <div class="rounded-3xl p-5 md:p-7 {{ \App\Enums\TeamsEnum::LEMONS->fillClasses() }}">
                <div class="grid grid-cols-[1fr_auto] items-end gap-x-4 md:grid-cols-1 md:gap-y-3">
                    <h2 class="font-display text-lg font-semibold md:text-xl">Lemons</h2>
                    <p class="font-display text-[clamp(3.5rem,11vw,6rem)] font-extrabold leading-none tabular-nums">{{ $match->lemon_goals }}</p>
                </div>
            </div>
        @else
            <div class="rounded-3xl p-5 md:p-7 {{ \App\Enums\TeamsEnum::LES_BLEUS->fillClasses() }}">
                <div class="grid grid-cols-[1fr_auto] items-end gap-x-4 md:grid-cols-1 md:gap-y-3">
                    <h2 class="font-display text-lg font-semibold md:text-xl">Les Bleus</h2>
                    <p class="font-display text-[clamp(3.5rem,11vw,6rem)] font-extrabold leading-none tabular-nums">{{ $match->bleu_goals ?? 0 }}</p>
                </div>
            </div>
        @endif
    </div>

    @if($match->playerOfTheMatch)
        <p class="mt-5 text-white/70">Player of the Match <span class="ml-1 font-display text-lg font-semibold text-brand">{{ $match->playerOfTheMatch->forename }} {{ $match->playerOfTheMatch->surname }}</span></p>
    @endif

    @if($goalScorers->count() > 0 || $assistProviders->count() > 0)
        <section class="mt-12" aria-labelledby="involvements">
            <h2 id="involvements" class="font-display text-xl font-bold tracking-tight">Goal Involvements</h2>

            <div class="mt-4 grid grid-cols-1 gap-x-12 gap-y-8 md:grid-cols-2">
                @if($goalScorers->count() > 0)
                    <div>
                        <h3 class="border-b-2 border-white/20 pb-2 text-xs font-semibold uppercase tracking-wide text-white/60">Goals</h3>
                        <ul class="divide-y divide-white/10">
                            @foreach($goalScorers as $player)
                                <li class="flex items-center gap-3 py-2.5">
                                    <x-team-tag :team="$player->pivot->team" variant="dot" class="h-2.5 w-2.5 shrink-0 rounded-full" />
                                    <span class="flex-1 font-medium">{{ $player->forename }} {{ $player->surname }}</span>
                                    <span class="font-display font-semibold tabular-nums">{{ $player->pivot->goals }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($assistProviders->count() > 0)
                    <div>
                        <h3 class="border-b-2 border-white/20 pb-2 text-xs font-semibold uppercase tracking-wide text-white/60">Assists</h3>
                        <ul class="divide-y divide-white/10">
                            @foreach($assistProviders as $player)
                                <li class="flex items-center gap-3 py-2.5">
                                    <x-team-tag :team="$player->pivot->team" variant="dot" class="h-2.5 w-2.5 shrink-0 rounded-full" />
                                    <span class="flex-1 font-medium">{{ $player->forename }} {{ $player->surname }}</span>
                                    <span class="font-display font-semibold tabular-nums">{{ $player->pivot->assists }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <section class="mt-12" aria-labelledby="squad">
        <h2 id="squad" class="font-display text-xl font-bold tracking-tight">Squad ({{ $match->players->count() }} players)</h2>

        @if($playedPlayers->count() > 0)
            <div class="mt-4 grid grid-cols-1 gap-x-8 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($playedPlayers as $team => $players)
                    <div>
                        <h3 class="border-b-2 border-white/20 pb-2 text-xs font-semibold uppercase tracking-wide">
                            <x-team-tag :team="$team" variant="text">{{ $team }}</x-team-tag>
                        </h3>
                        <ul class="divide-y divide-white/10">
                            @foreach($players as $player)
                                <li class="py-2 text-white/90">{{ $player->forename }} {{ $player->surname }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif

        @if($reservePlayers->count() > 0)
            <div class="mt-10">
                <h3 class="border-b-2 border-white/20 pb-2 text-xs font-semibold uppercase tracking-wide text-white/60">Reserves ({{ $reservePlayers->count() }})</h3>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach($reservePlayers as $player)
                        <li><x-team-tag :team="$player->pivot->team" class="inline-block rounded-full px-3 py-1 text-sm font-medium">{{ $player->forename }} {{ $player->surname }}</x-team-tag></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
</div>
@endsection

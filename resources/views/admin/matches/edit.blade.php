@extends('admin_layout')

@section('title', 'Edit Match')

@push('scripts')
    @vite('resources/js/matchSheet.js')
@endpush

@section('content')
@if(session('success'))
    <div class="mb-4 rounded-xl bg-green-500/15 px-4 py-3 text-green-200 ring-1 ring-green-400/30">
        {{ session('success') }}
    </div>
@endif

<div x-data="matchSheet({ players: @js($sheet['players']), score: @js($sheet['score']), potmId: @js($sheet['potmId']), opponents: ['Lemons', 'Les Bleus', 'Greens'] })" class="pb-32">
    <div class="mb-6">
        <a href="{{ route('admin.matches.index') }}" class="text-sm text-yellow-400 hover:text-yellow-300">&larr; All matches</a>
        <h1 class="mt-1 text-3xl font-bold">Edit match</h1>
        <p class="text-white/70"><x-date-value :date="$match->match_date" style="weekday-long-month" /> &middot; {{ $match->season?->name ?? 'No Season' }}</p>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-xl bg-red-500/15 px-4 py-3 text-sm text-red-100 ring-1 ring-red-400/40">
            <p class="font-semibold">This couldn't be saved:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="match-sheet" method="POST" action="{{ route('admin.matches.update', $match) }}" x-on:submit="onSubmit()">
        @csrf
        @method('PUT')

        <section class="rounded-2xl bg-white/5 p-4 ring-1 ring-white/10 sm:p-6" aria-label="Score">
            <div class="mx-auto grid max-w-2xl grid-cols-[1fr_auto_1fr] items-center gap-x-2 gap-y-3 sm:gap-x-6">
                <span class="justify-self-center rounded-full bg-rose-400 px-4 py-1 text-sm font-semibold text-rose-950">Salmons</span>
                <span></span>
                <select class="justify-self-center rounded-full border-0 py-1 pl-4 pr-9 text-sm font-semibold focus:ring-2 focus:ring-white/60" :class="style(score.opponent).chip" :value="score.opponent" x-on:change="setOpponent($event.target.value)" aria-label="Opponent">
                    <template x-for="name in opponents" :key="name">
                        <option :value="name" x-text="name" class="bg-white text-gray-900"></option>
                    </template>
                </select>

                <div class="flex items-center justify-center gap-1 sm:gap-3">
                    <button type="button" class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-xl leading-none hover:bg-white/20" x-on:click="stepScore('salmons', -1)" aria-label="One fewer Salmons goal">&minus;</button>
                    <span class="w-14 text-center text-5xl font-black tabular-nums sm:w-20 sm:text-7xl" x-text="score.salmons" aria-live="polite"></span>
                    <button type="button" class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-xl leading-none hover:bg-white/20" x-on:click="stepScore('salmons', 1)" aria-label="One more Salmons goal">+</button>
                </div>

                <span class="text-2xl text-white/30" aria-hidden="true">&ndash;</span>

                <div class="flex items-center justify-center gap-1 sm:gap-3">
                    <button type="button" class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-xl leading-none hover:bg-white/20" x-on:click="stepScore('opponentGoals', -1)" aria-label="One fewer opponent goal">&minus;</button>
                    <span class="w-14 text-center text-5xl font-black tabular-nums sm:w-20 sm:text-7xl" x-text="score.opponentGoals" aria-live="polite"></span>
                    <button type="button" class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-xl leading-none hover:bg-white/20" x-on:click="stepScore('opponentGoals', 1)" aria-label="One more opponent goal">+</button>
                </div>
            </div>

            <div class="mt-5 text-center text-sm">
                <template x-if="scoreMatchesPlayers">
                    <p class="text-green-300">Goals logged by players match the score.</p>
                </template>
                <template x-if="!scoreMatchesPlayers">
                    <p class="text-amber-200">
                        Players have logged <span x-text="salmonGoalsLogged" class="font-semibold tabular-nums"></span> for Salmons and <span x-text="opponentGoalsLogged" class="font-semibold tabular-nums"></span> for <span x-text="score.opponent"></span>.
                        <button type="button" class="ml-1 rounded-full bg-amber-300/20 px-3 py-0.5 font-medium hover:bg-amber-300/30" x-on:click="useLoggedGoals()">Use these as the score</button>
                    </p>
                </template>
            </div>
        </section>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-2xl bg-white/5 py-4 ring-1 ring-white/10" aria-label="Salmons">
                <h2 class="mb-2 flex items-center justify-between px-4">
                    <span class="flex items-center gap-2 font-semibold text-rose-300"><span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span>Salmons</span>
                    <span class="text-sm tabular-nums text-white/50"><span x-text="salmons.length"></span> playing &middot; <span x-text="salmonGoalsLogged"></span> goals</span>
                </h2>
                @include('admin.matches.partials.sheet-columns')
                <ul class="divide-y divide-white/5">
                    <template x-for="p in salmons" :key="p.id">
                        @include('admin.matches.partials.sheet-player-row')
                    </template>
                </ul>
                <p class="px-4 pt-1 text-sm text-white/40" x-show="salmons.length === 0">Nobody yet. Add players from the list below.</p>
            </section>

            <section class="rounded-2xl bg-white/5 py-4 ring-1 ring-white/10" aria-label="Opponent">
                <h2 class="mb-2 flex items-center justify-between px-4">
                    <span class="flex items-center gap-2 font-semibold" :class="style(score.opponent).text"><span class="h-2.5 w-2.5 rounded-full" :class="style(score.opponent).dot"></span><span x-text="score.opponent"></span></span>
                    <span class="text-sm tabular-nums text-white/50"><span x-text="opposition.length"></span> playing &middot; <span x-text="opponentGoalsLogged"></span> goals</span>
                </h2>
                @include('admin.matches.partials.sheet-columns')
                <ul class="divide-y divide-white/5">
                    <template x-for="p in opposition" :key="p.id">
                        @include('admin.matches.partials.sheet-player-row')
                    </template>
                </ul>
                <p class="px-4 pt-1 text-sm text-white/40" x-show="opposition.length === 0">Nobody yet. Add players from the list below.</p>
            </section>
        </div>

        <section class="mt-6 rounded-2xl bg-white/5 py-4 ring-1 ring-white/10" x-show="otherTeams.length > 0" aria-label="Other teams">
            <h2 class="mb-2 px-4 font-semibold text-white/70">Other teams</h2>
            <ul class="divide-y divide-white/5">
                <template x-for="p in otherTeams" :key="p.id">
                    @include('admin.matches.partials.sheet-player-row')
                </template>
            </ul>
        </section>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-2xl bg-white/5 py-4 ring-1 ring-white/10" aria-label="Reserves">
                <h2 class="mb-2 flex items-center justify-between px-4">
                    <span class="flex items-center gap-2 font-semibold text-sky-300"><span class="h-2.5 w-2.5 rounded-full bg-sky-400"></span>Reserves</span>
                    <span class="text-sm tabular-nums text-white/50" x-text="reserves.length"></span>
                </h2>
                <ul class="divide-y divide-white/5">
                    <template x-for="p in reserves" :key="p.id">
                        @include('admin.matches.partials.sheet-reserve-row')
                    </template>
                </ul>
                <p class="px-4 pt-1 text-sm text-white/40" x-show="reserves.length === 0">No reserves. Anyone who turned up but didn't play goes here and counts a missed game.</p>
            </section>

            <section class="rounded-2xl bg-white/5 py-4 ring-1 ring-white/10" aria-label="Add players">
                <h2 class="mb-3 flex items-center justify-between px-4">
                    <span class="font-semibold text-white/70">Not playing</span>
                    <span class="text-sm tabular-nums text-white/50" x-text="benchCount"></span>
                </h2>
                <div class="px-4">
                    <input type="search" placeholder="Search to add a player" class="h-10 w-full rounded-full border-0 bg-white/10 px-4 text-sm text-white placeholder-white/40 focus:ring-2 focus:ring-yellow-300/60" x-model="search">
                </div>
                <ul class="mt-2 max-h-96 divide-y divide-white/5 overflow-y-auto [color-scheme:dark]">
                    <template x-for="p in bench" :key="p.id">
                        <li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-2.5">
                            <span class="min-w-[8rem] flex-1 text-sm"><span x-text="p.name"></span> <span class="text-white/40" x-show="p.nickname" x-text="`(${p.nickname})`"></span></span>
                            <span class="flex gap-1.5">
                                <button type="button" class="h-8 rounded-full bg-rose-400 px-3 text-xs font-semibold text-rose-950 hover:bg-rose-300" x-on:click="place(p, 'salmons')">Salmons</button>
                                <button type="button" class="h-8 rounded-full px-3 text-xs font-semibold hover:brightness-110" :class="style(score.opponent).chip" x-on:click="place(p, 'opponent')" x-text="score.opponent"></button>
                                <button type="button" class="h-8 rounded-full bg-white/10 px-3 text-xs font-semibold text-white/80 hover:bg-white/20" x-on:click="place(p, 'reserve')">Reserve</button>
                            </span>
                        </li>
                    </template>
                </ul>
                <p class="px-4 pt-1 text-sm text-white/40" x-show="bench.length === 0">Nobody matches.</p>
            </section>
        </div>

        <template x-for="p in players.filter((player) => player.status !== 'out')" :key="p.id">
            <div>
                <input type="hidden" name="selected[]" :value="p.id">
                <input type="hidden" :name="`players[${p.id}][team]`" :value="p.status === 'played' ? p.team : ''">
                <template x-if="p.status === 'played'"><input type="hidden" :name="`players[${p.id}][played]`" value="1"></template>
                <template x-if="p.status === 'reserve'"><input type="hidden" :name="`players[${p.id}][reserve]`" value="1"></template>
                <input type="hidden" :name="`players[${p.id}][goals]`" :value="playerNumber(p.goals)">
                <input type="hidden" :name="`players[${p.id}][assists]`" :value="playerNumber(p.assists)">
            </div>
        </template>
        <input type="hidden" name="player_of_match_id" :value="potmValue">
        <input type="hidden" name="score[salmon_goals]" :value="playerNumber(score.salmons)">
        <input type="hidden" name="score[opponent]" :value="score.opponent">
        <input type="hidden" name="score[opponent_goals]" :value="playerNumber(score.opponentGoals)">

        <div class="fixed inset-x-0 bottom-0 z-40 px-3 pb-3 sm:px-6">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-3 rounded-2xl bg-gray-950/90 px-4 py-3 shadow-2xl ring-1 ring-white/15 backdrop-blur sm:px-5">
                <div class="text-sm">
                    <p class="font-semibold tabular-nums">
                        <span class="text-rose-300">Salmons</span> <span x-text="score.salmons"></span>
                        &ndash;
                        <span x-text="score.opponentGoals"></span> <span :class="style(score.opponent).text" x-text="score.opponent"></span>
                    </p>
                    <p class="text-white/60">
                        <span x-text="playing.length"></span> playing &middot; <span x-text="reserves.length"></span> reserves &middot; <span x-text="assistsLogged"></span> assists
                        &middot; MoM: <span :class="potmName ? 'text-yellow-300' : 'text-white/40'" x-text="potmName ?? 'not chosen'"></span>
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-sm text-amber-200" x-show="dirty">Unsaved changes</span>
                    <a href="{{ route('admin.matches.index') }}" class="rounded-full px-4 py-2 text-sm text-white/70 hover:bg-white/10 hover:text-white">Cancel</a>
                    <button type="submit" class="rounded-full bg-yellow-400 px-6 py-2.5 text-sm font-semibold text-gray-900 hover:bg-yellow-300">Save match</button>
                </div>
            </div>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.matches.destroy', $match) }}" class="mt-10 text-right" onsubmit="return confirm('Delete this match and all player stats?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-sm text-red-300 hover:text-red-200">Delete this match</button>
    </form>
</div>
@endsection

@section('footer')
@endsection

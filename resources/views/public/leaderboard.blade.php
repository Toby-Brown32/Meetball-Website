@extends('layout')

@section('title', 'Leaderboards')
@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6">
    <x-page-heading title="Season Leaderboards">
        <x-slot:controls>
            <form method="GET" action="{{ route('leaderboard.index') }}" class="flex items-center gap-3">
                <label for="season_id" class="font-semibold text-white/70">Season</label>
                <x-dropdown name="season_id" :items="$seasonItems ?? []" :selected="$selectedSeason ?? request('season_id', $season)" placeholder="All Seasons" width="w-48" showAll="true" />
            </form>
        </x-slot:controls>
    </x-page-heading>

    <div class="grid grid-cols-1 gap-x-10 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
        @foreach($stats as $key => $players)
            <section class="border-t-4 pt-4 {{ \App\Enums\TeamsEnum::cycle($loop->index)->borderClasses() }}">
                <h2 class="font-display text-lg font-bold tracking-tight">
                    @if($key === 'team_goals_for')
                        Team Goals For
                    @elseif($key === 'matches_played')
                        Matches Played
                    @elseif($key === 'played_pct')
                        Played Percentage
                    @elseif($key === 'player_of_match')
                        Player of the Match
                    @elseif($key === 'goal_difference')
                        Goal Difference
                    @else
                        {{ ucfirst(str_replace('_', ' ', $key)) }}
                    @endif
                </h2>

                <ol class="mt-3 divide-y divide-white/10">
                    @foreach($players as $i => $player)
                        <li class="flex items-baseline gap-3 py-2">
                            <span class="w-5 text-right tabular-nums {{ $i === 0 ? 'font-bold text-brand' : 'text-white/50' }}">{{ $i + 1 }}</span>
                            <span class="min-w-0 flex-1 truncate {{ $i === 0 ? 'font-bold' : 'font-medium text-white/90' }}">{{ $player->forename }} {{ $player->surname }}</span>
                            <span class="text-right font-display font-semibold tabular-nums">
                                @if($key === 'matches_played')
                                    {{ $player->played }}
                                    <span class="ml-1 font-body text-xs font-normal text-white/60">({{ $player->played_pct }}%)</span>
                                @elseif($key === 'team_goals_for')
                                    {{ $player->team_goals_for }}
                                @elseif($key === 'goal_difference')
                                    {{ $player->team_goals_for - $player->team_goals_against }}
                                @else
                                    {{ $player->$key }}
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>

                <a href="{{ route('leaderboard.stat', ['stat' => $key, 'season_id' => $season]) }}" class="mt-3 inline-block text-sm font-semibold text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand">View full table &rarr;</a>
            </section>
        @endforeach
    </div>
</div>
@endsection

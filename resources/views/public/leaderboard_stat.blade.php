@extends('layout')

@section('title', 'Full Leaderboard')
@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6">
    <a href="{{ route('leaderboard.index', ['season_id' => $season]) }}" class="text-sm font-semibold text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand">&larr; Back to Leaderboards</a>

    <x-page-heading :title="'Full Table: '.str_replace('_', ' ', $stat)" class="mt-4">
        <x-slot:controls>
            <form method="GET" action="{{ route('leaderboard.stat', $stat) }}" class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <div class="flex items-center gap-3">
                    <label for="stat" class="font-semibold text-white/70">Stat</label>
                    <x-dropdown name="stat" :items="$statItems" :selected="$stat" placeholder="Choose stat" width="w-56" showAll="true" />
                </div>
                <div class="flex items-center gap-3">
                    <label for="season_id" class="font-semibold text-white/70">Season</label>
                    <x-dropdown name="season_id" :items="$seasonItems ?? []" :selected="$selectedSeason ?? request('season_id', $season)" placeholder="All Seasons" width="w-48" showAll="true" />
                </div>
            </form>
        </x-slot:controls>
    </x-page-heading>

    <x-data-table :rows="$players" :columns="$columns" highlight-first="true" />
</div>
@endsection

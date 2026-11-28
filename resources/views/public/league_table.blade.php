@extends('layout')

@section('title', 'League Table')
@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6">
    <x-page-heading :title="request('type', $type ?? 'teams') == 'players' ? 'Players League Table' : 'League Table'">
        <x-slot:controls>
            <form method="GET" action="" class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <div class="flex items-center gap-3">
                    <label for="type" class="font-semibold text-white/70">Table</label>
                    <x-table-type-select :selected="$type ?? 'teams'" />
                </div>

                <div class="flex items-center gap-3">
                    <label for="season_id" class="font-semibold text-white/70">Season</label>
                    <x-season-select :seasons="$seasons" :selected="$season" />
                </div>
            </form>
        </x-slot:controls>
    </x-page-heading>

    <x-data-table :rows="$table" :columns="$columns" highlight-first="true" />
</div>
@endsection

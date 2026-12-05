@extends('admin_layout')

@section('title', 'Admin Matches')

@section('content')
<x-flash />

<x-page-heading title="Match History">
    <x-slot:controls>
        <form method="GET" action="{{ route('admin.matches.index') }}" class="flex items-end gap-3">
            <div class="w-48">
                <x-form-select name="season_id" label="Season">
                    <option value="">All Seasons</option>
                    @foreach($seasons as $season)
                        <option value="{{ $season->id }}" {{ $seasonId == $season->id ? 'selected' : '' }}>{{ $season->name }}</option>
                    @endforeach
                </x-form-select>
            </div>
            <x-button variant="secondary">Filter</x-button>
            @if($seasonId)
                <a href="{{ route('admin.matches.index') }}" class="pb-2.5 text-sm font-semibold text-white/70 underline underline-offset-4 hover:text-white">Clear</a>
            @endif
        </form>
    </x-slot:controls>
</x-page-heading>

@if($matches->count() > 0)
    <ul class="divide-y divide-white/10 border-y border-white/10">
        @foreach($matches as $match)
            <li class="grid grid-cols-1 items-center gap-x-8 gap-y-1 px-1 py-4 sm:grid-cols-[11rem_1fr_auto]">
                <span class="text-white/70"><x-date-value :date="$match->match_date" /></span>

                <span>
                    <span class="font-display text-lg font-semibold tracking-tight">
                        <span class="{{ $match->sides()[0]['team']->textClasses() }}">{{ $match->sides()[0]['team']->value }}</span>
                        <span class="tabular-nums">{{ $match->sides()[0]['goals'] }} &ndash; {{ $match->sides()[1]['goals'] }}</span>
                        <span class="{{ $match->sides()[1]['team']->textClasses() }}">{{ $match->sides()[1]['team']->value }}</span>
                    </span>
                    <span class="mt-1 block text-sm text-white/60">
                        {{ $match->season?->name ?? 'No Season' }} &middot; <span class="tabular-nums">{{ $match->players_count }} players</span>
                        @if($match->playerOfTheMatch)
                            &middot; Player of the Match <span class="font-semibold text-brand">{{ $match->playerOfTheMatch->forename }} {{ $match->playerOfTheMatch->surname }}</span>
                        @endif
                    </span>
                </span>

                <a href="{{ route('admin.matches.edit', $match) }}" class="font-semibold text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand sm:text-right">Edit match</a>
            </li>
        @endforeach
    </ul>
@else
    <div class="border-y border-white/10 py-12">
        <p class="text-lg font-semibold">No matches found</p>
        <p class="mt-1 text-white/60">Try adjusting your season filter or add a match.</p>
    </div>
@endif
@endsection

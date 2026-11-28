@extends('layout')

@section('title', 'Match History')

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6">
    <x-page-heading title="Match History">
        <x-slot:controls>
            <form method="GET" action="{{ route('matches.index') }}" class="flex items-center gap-3">
                <label for="season_id" class="font-semibold text-white/70">Season</label>
                <x-season-select :seasons="$seasons" :selected="$selectedSeason" />
            </form>
        </x-slot:controls>
    </x-page-heading>

    @if($matches->count() > 0)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($matches as $match)
                <x-result-tile :match="$match" />
            @endforeach
        </div>

        @if($matches->hasPages())
            <div class="mt-10">
                {{ $matches->appends(request()->query())->links() }}
            </div>
        @endif
    @else
        <div class="border-y border-white/10 py-12">
            <p class="text-lg font-semibold">No matches found</p>
            <p class="mt-1 text-white/60">Try adjusting your season filter or check back later</p>
        </div>
    @endif
</div>
@endsection

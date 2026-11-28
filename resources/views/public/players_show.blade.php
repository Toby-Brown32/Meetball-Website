@extends('layout')

@section('title', $player->forename . ' ' . $player->surname)
@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6">
    <a href="{{ route('players.index') }}" class="text-sm font-semibold text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand">&larr; Back to all players</a>

    <span class="mt-5 flex h-14 w-14 items-center justify-center rounded-full bg-brand font-display text-xl font-extrabold text-ink" aria-hidden="true">{{ strtoupper(substr($player->forename, 0, 1)) }}{{ strtoupper(substr($player->surname, 0, 1)) }}</span>

    <x-page-heading :title="$player->forename . ' ' . $player->surname" class="mt-4">
        <x-slot:controls>
            <form method="GET" action="" class="flex flex-wrap items-end gap-x-6 gap-y-3">
                <div class="flex flex-col gap-1">
                    <label for="season_id" class="text-sm font-semibold text-white/70">Season</label>
                    <x-season-select :seasons="$seasons" :selected="$seasonId" />
                </div>

                <div class="flex flex-col gap-1">
                    <label for="comparePlayer" class="text-sm font-semibold text-white/70">Compare</label>
                    <x-dropdown name="comparePlayer" :items="$playerItems" :selected="request('comparePlayer')" :placeholder="'Compare player'" width="w-full sm:w-56" showScrollbar="true" />
                </div>

                <input type="hidden" name="id" value="{{ $player->id }}" />
            </form>
        </x-slot:controls>
    </x-page-heading>

    <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[1fr_1.45fr_1fr]">
        <div class="grid grid-cols-4 gap-x-3 gap-y-5 lg:grid-cols-2 lg:gap-x-6 lg:gap-y-6">
            @foreach($firstHalf as $i => $stat)
                <x-stat-card :label="$stat['label']" :value="$stat['value']" :delay="0" compactOnMobile />
            @endforeach
        </div>

        <div class="w-full border-t border-white/15 pt-3">
            <div class="relative h-80 w-full sm:h-[26rem]">
                <canvas id="playerComparisonChart" class="absolute inset-0 h-full w-full"></canvas>
            </div>

            <ul class="mt-2 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm font-semibold">
                <li class="flex items-center gap-2"><x-team-tag team="Salmons" variant="dot" class="h-2.5 w-2.5 rounded-full" />{{ $player->forename }} {{ $player->surname }}</li>
                @if(isset($compareStatList))
                    <li class="flex items-center gap-2"><x-team-tag team="Les Bleus" variant="dot" class="h-2.5 w-2.5 rounded-full" />{{ $comparePlayer->forename ?? '' }} {{ $comparePlayer->surname ?? '' }}</li>
                @endif
            </ul>
        </div>

        <div class="grid grid-cols-4 gap-x-3 gap-y-5 lg:grid-cols-2 lg:gap-x-6 lg:gap-y-6">
            @foreach($secondHalf as $i => $stat)
                <x-stat-card :label="$stat['label']" :value="$stat['value']" :delay="0" compactOnMobile />
            @endforeach
        </div>
    </div>

    @vite(['resources/js/playerChart.js'])
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.renderPlayerComparisonChart) {
                const ctx = document.getElementById('playerComparisonChart').getContext('2d');
                const labels = @json(array_column($radarStats, 'label'));
                const playerData = @json(array_column($radarStats, 'value'));
                const playerRaw = @json(array_column($radarStats, 'raw'));
                const datasets = [
                    {
                        label: '{{ $player->forename }} {{ $player->surname }}',
                        data: playerData,
                        rawData: playerRaw
                    }
                ];
                @if(isset($compareStatList))
                    const compareData = @json(array_column($compareStatList, 'value'));
                    const compareRaw = @json(array_column($compareStatList, 'raw'));
                    datasets.push({
                        label: '{{ $comparePlayer->forename ?? '' }} {{ $comparePlayer->surname ?? '' }}',
                        data: compareData,
                        rawData: compareRaw
                    });
                @endif
                window.renderPlayerComparisonChart(ctx, labels, datasets);
            }
        });
    </script>
</div>
@endsection

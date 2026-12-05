@extends('admin_layout')

@section('title', 'Admin Weekly Draw')

@push('scripts')
    @vite('resources/js/weeklyDraw.js')
@endpush

@section('content')
<x-flash />

<x-page-heading title="Weekly Draw" />
@if($game)
	<form method="POST" action="{{ route('admin.weekly_draw.date') }}" class="-mt-4 mb-6 text-white/70 md:-mt-6">
		@csrf
		@method('PUT')
		<x-editable-date name="game_on" :date="$gameDate">
			<button type="submit" class="rounded-full bg-brand px-4 py-1 text-sm font-semibold text-[#50482D] hover:bg-[#50482D] hover:text-brand">Save date</button>
		</x-editable-date>
	</form>
@else
	<p class="-mt-4 mb-6 text-white/70 md:-mt-6"><x-editable-date name="game_on" :date="$gameDate" form="draw-form" /></p>
@endif
@error('game_on')
	<p class="-mt-4 mb-6 text-sm text-red-300">{{ $message }}</p>
@enderror

<details class="mb-8 rounded-lg bg-white/10 p-4" @if(! $teams) open @endif>
	<summary class="cursor-pointer font-semibold">{{ $teams ? 'Redraw the teams' : 'Select players' }}</summary>
	<form id="draw-form" method="POST" action="{{ route('admin.weekly_draw') }}" class="mt-4">
		@csrf
		<div class="mb-4">
			<label class="mb-2 block font-semibold">Select Players:</label>
			<div class="columns-2 gap-2 md:columns-3">
				@foreach($players as $player)
					<label class="flex break-inside-avoid items-center space-x-2 py-1">
						<input type="checkbox" name="players[]" value="{{ $player->id }}" {{ in_array($player->id, old('players', $selected ?? [])) ? 'checked' : '' }}>
						<span>{{ $player->forename }} {{ $player->surname }}</span>
					</label>
				@endforeach
			</div>
		</div>
		<div class="flex flex-wrap gap-3">
			<x-button :x-on:click="$teams ? 'if (! confirm(\'This replaces the saved teams. Continue?\')) $event.preventDefault()' : ''">Draw Teams</x-button>
			@if($teams)
				<x-button variant="secondary" name="redraw" value="1" x-on:click="if (! confirm('This replaces the saved teams. Continue?')) $event.preventDefault()">Redraw Teams</x-button>
			@endif
		</div>
	</form>
</details>

@if($teams)
	<div x-data="draftBoard({ url: @js(route('admin.weekly_draw.lineup')), csrf: @js(csrf_token()), output: @js($weeklyDrawOutput) })" class="space-y-6">
		<div class="flex items-center justify-between gap-3">
			<p class="text-sm text-white/70">Drag players between the lists. Changes save automatically.</p>
			<span class="text-sm text-white/70" x-text="status">Saved</span>
		</div>

		<div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
			<x-draft-column zone="salmons" label="Salmons" :players="$teams['A']['players']" />
			<x-draft-column zone="lemons" label="Lemons" :players="$teams['B']['players']" />
			<x-draft-column zone="reserves" label="Reserves (Drawn Order)" :players="$teams['reserves']" />
			<x-draft-column zone="out" label="Out of the lineup" :players="$outPlayers" :searchable="true" />
		</div>

		<div class="rounded-xl border border-gray-700 bg-gray-900/60 p-4">
			<div class="mb-3 flex items-center justify-between gap-3">
				<h3 class="text-xl font-semibold">Copy/Paste Output</h3>
				<x-button variant="secondary" type="button" x-on:click="copy()" x-text="copied ? 'Copied' : 'Copy'">Copy</x-button>
			</div>
			<pre id="weekly-draw-output" class="whitespace-pre-wrap text-sm leading-6 text-gray-100" x-text="output">{{ $weeklyDrawOutput }}</pre>
		</div>
	</div>

	<form method="POST" action="{{ route('admin.weekly_draw.finalise') }}" class="mt-6 rounded-lg bg-white/10 p-4" x-on:submit="if (! confirm('Save this lineup as the match? Anyone in Reserves will count a missed game.')) $event.preventDefault()">
		@csrf
		<h3 class="mb-1 text-xl font-semibold">After the game</h3>
		<p class="mb-3 text-sm text-white/70">Saves the lineup above as the match, then opens it so you can enter the score, goals and assists. Anyone left in "Out of the lineup" is not recorded.</p>
		<div class="flex flex-wrap items-end gap-3">
			<div class="w-48">
				<x-form-select name="season_id" label="Season" required>
					@foreach($seasons as $season)
						<option value="{{ $season->id }}" {{ (int) old('season_id', $finaliseSeasonId) === $season->id ? 'selected' : '' }}>{{ $season->name }}</option>
					@endforeach
				</x-form-select>
			</div>
			<x-button>Game played: save lineup and enter stats</x-button>
		</div>
	</form>
@endif
@endsection

@section('footer')
@endsection

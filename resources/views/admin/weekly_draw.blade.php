@extends('admin_layout')

@section('title', 'Admin Weekly Draw')

@push('scripts')
    @vite('resources/js/weeklyDraw.js')
@endpush

@section('content')
@if(session('success'))
	<div class="mb-4 rounded border border-green-400 bg-green-100 px-4 py-3 text-green-700">
		{{ session('success') }}
	</div>
@endif
@if(session('error'))
	<div class="mb-4 rounded border border-red-400 bg-red-100 px-4 py-3 text-red-700">
		{{ session('error') }}
	</div>
@endif

<div class="mb-4">
	<h2 class="text-2xl font-bold">Weekly Draw</h2>
	<p class="text-white/70"><x-date-value :date="$nextGameDate" style="weekday-long-month" /></p>
</div>

<details class="mb-8 rounded-lg bg-white/10 p-4" @if(! $teams) open @endif>
	<summary class="cursor-pointer font-semibold">{{ $teams ? 'Redraw the teams' : 'Select players' }}</summary>
	<form method="POST" action="{{ route('admin.weekly_draw') }}" class="mt-4">
		@csrf
		<div class="mb-4">
			<label class="mb-2 block font-semibold">Select Players:</label>
			<div class="grid grid-cols-2 gap-2 md:grid-cols-3">
				@foreach($players as $player)
					<label class="flex items-center space-x-2">
						<input type="checkbox" name="players[]" value="{{ $player->id }}" {{ in_array($player->id, old('players', $selected ?? [])) ? 'checked' : '' }}>
						<span>{{ $player->forename }} {{ $player->surname }}</span>
					</label>
				@endforeach
			</div>
		</div>
		<button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white" @if($teams) x-on:click="if (! confirm('This replaces the saved teams. Continue?')) $event.preventDefault()" @endif>Draw Teams</button>
		@if($teams)
			<button type="submit" name="redraw" value="1" class="ml-2 rounded bg-yellow-600 px-4 py-2 text-white" x-on:click="if (! confirm('This replaces the saved teams. Continue?')) $event.preventDefault()">Redraw Teams</button>
		@endif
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
				<button type="button" x-on:click="copy()" x-text="copied ? 'Copied' : 'Copy'" class="rounded bg-yellow-500 px-4 py-2 text-black hover:bg-yellow-600">Copy</button>
			</div>
			<pre id="weekly-draw-output" class="whitespace-pre-wrap text-sm leading-6 text-gray-100" x-text="output">{{ $weeklyDrawOutput }}</pre>
		</div>
	</div>

	<form method="POST" action="{{ route('admin.weekly_draw.finalise') }}" class="mt-6 rounded-lg bg-white/10 p-4" x-on:submit="if (! confirm('Save this lineup as the match? Anyone in Reserves will count a missed game.')) $event.preventDefault()">
		@csrf
		<h3 class="mb-1 text-xl font-semibold">After the game</h3>
		<p class="mb-3 text-sm text-white/70">Saves the lineup above as the match, then opens it so you can enter the score, goals and assists. Anyone left in "Out of the lineup" is not recorded.</p>
		<div class="flex flex-wrap items-end gap-3">
			<div>
				<label for="finalise_season_id" class="mb-1 block text-sm font-medium">Season</label>
				<select name="season_id" id="finalise_season_id" class="rounded-md border border-gray-700 bg-gray-800 px-3 py-2 text-white" required>
					@foreach($seasons as $season)
						<option value="{{ $season->id }}" {{ (int) old('season_id', $finaliseSeasonId) === $season->id ? 'selected' : '' }}>{{ $season->name }}</option>
					@endforeach
				</select>
			</div>
			<button type="submit" class="rounded bg-green-600 px-4 py-2 font-semibold text-white hover:bg-green-700">Game played: save lineup and enter stats</button>
		</div>
		@error('season_id')
			<p class="mt-2 text-sm text-red-400">{{ $message }}</p>
		@enderror
	</form>
@endif
@endsection

@section('footer')
@endsection

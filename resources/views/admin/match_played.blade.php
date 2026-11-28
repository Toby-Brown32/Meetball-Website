@extends('admin_layout')

@section('title', 'Admin Match Played')

@section('content')
    <x-flash />

    <x-page-heading title="Add New Match" />

    <form method="POST" action="{{ route('admin.match_played.store') }}" class="max-w-xl space-y-5">
        @csrf

        <x-form-select name="season_id" label="Season" required>
            <option value="">Select Season</option>
            @foreach($seasons as $season)
                <option value="{{ $season->id }}" {{ old('season_id') == $season->id ? 'selected' : '' }}>{{ $season->name }}</option>
            @endforeach
        </x-form-select>

        <x-form-field name="match_date" label="Match Date" type="date" required />

        <div class="grid grid-cols-2 gap-5">
            <x-form-field name="salmon_goals" label="Salmon Goals" type="number" :min="0" />
            <x-form-field name="bleu_goals" label="Bleu Goals" type="number" :min="0" />
            <x-form-field name="lemon_goals" label="Lemon Goals" type="number" :min="0" />
            <x-form-field name="green_goals" label="Green Goals" type="number" :min="0" />
        </div>

        <x-form-select name="player_of_match_id" label="Player of the Match">
            <option value="">Select Player</option>
            @foreach($players as $player)
                <option value="{{ $player->id }}" {{ old('player_of_match_id') == $player->id ? 'selected' : '' }}>{{ $player->forename }} {{ $player->surname }} {{ $player->nickname ? '(' . $player->nickname . ')' : '' }}</option>
            @endforeach
        </x-form-select>

        <x-button>Add Match</x-button>
    </form>
@endsection

@section('footer')
@endsection

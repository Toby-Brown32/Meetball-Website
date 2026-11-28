@extends('admin_layout')

@section('title', 'Admin Add Player')

@section('content')
    <x-flash />

    <a href="{{ route('admin.players.index') }}" class="text-sm font-semibold text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand">&larr; Back to Players</a>

    <x-page-heading title="Add New Player" class="mt-4" />

    <form method="POST" action="{{ route('admin.players.store') }}" class="max-w-xl space-y-5">
        @csrf

        <div class="grid grid-cols-2 gap-5">
            <x-form-field name="forename" label="Forename" required />
            <x-form-field name="surname" label="Surname" required />
        </div>

        <x-form-field name="nickname" label="Nickname" />

        <div class="grid grid-cols-2 gap-5">
            <x-form-select name="player_level" label="Player Level" required>
                @for($i = 1; $i <= 8; $i++)
                    <option value="{{ $i }}" {{ old('player_level', '1') == (string) $i ? 'selected' : '' }}>{{ $i }}</option>
                @endfor
            </x-form-select>

            <x-form-field name="missed_games" label="Missed Games" type="number" :min="0" :value="0" />
        </div>

        <x-button>Add Player</x-button>
    </form>
@endsection

@section('footer')
@endsection

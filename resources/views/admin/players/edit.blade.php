@extends('admin_layout')

@section('title', 'Admin Edit Player')

@section('content')
    <x-flash />

    <a href="{{ route('admin.players.index') }}" class="text-sm font-semibold text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand">&larr; Back to Players</a>

    <x-page-heading title="Edit Player" class="mt-4" />

    <form method="POST" action="{{ route('admin.players.update', $player) }}" class="max-w-xl space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-2 gap-5">
            <x-form-field name="forename" label="Forename" :value="$player->forename" required />
            <x-form-field name="surname" label="Surname" :value="$player->surname" required />
        </div>

        <x-form-field name="nickname" label="Nickname" :value="$player->nickname" />

        <div class="grid grid-cols-2 gap-5">
            <x-form-select name="player_level" label="Player Level" required>
                @for($i = 1; $i <= 8; $i++)
                    <option value="{{ $i }}" {{ old('player_level', (string) $player->player_level) == (string) $i ? 'selected' : '' }}>{{ $i }}</option>
                @endfor
            </x-form-select>

            <x-form-field name="missed_games" label="Missed Games" type="number" :min="0" :value="$player->missed_games" />
        </div>

        <x-button>Save Changes</x-button>
    </form>

    <form method="POST" action="{{ route('admin.players.destroy', $player) }}" class="mt-10 max-w-xl border-t border-white/10 pt-6" onsubmit="return confirm('Delete this player?');">
        @csrf
        @method('DELETE')
        <x-button variant="danger">Delete player</x-button>
    </form>
@endsection

@section('footer')
@endsection

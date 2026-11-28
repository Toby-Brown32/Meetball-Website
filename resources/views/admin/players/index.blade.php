@extends('admin_layout')

@section('title', 'Admin Players')

@section('content')
    <x-flash />

    <x-page-heading title="Players">
        <x-slot:controls>
            <form method="POST" action="{{ route('admin.players.reset_missed') }}" onsubmit="return confirm('Reset missed games for all players to 0?');">
                @csrf
                <x-button variant="danger">Reset Missed Games</x-button>
            </form>
            <x-button :href="route('admin.players.create')">Add Player</x-button>
        </x-slot:controls>
    </x-page-heading>

    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="border-b-2 border-white/20 text-xs font-semibold uppercase tracking-wide text-white/60">
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Nickname</th>
                    <th class="px-4 py-3">Level</th>
                    <th class="px-4 py-3">Missed</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($players as $player)
                    <tr class="border-b border-white/10 transition-colors hover:bg-white/5">
                        <td class="px-4 py-3 font-medium">{{ $player->forename }} {{ $player->surname }}</td>
                        <td class="px-4 py-3 text-white/70">{{ $player->nickname ?? '—' }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $player->player_level }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $player->missed_games ?? 0 }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                <a href="{{ route('admin.players.edit', $player) }}" class="font-semibold text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand">Edit</a>
                                <form method="POST" action="{{ route('admin.players.destroy', $player) }}" onsubmit="return confirm('Delete this player?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-team-salmons underline decoration-team-salmons/40 underline-offset-4 hover:decoration-team-salmons">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-8 text-center text-white/70" colspan="5">No players found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

@section('footer')
@endsection

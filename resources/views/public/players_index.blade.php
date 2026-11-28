@extends('layout')

@section('title', 'All Players')
@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6" x-data="{ search: '' }">
    <x-page-heading title="All Players">
        <x-slot:controls>
            <input type="search" x-model="search" placeholder="Find a player" aria-label="Find a player" class="w-full rounded-full border border-white/25 bg-white/5 px-5 py-2.5 text-white placeholder-white/40 focus:border-brand focus:ring-2 focus:ring-brand sm:w-64">
        </x-slot:controls>
    </x-page-heading>

    <ul class="grid grid-cols-3 gap-x-3 gap-y-8 sm:grid-cols-5 md:grid-cols-7 lg:grid-cols-9">
        @foreach($players as $index => $player)
            <li x-show="@js(strtolower($player->forename.' '.$player->surname)).includes(search.trim().toLowerCase())">
                <a href="{{ route('players.show', $player->id) }}" class="group flex flex-col items-center gap-2 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full font-display text-lg font-extrabold transition-transform group-hover:-translate-y-1 sm:h-16 sm:w-16 sm:text-xl {{ \App\Enums\TeamsEnum::cycle($index)->fillClasses() }}">{{ strtoupper(substr($player->forename, 0, 1)) }}{{ strtoupper(substr($player->surname, 0, 1)) }}</span>
                    <span class="w-full text-balance text-sm font-medium leading-tight group-hover:text-brand">{{ $player->forename }} {{ $player->surname }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</div>
@endsection

<section class="flex flex-col rounded-lg bg-white/10 p-3">
    <header class="mb-2 flex items-baseline justify-between gap-2">
        <h3 class="text-lg font-semibold">{{ $label }}</h3>
        <span class="text-sm text-white/70" x-text="summary('{{ $zone }}')"></span>
    </header>
    @if($searchable)
        <input type="search" placeholder="Search players" x-on:input="filterOut($event.target.value)" class="mb-2 w-full rounded border border-white/20 bg-gray-900 px-3 py-2 text-sm text-white placeholder-white/40">
    @endif
    <ul data-zone="{{ $zone }}" class="min-h-20 flex-1 space-y-2 rounded-lg border border-dashed border-white/20 p-2 {{ $listClass }}">
        @foreach($players as $player)
            <x-draft-player :player="$player" />
        @endforeach
    </ul>
</section>

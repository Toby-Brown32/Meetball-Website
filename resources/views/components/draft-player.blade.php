<li data-player-id="{{ $player->id }}" data-level="{{ $player->player_level }}" data-search="{{ $searchText }}" class="flex cursor-grab items-center justify-between gap-2 rounded-lg border border-gray-300 bg-gray-200 px-3 py-2 text-sm text-gray-900 shadow-sm active:cursor-grabbing">
    <span class="min-w-0">
        <span class="block truncate font-medium">{{ $name }}</span>
        @if($reasons() !== [])
            <span class="block text-xs font-medium opacity-70">({{ implode(', ', $reasons()) }})</span>
        @endif
    </span>
    <span class="shrink-0 rounded bg-black/10 px-2 py-0.5 text-xs font-semibold" title="Games missed as a reserve">{{ $player->missed_games ?? 0 }} missed</span>
</li>

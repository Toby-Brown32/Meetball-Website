<div class="overflow-hidden rounded-2xl ring-1 ring-white/20">
    <x-team-bar class="w-full rounded-none" />

    <div class="overflow-x-auto px-1 sm:px-3">
        <table class="w-full table-fixed text-[13px] text-white sm:text-base {{ $tableClass }}">
            <thead class="{{ $theadClass }}">
                <tr>
                    @foreach($columns as $col)
                        <th class="px-2 py-3 text-{{ $col['align'] ?? 'left' }} {{ $col['class'] ?? '' }} {{ $visibilityClass($col) }} border-b-2 border-white/20 text-[11px] font-semibold uppercase tracking-wide whitespace-normal break-words text-white/60 sm:px-4 sm:text-xs">
                            {{ $col['label'] }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="{{ $tbodyClass }}">
                @foreach($rows as $i => $row)
                    <tr class="{{ $highlightFirst && $i === 0 ? 'bg-brand/10' : ($striped && $i % 2 === 1 ? 'bg-white/[0.03]' : '') }} border-b border-white/10 transition-colors last:border-b-0 hover:bg-white/10 {{ $rowClass }}">
                        @foreach($columns as $col)
                            <td class="px-2 py-3 text-{{ $col['align'] ?? 'left' }} {{ $col['cellClass'] ?? $cellClass }} {{ $visibilityClass($col) }} align-middle whitespace-normal break-words tabular-nums sm:px-4">
                                @if(isset($col['render']) && is_callable($col['render']))
                                    {!! $col['render']($row, $i) !!}
                                @else
                                    {{ is_array($row) ? ($row[$col['key']] ?? '') : ($row->{$col['key']} ?? '') }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Dropdown extends Component
{
    /** @var array<int, array{value: string|int, label: string, action?: string}> */
    public array $items;

    public string|int $selectedRaw;

    public string $selectedName;

    public bool $autosubmit;

    public bool $showAll;

    public bool $showScrollbar;

    /**
     * @param  string  $name  The hidden input name.
     * @param  iterable<int|string, array{value: string|int, label: string, action?: string}>  $items
     * @param  string|int|null  $selected  The value that is currently chosen.
     * @param  bool|string  $autosubmit  Submit the surrounding form when an item is picked.
     * @param  bool|string  $showAll  Show every item without a scrolling list.
     * @param  bool|string  $showScrollbar  Show the styled scrollbar instead of hiding it.
     */
    public function __construct(
        public string $name = '',
        iterable $items = [],
        string|int|null $selected = null,
        public string $placeholder = 'Select',
        public string $width = 'w-48',
        bool|string $autosubmit = true,
        public string $buttonClass = 'border border-white/25 bg-white/5 text-white rounded-full px-4 py-2 flex items-center justify-between gap-3 hover:border-white/50',
        bool|string $showAll = false,
        bool|string $showScrollbar = false,
    ) {
        $this->items = collect($items)->values()->all();
        $this->selectedRaw = $selected ?? '';
        $found = collect($this->items)->firstWhere('value', (string) $this->selectedRaw);
        $this->selectedName = $found['label'] ?? $placeholder;
        $this->autosubmit = filter_var($autosubmit, FILTER_VALIDATE_BOOLEAN);
        $this->showAll = filter_var($showAll, FILTER_VALIDATE_BOOLEAN);
        $this->showScrollbar = filter_var($showScrollbar, FILTER_VALIDATE_BOOLEAN);
    }

    public function render(): View
    {
        return view('components.dropdown');
    }
}

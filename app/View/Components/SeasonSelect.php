<?php

namespace App\View\Components;

use App\Models\Season;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class SeasonSelect extends Component
{
    /** @var list<array{value: string, label: string}> */
    public array $items;

    /**
     * @param  Collection<int, Season>  $seasons  The seasons to offer, in display order.
     * @param  string|int|null  $selected  A season id, or 'all'.
     * @param  string  $width  Tailwind width class for the button.
     */
    public function __construct(
        Collection $seasons,
        public string|int|null $selected = 'all',
        public string $width = 'w-48',
    ) {
        $this->items = [['value' => 'all', 'label' => 'All Seasons']];

        foreach ($seasons as $season) {
            $this->items[] = ['value' => (string) $season->id, 'label' => $season->name];
        }
    }

    public function render(): View
    {
        return view('components.season-select');
    }
}

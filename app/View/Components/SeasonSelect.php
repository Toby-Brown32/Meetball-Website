<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class SeasonSelect extends Component
{
    /**
     * @param  Collection<int, \App\Models\Season>  $seasons  The seasons to choose from.
     * @param  string|int|null  $selected  The selected season id, or "all".
     */
    public function __construct(public Collection $seasons, public string|int|null $selected = null) {}

    public function render(): View
    {
        return view('components.season-select');
    }
}

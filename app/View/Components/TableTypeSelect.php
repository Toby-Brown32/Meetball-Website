<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class TableTypeSelect extends Component
{
    /** @var list<array{value: string, label: string}> */
    public array $items = [
        ['value' => 'teams', 'label' => 'Teams'],
        ['value' => 'players', 'label' => 'Players'],
    ];

    /**
     * @param  string  $selected  Either 'teams' or 'players'.
     * @param  string  $width  Tailwind width class for the button.
     */
    public function __construct(public string $selected = 'teams', public string $width = 'w-40') {}

    public function render(): View
    {
        return view('components.table-type-select');
    }
}

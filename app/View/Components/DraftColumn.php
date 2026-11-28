<?php

namespace App\View\Components;

use App\Models\Player;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class DraftColumn extends Component
{
    public string $listClass;

    /**
     * @param  Collection<int, Player>  $players
     */
    public function __construct(
        public string $zone,
        public string $label,
        public Collection $players,
        public bool $searchable = false,
    ) {
        $this->listClass = match ($zone) {
            'salmons' => '[&>li]:border-rose-300 [&>li]:bg-rose-400 [&>li]:text-rose-950',
            'lemons' => '[&>li]:border-yellow-200 [&>li]:bg-yellow-300 [&>li]:text-yellow-950',
            'reserves' => '[&>li]:border-sky-300 [&>li]:bg-sky-400 [&>li]:text-sky-950',
            default => 'max-h-96 overflow-y-auto',
        };
    }

    public function render(): View
    {
        return view('components.draft-column');
    }
}

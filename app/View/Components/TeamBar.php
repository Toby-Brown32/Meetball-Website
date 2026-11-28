<?php

namespace App\View\Components;

use App\Enums\TeamsEnum;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class TeamBar extends Component
{
    /** @var list<TeamsEnum> */
    public array $teams;

    public function __construct()
    {
        $this->teams = array_map(fn (int $position) => TeamsEnum::cycle($position), [0, 1, 2, 3]);
    }

    public function render(): View
    {
        return view('components.team-bar');
    }
}

<?php

namespace App\View\Components;

use App\Models\Player;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class DraftPlayer extends Component
{
    public string $name;

    public string $searchText;

    public function __construct(public Player $player)
    {
        $this->name = trim($player->forename.' '.$player->surname);
        $this->searchText = mb_strtolower(trim($this->name.' '.$player->nickname));
    }

    /**
     * @return list<string>
     */
    public function reasons(): array
    {
        return array_values($this->player->guaranteed_reasons ?? []);
    }

    public function render(): View
    {
        return view('components.draft-player');
    }
}

<?php

namespace App\Actions\Player;

use App\Actions\BaseAction;
use App\Models\Player;

class DeletePlayerAction extends BaseAction
{
    public function handle(Player $player): void
    {
        $player->delete();
    }
}

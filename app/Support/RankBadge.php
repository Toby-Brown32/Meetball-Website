<?php

namespace App\Support;

use App\Enums\TeamsEnum;

class RankBadge
{
    /**
     * @param  int  $position  Zero-based row position; the badge shows it from one and cycles through the team colours.
     */
    public static function html(int $position): string
    {
        $border = TeamsEnum::cycle($position)->borderClasses();

        return '<span class="inline-flex h-8 w-8 items-center justify-center rounded-full border-2 text-sm font-bold text-white '.$border.'">'.($position + 1).'</span>';
    }
}

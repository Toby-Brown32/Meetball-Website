<?php

namespace App\Services\Stats;

use App\Models\FootballMatch;

class LastResultService
{
    public function latest(): ?FootballMatch
    {
        return FootballMatch::query()
            ->whereNotNull('salmon_goals')
            ->orderByDesc('match_date')
            ->orderByDesc('id')
            ->first();
    }
}

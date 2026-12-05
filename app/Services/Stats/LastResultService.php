<?php

namespace App\Services\Stats;

use App\Models\FootballMatch;
use Illuminate\Database\Eloquent\Builder;

class LastResultService
{
    public function latest(): ?FootballMatch
    {
        return FootballMatch::query()
            ->where(function (Builder $query): void {
                $query->whereNotNull('salmon_goals')
                    ->orWhereNotNull('lemon_goals')
                    ->orWhereNotNull('bleu_goals')
                    ->orWhereNotNull('green_goals');
            })
            ->orderByDesc('match_date')
            ->orderByDesc('id')
            ->first();
    }
}

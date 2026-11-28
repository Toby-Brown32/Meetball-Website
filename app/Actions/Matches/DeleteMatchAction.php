<?php

namespace App\Actions\Matches;

use App\Actions\BaseAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use Illuminate\Support\Facades\DB;
use Throwable;

class DeleteMatchAction extends BaseAction
{
    /**
     * @throws Throwable
     */
    public function handle(FootballMatch $match): void
    {
        DB::beginTransaction();

        try {
            MatchPlayer::query()->where('match_id', $match->id)->delete();
            $match->delete();

            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }
    }
}

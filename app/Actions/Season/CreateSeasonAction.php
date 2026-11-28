<?php

namespace App\Actions\Season;

use App\Actions\BaseAction;
use App\Models\Season;

class CreateSeasonAction extends BaseAction
{
    public function handle(string $name, string $startDate, string $endDate): Season
    {
        $season = new Season;
        $season->name = $name;
        $season->start_date = $startDate;
        $season->end_date = $endDate;
        $season->save();

        return $season;
    }
}

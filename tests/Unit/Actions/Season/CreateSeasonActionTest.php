<?php

namespace Tests\Unit\Actions\Season;

use App\Actions\Season\CreateSeasonAction;
use App\Models\Season;
use Tests\TestCase;

class CreateSeasonActionTest extends TestCase
{
    public function test_it_saves_the_season_with_its_name_and_dates(): void
    {
        $season = CreateSeasonAction::run(name: 'Spring 2026', startDate: '2026-03-01', endDate: '2026-06-01');

        $saved = Season::sole();
        $this->assertTrue($saved->is($season));
        $this->assertSame('Spring 2026', $saved->name);
        $this->assertSame(['2026-03-01', '2026-06-01'], [substr((string) $saved->start_date, 0, 10), substr((string) $saved->end_date, 0, 10)]);
    }
}

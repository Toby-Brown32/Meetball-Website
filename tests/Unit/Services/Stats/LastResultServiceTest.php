<?php

namespace Tests\Unit\Services\Stats;

use App\Models\FootballMatch;
use App\Services\Stats\LastResultService;
use Tests\TestCase;

class LastResultServiceTest extends TestCase
{
    private function service(): LastResultService
    {
        return app(LastResultService::class);
    }

    public function test_it_returns_nothing_when_no_match_has_a_score(): void
    {
        FootballMatch::factory()->create(['salmon_goals' => null, 'lemon_goals' => null, 'bleu_goals' => null, 'green_goals' => null]);

        $this->assertNull($this->service()->latest());
    }

    public function test_it_picks_the_most_recent_scored_match(): void
    {
        FootballMatch::factory()->create(['match_date' => '2026-01-01', 'salmon_goals' => 1, 'lemon_goals' => 0, 'bleu_goals' => null, 'green_goals' => null]);
        $latest = FootballMatch::factory()->create(['match_date' => '2026-01-08', 'salmon_goals' => 4, 'lemon_goals' => 2, 'bleu_goals' => null, 'green_goals' => null]);
        FootballMatch::factory()->create(['match_date' => '2026-01-15', 'salmon_goals' => null, 'lemon_goals' => null, 'bleu_goals' => null, 'green_goals' => null]);

        $this->assertTrue($this->service()->latest()->is($latest));
    }

    public function test_it_picks_a_scored_match_salmons_did_not_play_in(): void
    {
        FootballMatch::factory()->create(['match_date' => '2026-01-01', 'salmon_goals' => 1, 'lemon_goals' => 0, 'bleu_goals' => null, 'green_goals' => null]);
        $latest = FootballMatch::factory()->create(['match_date' => '2026-01-08', 'salmon_goals' => null, 'lemon_goals' => 10, 'bleu_goals' => 4, 'green_goals' => null]);

        $this->assertTrue($this->service()->latest()->is($latest));
    }

    public function test_it_breaks_a_tie_on_date_with_the_newest_record(): void
    {
        FootballMatch::factory()->create(['match_date' => '2026-01-08', 'salmon_goals' => 1, 'lemon_goals' => 0, 'bleu_goals' => null, 'green_goals' => null]);
        $newer = FootballMatch::factory()->create(['match_date' => '2026-01-08', 'salmon_goals' => 2, 'lemon_goals' => 2, 'bleu_goals' => null, 'green_goals' => null]);

        $this->assertTrue($this->service()->latest()->is($newer));
    }
}

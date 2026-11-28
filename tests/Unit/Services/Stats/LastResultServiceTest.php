<?php

namespace Tests\Unit\Services\Stats;

use App\Enums\TeamsEnum;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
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

        $result = $this->service()->latest();

        $this->assertSame($latest->id, $result['match']->id);
        $this->assertSame([TeamsEnum::SALMONS, TeamsEnum::LEMONS], [$result['sides'][0]['team'], $result['sides'][1]['team']]);
        $this->assertSame([4, 2], [$result['sides'][0]['goals'], $result['sides'][1]['goals']]);
    }

    public function test_the_opponent_is_whichever_team_recorded_a_score(): void
    {
        FootballMatch::factory()->create(['match_date' => '2026-01-01', 'salmon_goals' => 1, 'green_goals' => 3, 'lemon_goals' => null, 'bleu_goals' => null]);
        $this->assertSame([TeamsEnum::GREENS, 3], [$this->service()->latest()['sides'][1]['team'], $this->service()->latest()['sides'][1]['goals']]);

        FootballMatch::factory()->create(['match_date' => '2026-01-08', 'salmon_goals' => 1, 'bleu_goals' => 5, 'lemon_goals' => null, 'green_goals' => null]);
        $this->assertSame([TeamsEnum::LES_BLEUS, 5], [$this->service()->latest()['sides'][1]['team'], $this->service()->latest()['sides'][1]['goals']]);
    }

    public function test_it_lists_scorers_for_each_side_most_goals_first(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => 3, 'lemon_goals' => 1, 'bleu_goals' => null, 'green_goals' => null]);
        $one = Player::factory()->create(['forename' => 'Ann', 'surname' => 'One']);
        $two = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Two']);
        $other = Player::factory()->create(['forename' => 'Cat', 'surname' => 'Three']);
        $nobody = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($match->season)->for($one, 'player')->create(['team' => 'Salmons', 'goals' => 1]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($match->season)->for($two, 'player')->create(['team' => 'Salmons', 'goals' => 2]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($match->season)->for($other, 'player')->create(['team' => 'Lemons', 'goals' => 1]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($match->season)->for($nobody, 'player')->create(['team' => 'Lemons', 'goals' => 0]);

        $result = $this->service()->latest();

        $this->assertSame([['name' => 'Bob Two', 'goals' => 2], ['name' => 'Ann One', 'goals' => 1]], $result['sides'][0]['scorers']);
        $this->assertSame([['name' => 'Cat Three', 'goals' => 1]], $result['sides'][1]['scorers']);
    }

    public function test_it_names_the_player_of_the_match_when_there_is_one(): void
    {
        $player = Player::factory()->create(['forename' => 'Pat', 'surname' => 'Star']);
        FootballMatch::factory()->create(['match_date' => '2026-01-01', 'salmon_goals' => 1, 'lemon_goals' => 1, 'bleu_goals' => null, 'green_goals' => null, 'player_of_match_id' => $player->id]);

        $this->assertSame('Pat Star', $this->service()->latest()['playerOfMatch']);

        FootballMatch::factory()->create(['match_date' => '2026-01-08', 'salmon_goals' => 1, 'lemon_goals' => 1, 'bleu_goals' => null, 'green_goals' => null, 'player_of_match_id' => null]);

        $this->assertNull($this->service()->latest()['playerOfMatch']);
    }
}

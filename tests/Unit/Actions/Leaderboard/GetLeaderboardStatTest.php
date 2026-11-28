<?php

namespace Tests\Unit\Actions\Leaderboard;

use App\Actions\Leaderboard\GetAssistsLeaderboard;
use App\Actions\Leaderboard\GetGoalDifferenceLeaderboard;
use App\Actions\Leaderboard\GetGoalInvolvementsLeaderboard;
use App\Actions\Leaderboard\GetGoalsLeaderboard;
use App\Actions\Leaderboard\GetLeaderboardStat;
use App\Actions\Leaderboard\GetMatchesPlayedLeaderboard;
use App\Actions\Leaderboard\GetPlayerOfMatchLeaderboard;
use App\Actions\Leaderboard\GetTeamGoalsForLeaderboard;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use InvalidArgumentException;
use Tests\TestCase;

class GetLeaderboardStatTest extends TestCase
{
    public function test_it_delegates_each_stat_to_its_leaderboard_action(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['salmon_goals' => 3, 'bleu_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $striker = Player::factory()->create(['forename' => 'Sam', 'surname' => 'Striker']);
        $playmaker = Player::factory()->create(['forename' => 'Pat', 'surname' => 'Playmaker']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($striker)->create(['team' => 'Salmons', 'goals' => 3, 'assists' => 0, 'player_of_match' => true]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($playmaker)->create(['team' => 'Les Bleus', 'goals' => 0, 'assists' => 2, 'player_of_match' => false]);

        $expected = [
            'goals' => new GetGoalsLeaderboard,
            'assists' => new GetAssistsLeaderboard,
            'goal_involvements' => new GetGoalInvolvementsLeaderboard,
            'goal_difference' => new GetGoalDifferenceLeaderboard,
            'player_of_match' => new GetPlayerOfMatchLeaderboard,
            'team_goals_for' => new GetTeamGoalsForLeaderboard,
            'matches_played' => new GetMatchesPlayedLeaderboard,
        ];

        foreach ($expected as $stat => $action) {
            $this->assertEquals(
                $action($season->id, null),
                (new GetLeaderboardStat)($stat, $season->id),
                "Stat {$stat} was routed to the wrong leaderboard.",
            );
        }
    }

    public function test_it_defaults_to_every_season_with_no_limit(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $firstMatch = FootballMatch::factory()->for($firstSeason)->create();
        $secondMatch = FootballMatch::factory()->for($secondSeason)->create();
        $first = Player::factory()->create();
        $second = Player::factory()->create();
        MatchPlayer::factory()->played()->for($firstMatch, 'match')->for($firstSeason)->for($first)->create(['goals' => 2]);
        MatchPlayer::factory()->played()->for($secondMatch, 'match')->for($secondSeason)->for($second)->create(['goals' => 1]);

        $result = (new GetLeaderboardStat)('goals');

        $this->assertSame([$first->id, $second->id], $result->pluck('id')->all());
    }

    public function test_it_passes_the_season_and_limit_through(): void
    {
        $season = Season::factory()->create();
        $otherSeason = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $otherMatch = FootballMatch::factory()->for($otherSeason)->create();
        $top = Player::factory()->create();
        $runnerUp = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($top)->create(['goals' => 4]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($runnerUp)->create(['goals' => 3]);
        MatchPlayer::factory()->played()->for($otherMatch, 'match')->for($otherSeason)->for($runnerUp)->create(['goals' => 9]);

        $result = (new GetLeaderboardStat)('goals', $season->id, 1);

        $this->assertSame([$top->id], $result->pluck('id')->all());
    }

    public function test_it_throws_for_an_unknown_stat(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown leaderboard stat: not_a_stat');

        (new GetLeaderboardStat)('not_a_stat');
    }
}

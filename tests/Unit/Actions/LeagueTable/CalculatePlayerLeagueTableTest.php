<?php

namespace Tests\Unit\Actions\LeagueTable;

use App\Actions\LeagueTable\CalculatePlayerLeagueTable;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class CalculatePlayerLeagueTableTest extends TestCase
{
    public function test_it_builds_a_row_per_player_with_played_wins_and_points(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $alice = Player::factory()->create(['forename' => 'Alice', 'surname' => 'Smith']);
        $bob = Player::factory()->create(['forename' => 'Bob', 'surname' => 'Jones']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($alice)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bob)->create(['team' => 'Salmons']);

        $result = (new CalculatePlayerLeagueTable)($season->id);

        $this->assertTrue(array_is_list($result));
        $this->assertEquals([
            ['player_id' => $alice->id, 'player' => 'Alice Smith', 'played' => 1, 'wins' => 1, 'points' => 3],
            ['player_id' => $bob->id, 'player' => 'Bob Jones', 'played' => 1, 'wins' => 0, 'points' => 0],
        ], $result);
    }

    public function test_it_gives_each_player_on_a_drawing_team_a_draw_and_a_point(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $bleu = Player::factory()->create();
        $salmon = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bleu)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);

        $rows = collect((new CalculatePlayerLeagueTable)($season->id))->keyBy('player_id');

        foreach ([$bleu, $salmon] as $player) {
            $this->assertSame(1, $rows[$player->id]['played']);
            $this->assertSame(0, $rows[$player->id]['wins']);
            $this->assertSame(1, $rows[$player->id]['draws']);
            $this->assertSame(1, $rows[$player->id]['points']);
        }
    }

    public function test_it_awards_a_draw_only_to_the_tied_leaders_of_a_three_team_match(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 2, 'lemon_goals' => 0, 'green_goals' => null]);
        $bleu = Player::factory()->create();
        $salmon = Player::factory()->create();
        $lemon = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($bleu)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($salmon)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($lemon)->create(['team' => 'Lemons']);

        $rows = collect((new CalculatePlayerLeagueTable)($season->id))->keyBy('player_id');

        $this->assertSame(1, $rows[$bleu->id]['points']);
        $this->assertSame(1, $rows[$salmon->id]['points']);
        $this->assertSame(0, $rows[$lemon->id]['points']);
        $this->assertSame(1, $rows[$lemon->id]['played']);
        $this->assertArrayNotHasKey('draws', $rows[$lemon->id]);
    }

    public function test_it_orders_by_points_then_wins_then_matches_played(): void
    {
        $season = Season::factory()->create();
        $win = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $firstDraw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $secondDraw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $thirdDraw = FootballMatch::factory()->for($season)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $bigWin = FootballMatch::factory()->for($season)->create(['bleu_goals' => 3, 'salmon_goals' => 0, 'lemon_goals' => null, 'green_goals' => null]);
        $oneLoss = Player::factory()->create(['forename' => 'D', 'surname' => 'One']);
        $twoLosses = Player::factory()->create(['forename' => 'E', 'surname' => 'Two']);
        $threeDraws = Player::factory()->create(['forename' => 'B', 'surname' => 'Three']);
        $oneWin = Player::factory()->create(['forename' => 'A', 'surname' => 'Four']);
        $twoWins = Player::factory()->create(['forename' => 'C', 'surname' => 'Five']);
        MatchPlayer::factory()->played()->for($bigWin, 'match')->for($season)->for($oneLoss)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($twoLosses)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($bigWin, 'match')->for($season)->for($twoLosses)->create(['team' => 'Salmons']);
        foreach ([$firstDraw, $secondDraw, $thirdDraw] as $draw) {
            MatchPlayer::factory()->played()->for($draw, 'match')->for($season)->for($threeDraws)->create(['team' => 'Salmons']);
        }
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($oneWin)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($win, 'match')->for($season)->for($twoWins)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($bigWin, 'match')->for($season)->for($twoWins)->create(['team' => 'Les Bleus']);

        $result = (new CalculatePlayerLeagueTable)($season->id);

        $this->assertSame(
            [$twoWins->id, $oneWin->id, $threeDraws->id, $twoLosses->id, $oneLoss->id],
            array_column($result, 'player_id'),
        );
        $this->assertSame([6, 3, 3, 0, 0], array_column($result, 'points'));
        $this->assertSame([2, 1, 0, 0, 0], array_column($result, 'wins'));
        $this->assertSame([2, 1, 3, 2, 1], array_column($result, 'played'));
    }

    public function test_it_lists_but_does_not_count_an_appearance_for_a_team_without_a_recorded_score(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $lemon = Player::factory()->create(['forename' => 'Len', 'surname' => 'Lemon']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($lemon)->create(['team' => 'Lemons']);

        $result = (new CalculatePlayerLeagueTable)($season->id);

        $this->assertEquals([
            ['player_id' => $lemon->id, 'player' => 'Len Lemon', 'played' => 0, 'wins' => 0, 'points' => 0],
        ], $result);
    }

    public function test_it_counts_a_played_match_but_awards_no_result_when_only_one_team_has_a_score(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 3, 'salmon_goals' => null, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);

        $row = (new CalculatePlayerLeagueTable)($season->id)[0];

        $this->assertSame(1, $row['played']);
        $this->assertSame(0, $row['wins']);
        $this->assertSame(0, $row['points']);
    }

    public function test_it_only_counts_the_given_season(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $won = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $drawn = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        $secondSeasonOnly = Player::factory()->create();
        MatchPlayer::factory()->played()->for($won, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($drawn, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($drawn, 'match')->for($secondSeason)->for($secondSeasonOnly)->create(['team' => 'Salmons']);

        $firstSeasonRows = (new CalculatePlayerLeagueTable)($firstSeason->id);
        $secondSeasonRows = collect((new CalculatePlayerLeagueTable)($secondSeason->id))->keyBy('player_id');

        $this->assertSame([$player->id], array_column($firstSeasonRows, 'player_id'));
        $this->assertSame(3, $firstSeasonRows[0]['points']);
        $this->assertSame(1, $secondSeasonRows[$player->id]['points']);
        $this->assertSame(1, $secondSeasonRows[$player->id]['played']);
        $this->assertCount(2, $secondSeasonRows);
    }

    public function test_it_counts_every_season_when_the_season_is_all(): void
    {
        $firstSeason = Season::factory()->create();
        $secondSeason = Season::factory()->create();
        $won = FootballMatch::factory()->for($firstSeason)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $drawn = FootballMatch::factory()->for($secondSeason)->create(['bleu_goals' => 1, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($won, 'match')->for($firstSeason)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->played()->for($drawn, 'match')->for($secondSeason)->for($player)->create(['team' => 'Les Bleus']);

        $result = (new CalculatePlayerLeagueTable)('all');

        $this->assertCount(1, $result);
        $this->assertSame(2, $result[0]['played']);
        $this->assertSame(1, $result[0]['wins']);
        $this->assertSame(1, $result[0]['draws']);
        $this->assertSame(4, $result[0]['points']);
    }

    public function test_it_ignores_reserves_and_players_without_appearances(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['bleu_goals' => 2, 'salmon_goals' => 1, 'lemon_goals' => null, 'green_goals' => null]);
        $player = Player::factory()->create();
        $reserve = Player::factory()->create();
        Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Les Bleus']);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($reserve)->create(['team' => 'Les Bleus']);

        $result = (new CalculatePlayerLeagueTable)($season->id);

        $this->assertSame([$player->id], array_column($result, 'player_id'));
    }

    public function test_it_returns_an_empty_list_when_nobody_has_played(): void
    {
        Player::factory()->count(2)->create();

        $this->assertSame([], (new CalculatePlayerLeagueTable)('all'));
    }
}

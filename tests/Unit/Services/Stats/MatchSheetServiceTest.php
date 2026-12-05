<?php

namespace Tests\Unit\Services\Stats;

use App\Enums\TeamsEnum;
use App\Models\FootballMatch;
use App\Models\Player;
use App\Services\Stats\MatchSheetService;
use Tests\TestCase;

class MatchSheetServiceTest extends TestCase
{
    private function service(): MatchSheetService
    {
        return app(MatchSheetService::class);
    }

    private function withAppearance(Player $player, ?array $appearance): Player
    {
        return $player->setRelation('appearance', $appearance === null ? null : (object) $appearance);
    }

    /**
     * @return array{0: array{team: TeamsEnum, goals: int}, 1: array{team: TeamsEnum, goals: int}}
     */
    private function sides(TeamsEnum $homeTeam, int $homeGoals, TeamsEnum $awayTeam, int $awayGoals): array
    {
        return [['team' => $homeTeam, 'goals' => $homeGoals], ['team' => $awayTeam, 'goals' => $awayGoals]];
    }

    public function test_the_sides_are_the_two_teams_with_recorded_scores(): void
    {
        $greens = FootballMatch::factory()->make(['salmon_goals' => 1, 'green_goals' => 2, 'lemon_goals' => null, 'bleu_goals' => null]);
        $lemonsAndBleus = FootballMatch::factory()->make(['salmon_goals' => null, 'green_goals' => null, 'lemon_goals' => 10, 'bleu_goals' => 4]);

        $this->assertSame($this->sides(TeamsEnum::SALMONS, 1, TeamsEnum::GREENS, 2), $this->service()->sidesFor($greens, collect()));
        $this->assertSame($this->sides(TeamsEnum::LEMONS, 10, TeamsEnum::LES_BLEUS, 4), $this->service()->sidesFor($lemonsAndBleus, collect([(object) ['team' => 'Salmons']])));
    }

    public function test_an_unscored_match_takes_its_teams_from_the_players(): void
    {
        $unscored = FootballMatch::factory()->make(['salmon_goals' => null, 'green_goals' => null, 'lemon_goals' => null, 'bleu_goals' => null]);

        $this->assertSame($this->sides(TeamsEnum::SALMONS, 0, TeamsEnum::LEMONS, 0), $this->service()->sidesFor($unscored, collect([(object) ['team' => 'Lemons']])));
        $this->assertSame($this->sides(TeamsEnum::LEMONS, 0, TeamsEnum::GREENS, 0), $this->service()->sidesFor($unscored, collect([(object) ['team' => 'Greens'], (object) ['team' => 'Lemons']])));
        $this->assertSame($this->sides(TeamsEnum::SALMONS, 0, TeamsEnum::LES_BLEUS, 0), $this->service()->sidesFor($unscored, collect([(object) ['team' => 'Salmons']])));
        $this->assertSame($this->sides(TeamsEnum::SALMONS, 0, TeamsEnum::LES_BLEUS, 0), $this->service()->sidesFor($unscored, collect()));
    }

    public function test_with_more_than_two_scores_the_players_teams_decide_the_sides(): void
    {
        $match = FootballMatch::factory()->make(['salmon_goals' => 0, 'green_goals' => null, 'lemon_goals' => 0, 'bleu_goals' => 4]);

        $this->assertSame($this->sides(TeamsEnum::SALMONS, 0, TeamsEnum::LES_BLEUS, 4), $this->service()->sidesFor($match, collect([(object) ['team' => 'Salmons'], (object) ['team' => 'Les Bleus']])));
        $this->assertSame($this->sides(TeamsEnum::LEMONS, 0, TeamsEnum::LES_BLEUS, 4), $this->service()->sidesFor($match, collect()));
    }

    public function test_a_single_recorded_score_is_paired_with_the_players_other_team(): void
    {
        $match = FootballMatch::factory()->make(['salmon_goals' => null, 'green_goals' => null, 'lemon_goals' => null, 'bleu_goals' => 3]);

        $this->assertSame($this->sides(TeamsEnum::LEMONS, 0, TeamsEnum::LES_BLEUS, 3), $this->service()->sidesFor($match, collect([(object) ['team' => 'Lemons']])));
    }

    public function test_it_builds_one_row_per_player_from_their_appearance(): void
    {
        $match = FootballMatch::factory()->make(['salmon_goals' => 3, 'player_of_match_id' => null]);
        $played = $this->withAppearance(Player::factory()->create(['forename' => 'Ann', 'surname' => 'One', 'nickname' => 'Annie', 'missed_games' => 2]), ['team' => 'Salmons', 'played' => 1, 'reserve' => 0, 'goals' => 2, 'assists' => 1, 'player_of_match' => 0]);
        $reserve = $this->withAppearance(Player::factory()->create(['forename' => 'Bob', 'surname' => 'Two', 'nickname' => null, 'missed_games' => 4]), ['team' => null, 'played' => 0, 'reserve' => 1, 'goals' => 0, 'assists' => 0, 'player_of_match' => 0]);
        $out = $this->withAppearance(Player::factory()->create(['forename' => 'Cat', 'surname' => 'Three']), null);

        $sheet = $this->service()->sheet($match, collect([$played, $reserve, $out]), $this->sides(TeamsEnum::SALMONS, 3, TeamsEnum::LEMONS, 1));

        $this->assertSame([
            ['id' => $played->id, 'name' => 'Ann One', 'nickname' => 'Annie', 'missed' => 2, 'team' => 'Salmons', 'status' => 'played', 'goals' => 2, 'assists' => 1],
            ['id' => $reserve->id, 'name' => 'Bob Two', 'nickname' => null, 'missed' => 4, 'team' => null, 'status' => 'reserve', 'goals' => 0, 'assists' => 0],
            ['id' => $out->id, 'name' => 'Cat Three', 'nickname' => $out->nickname, 'missed' => $out->missed_games, 'team' => null, 'status' => 'out', 'goals' => 0, 'assists' => 0],
        ], $sheet['players']);
        $this->assertSame(['homeTeam' => 'Salmons', 'homeGoals' => 3, 'awayTeam' => 'Lemons', 'awayGoals' => 1], $sheet['score']);
    }

    public function test_the_player_of_the_match_comes_from_the_match_or_else_the_appearance_flag(): void
    {
        $flagged = $this->withAppearance(Player::factory()->create(), ['team' => 'Salmons', 'played' => 1, 'reserve' => 0, 'goals' => 0, 'assists' => 0, 'player_of_match' => 1]);
        $other = $this->withAppearance(Player::factory()->create(), ['team' => 'Salmons', 'played' => 1, 'reserve' => 0, 'goals' => 0, 'assists' => 0, 'player_of_match' => 0]);

        $fromMatch = $this->service()->sheet(FootballMatch::factory()->make(['player_of_match_id' => $other->id]), collect([$flagged, $other]), $this->sides(TeamsEnum::SALMONS, 0, TeamsEnum::LEMONS, 0));
        $fromFlag = $this->service()->sheet(FootballMatch::factory()->make(['player_of_match_id' => null]), collect([$flagged, $other]), $this->sides(TeamsEnum::SALMONS, 0, TeamsEnum::LEMONS, 0));
        $nobody = $this->service()->sheet(FootballMatch::factory()->make(['player_of_match_id' => null]), collect([$other]), $this->sides(TeamsEnum::SALMONS, 0, TeamsEnum::LEMONS, 0));

        $this->assertSame($other->id, $fromMatch['potmId']);
        $this->assertSame($flagged->id, $fromFlag['potmId']);
        $this->assertNull($nobody['potmId']);
    }

    public function test_a_score_of_nothing_yet_shows_as_nil_nil(): void
    {
        $sheet = $this->service()->sheet(FootballMatch::factory()->make(['salmon_goals' => null]), collect(), $this->sides(TeamsEnum::SALMONS, 0, TeamsEnum::LES_BLEUS, 0));

        $this->assertSame(['homeTeam' => 'Salmons', 'homeGoals' => 0, 'awayTeam' => 'Les Bleus', 'awayGoals' => 0], $sheet['score']);
    }

    public function test_it_rebuilds_the_sheet_from_the_previous_input_after_a_failed_save(): void
    {
        $match = FootballMatch::factory()->make(['salmon_goals' => 9, 'player_of_match_id' => null]);
        $playing = $this->withAppearance(Player::factory()->create(), null);
        $reserve = $this->withAppearance(Player::factory()->create(), null);
        $dropped = $this->withAppearance(Player::factory()->create(), ['team' => 'Salmons', 'played' => 1, 'reserve' => 0, 'goals' => 5, 'assists' => 5, 'player_of_match' => 0]);
        $input = [
            'score' => ['home_team' => 'Lemons', 'home_goals' => '2', 'away_team' => 'Greens', 'away_goals' => '1'],
            'player_of_match_id' => (string) $playing->id,
            'selected' => [(string) $playing->id, (string) $reserve->id],
            'players' => [
                $playing->id => ['team' => 'Greens', 'played' => '1', 'goals' => '3', 'assists' => '2'],
                $reserve->id => ['team' => '', 'reserve' => '1', 'goals' => '', 'assists' => ''],
            ],
        ];

        $sheet = $this->service()->sheet($match, collect([$playing, $reserve, $dropped]), $this->sides(TeamsEnum::SALMONS, 0, TeamsEnum::LEMONS, 0), $input);

        $this->assertSame(['played', 'Greens', 3, 2], [$sheet['players'][0]['status'], $sheet['players'][0]['team'], $sheet['players'][0]['goals'], $sheet['players'][0]['assists']]);
        $this->assertSame(['reserve', null, 0, 0], [$sheet['players'][1]['status'], $sheet['players'][1]['team'], $sheet['players'][1]['goals'], $sheet['players'][1]['assists']]);
        $this->assertSame(['out', null, 0, 0], [$sheet['players'][2]['status'], $sheet['players'][2]['team'], $sheet['players'][2]['goals'], $sheet['players'][2]['assists']]);
        $this->assertSame(['homeTeam' => 'Lemons', 'homeGoals' => 2, 'awayTeam' => 'Greens', 'awayGoals' => 1], $sheet['score']);
        $this->assertSame($playing->id, $sheet['potmId']);
    }

    public function test_a_selected_player_who_is_neither_playing_nor_a_reserve_is_treated_as_not_playing(): void
    {
        $player = $this->withAppearance(Player::factory()->create(), null);

        $sheet = $this->service()->sheet(FootballMatch::factory()->make(), collect([$player]), $this->sides(TeamsEnum::SALMONS, 0, TeamsEnum::LEMONS, 0), ['selected' => [(string) $player->id], 'players' => [$player->id => ['goals' => '4']]]);

        $this->assertSame(['out', 0], [$sheet['players'][0]['status'], $sheet['players'][0]['goals']]);
    }
}

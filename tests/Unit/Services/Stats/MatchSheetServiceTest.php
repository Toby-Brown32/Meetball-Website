<?php

namespace Tests\Unit\Services\Stats;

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

    public function test_the_opponent_is_the_team_that_has_a_recorded_score(): void
    {
        $greens = FootballMatch::factory()->make(['green_goals' => 2, 'lemon_goals' => null, 'bleu_goals' => null]);
        $lemons = FootballMatch::factory()->make(['green_goals' => null, 'lemon_goals' => 0, 'bleu_goals' => null]);
        $bleus = FootballMatch::factory()->make(['green_goals' => null, 'lemon_goals' => null, 'bleu_goals' => 4]);

        $this->assertSame('Greens', $this->service()->opponentFor($greens, collect()));
        $this->assertSame('Lemons', $this->service()->opponentFor($lemons, collect()));
        $this->assertSame('Les Bleus', $this->service()->opponentFor($bleus, collect()));
    }

    public function test_an_unscored_match_defaults_to_lemons_only_when_lemons_players_are_in_it(): void
    {
        $unscored = FootballMatch::factory()->make(['green_goals' => null, 'lemon_goals' => null, 'bleu_goals' => null]);

        $this->assertSame('Lemons', $this->service()->opponentFor($unscored, collect([(object) ['team' => 'Lemons']])));
        $this->assertSame('Les Bleus', $this->service()->opponentFor($unscored, collect([(object) ['team' => 'Salmons']])));
        $this->assertSame('Les Bleus', $this->service()->opponentFor($unscored, collect()));
    }

    public function test_a_recorded_les_bleus_score_beats_lemons_players(): void
    {
        $match = FootballMatch::factory()->make(['green_goals' => null, 'lemon_goals' => null, 'bleu_goals' => 3]);

        $this->assertSame('Les Bleus', $this->service()->opponentFor($match, collect([(object) ['team' => 'Lemons']])));
    }

    public function test_it_reads_the_opponents_goals_from_whichever_team_has_them(): void
    {
        $this->assertSame(5, $this->service()->opponentGoalsFor(FootballMatch::factory()->make(['green_goals' => 5, 'lemon_goals' => null, 'bleu_goals' => null])));
        $this->assertSame(0, $this->service()->opponentGoalsFor(FootballMatch::factory()->make(['green_goals' => null, 'lemon_goals' => 0, 'bleu_goals' => 7])));
        $this->assertSame(7, $this->service()->opponentGoalsFor(FootballMatch::factory()->make(['green_goals' => null, 'lemon_goals' => null, 'bleu_goals' => 7])));
        $this->assertSame(0, $this->service()->opponentGoalsFor(FootballMatch::factory()->make(['green_goals' => null, 'lemon_goals' => null, 'bleu_goals' => null])));
    }

    public function test_it_builds_one_row_per_player_from_their_appearance(): void
    {
        $match = FootballMatch::factory()->make(['salmon_goals' => 3, 'player_of_match_id' => null]);
        $played = $this->withAppearance(Player::factory()->create(['forename' => 'Ann', 'surname' => 'One', 'nickname' => 'Annie', 'missed_games' => 2]), ['team' => 'Salmons', 'played' => 1, 'reserve' => 0, 'goals' => 2, 'assists' => 1, 'player_of_match' => 0]);
        $reserve = $this->withAppearance(Player::factory()->create(['forename' => 'Bob', 'surname' => 'Two', 'nickname' => null, 'missed_games' => 4]), ['team' => null, 'played' => 0, 'reserve' => 1, 'goals' => 0, 'assists' => 0, 'player_of_match' => 0]);
        $out = $this->withAppearance(Player::factory()->create(['forename' => 'Cat', 'surname' => 'Three']), null);

        $sheet = $this->service()->sheet($match, collect([$played, $reserve, $out]), 'Lemons', 1);

        $this->assertSame([
            ['id' => $played->id, 'name' => 'Ann One', 'nickname' => 'Annie', 'missed' => 2, 'team' => 'Salmons', 'status' => 'played', 'goals' => 2, 'assists' => 1],
            ['id' => $reserve->id, 'name' => 'Bob Two', 'nickname' => null, 'missed' => 4, 'team' => null, 'status' => 'reserve', 'goals' => 0, 'assists' => 0],
            ['id' => $out->id, 'name' => 'Cat Three', 'nickname' => $out->nickname, 'missed' => $out->missed_games, 'team' => null, 'status' => 'out', 'goals' => 0, 'assists' => 0],
        ], $sheet['players']);
        $this->assertSame(['salmons' => 3, 'opponent' => 'Lemons', 'opponentGoals' => 1], $sheet['score']);
    }

    public function test_the_player_of_the_match_comes_from_the_match_or_else_the_appearance_flag(): void
    {
        $flagged = $this->withAppearance(Player::factory()->create(), ['team' => 'Salmons', 'played' => 1, 'reserve' => 0, 'goals' => 0, 'assists' => 0, 'player_of_match' => 1]);
        $other = $this->withAppearance(Player::factory()->create(), ['team' => 'Salmons', 'played' => 1, 'reserve' => 0, 'goals' => 0, 'assists' => 0, 'player_of_match' => 0]);

        $fromMatch = $this->service()->sheet(FootballMatch::factory()->make(['player_of_match_id' => $other->id]), collect([$flagged, $other]), 'Lemons', 0);
        $fromFlag = $this->service()->sheet(FootballMatch::factory()->make(['player_of_match_id' => null]), collect([$flagged, $other]), 'Lemons', 0);
        $nobody = $this->service()->sheet(FootballMatch::factory()->make(['player_of_match_id' => null]), collect([$other]), 'Lemons', 0);

        $this->assertSame($other->id, $fromMatch['potmId']);
        $this->assertSame($flagged->id, $fromFlag['potmId']);
        $this->assertNull($nobody['potmId']);
    }

    public function test_a_score_of_nothing_yet_shows_as_nil_nil(): void
    {
        $sheet = $this->service()->sheet(FootballMatch::factory()->make(['salmon_goals' => null]), collect(), 'Les Bleus', 0);

        $this->assertSame(['salmons' => 0, 'opponent' => 'Les Bleus', 'opponentGoals' => 0], $sheet['score']);
    }

    public function test_it_rebuilds_the_sheet_from_the_previous_input_after_a_failed_save(): void
    {
        $match = FootballMatch::factory()->make(['salmon_goals' => 9, 'player_of_match_id' => null]);
        $playing = $this->withAppearance(Player::factory()->create(), null);
        $reserve = $this->withAppearance(Player::factory()->create(), null);
        $dropped = $this->withAppearance(Player::factory()->create(), ['team' => 'Salmons', 'played' => 1, 'reserve' => 0, 'goals' => 5, 'assists' => 5, 'player_of_match' => 0]);
        $input = [
            'score' => ['salmon_goals' => '2', 'opponent' => 'Greens', 'opponent_goals' => '1'],
            'player_of_match_id' => (string) $playing->id,
            'selected' => [(string) $playing->id, (string) $reserve->id],
            'players' => [
                $playing->id => ['team' => 'Greens', 'played' => '1', 'goals' => '3', 'assists' => '2'],
                $reserve->id => ['team' => '', 'reserve' => '1', 'goals' => '', 'assists' => ''],
            ],
        ];

        $sheet = $this->service()->sheet($match, collect([$playing, $reserve, $dropped]), 'Lemons', 0, $input);

        $this->assertSame(['played', 'Greens', 3, 2], [$sheet['players'][0]['status'], $sheet['players'][0]['team'], $sheet['players'][0]['goals'], $sheet['players'][0]['assists']]);
        $this->assertSame(['reserve', null, 0, 0], [$sheet['players'][1]['status'], $sheet['players'][1]['team'], $sheet['players'][1]['goals'], $sheet['players'][1]['assists']]);
        $this->assertSame(['out', null, 0, 0], [$sheet['players'][2]['status'], $sheet['players'][2]['team'], $sheet['players'][2]['goals'], $sheet['players'][2]['assists']]);
        $this->assertSame(['salmons' => 2, 'opponent' => 'Greens', 'opponentGoals' => 1], $sheet['score']);
        $this->assertSame($playing->id, $sheet['potmId']);
    }

    public function test_a_selected_player_who_is_neither_playing_nor_a_reserve_is_treated_as_not_playing(): void
    {
        $player = $this->withAppearance(Player::factory()->create(), null);

        $sheet = $this->service()->sheet(FootballMatch::factory()->make(), collect([$player]), 'Lemons', 0, ['selected' => [(string) $player->id], 'players' => [$player->id => ['goals' => '4']]]);

        $this->assertSame(['out', 0], [$sheet['players'][0]['status'], $sheet['players'][0]['goals']]);
    }
}

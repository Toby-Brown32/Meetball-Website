<?php

namespace Tests\Unit\Actions\Draw;

use App\Actions\Draw\FinalisePlannedGameAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use App\Models\Player;
use App\Models\Season;
use LogicException;
use Tests\TestCase;

class FinalisePlannedGameActionTest extends TestCase
{
    public function test_it_creates_the_match_on_the_game_date_with_no_score_yet(): void
    {
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);

        $match = FinalisePlannedGameAction::run(game: $game, seasonId: $season->id);

        $this->assertTrue($match->is(FootballMatch::sole()));
        $this->assertSame('2026-01-22', substr((string) $match->match_date, 0, 10));
        $this->assertSame($season->id, $match->season_id);
        $this->assertSame([null, null, null, null, null], [$match->salmon_goals, $match->bleu_goals, $match->lemon_goals, $match->green_goals, $match->player_of_match_id]);
    }

    public function test_it_records_each_team_member_as_played_and_each_reserve_as_a_reserve(): void
    {
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->create();
        $salmon = Player::factory()->create();
        $lemon = Player::factory()->create();
        $reserve = Player::factory()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($salmon)->salmons()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($lemon)->lemons()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($reserve)->reserve()->create();

        $match = FinalisePlannedGameAction::run(game: $game, seasonId: $season->id);

        $appearances = MatchPlayer::query()->where('match_id', $match->id)->get()->keyBy('player_id');
        $this->assertCount(3, $appearances);
        $this->assertSame(['Salmons', true, false], [$appearances[$salmon->id]->team, $appearances[$salmon->id]->played, $appearances[$salmon->id]->reserve]);
        $this->assertSame(['Lemons', true, false], [$appearances[$lemon->id]->team, $appearances[$lemon->id]->played, $appearances[$lemon->id]->reserve]);
        $this->assertSame([null, false, true], [$appearances[$reserve->id]->team, $appearances[$reserve->id]->played, $appearances[$reserve->id]->reserve]);
        $this->assertSame([0, 0, false, $season->id], [$appearances[$salmon->id]->goals, $appearances[$salmon->id]->assists, $appearances[$salmon->id]->player_of_match, $appearances[$salmon->id]->season_id]);
    }

    public function test_a_reserve_misses_a_game_but_players_and_people_who_pulled_out_do_not(): void
    {
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->create();
        $player = Player::factory()->create(['missed_games' => 2]);
        $reserve = Player::factory()->create(['missed_games' => 2]);
        $pulledOut = Player::factory()->create(['missed_games' => 2]);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($player)->salmons()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($reserve)->reserve()->create();

        FinalisePlannedGameAction::run(game: $game, seasonId: $season->id);

        $this->assertSame(2, $player->fresh()->missed_games);
        $this->assertSame(3, $reserve->fresh()->missed_games);
        $this->assertSame(2, $pulledOut->fresh()->missed_games);
        $this->assertSame(0, MatchPlayer::where('player_id', $pulledOut->id)->count());
    }

    public function test_it_links_the_planned_game_to_the_match(): void
    {
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->create();

        $match = FinalisePlannedGameAction::run(game: $game, seasonId: $season->id);

        $this->assertSame($match->id, $game->fresh()->match_id);
        $this->assertTrue($game->fresh()->isFinalised());
    }

    public function test_it_refuses_a_game_that_is_already_finalised(): void
    {
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->finalised()->create();
        $matches = FootballMatch::count();

        try {
            FinalisePlannedGameAction::run(game: $game, seasonId: $season->id);
            $this->fail('Expected a LogicException.');
        } catch (LogicException) {
            $this->assertSame($matches, FootballMatch::count());
        }
    }

    public function test_it_saves_nothing_when_an_appearance_cannot_be_saved(): void
    {
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for(Player::factory()->create())->salmons()->create();
        $this->assertSame(0, FootballMatch::count());

        try {
            FinalisePlannedGameAction::run(game: $game, seasonId: 999999);
            $this->fail('Expected the unknown season to fail.');
        } catch (\Throwable) {
            $this->assertSame(0, FootballMatch::count());
            $this->assertSame(0, MatchPlayer::count());
            $this->assertNull($game->fresh()->match_id);
        }
    }
}

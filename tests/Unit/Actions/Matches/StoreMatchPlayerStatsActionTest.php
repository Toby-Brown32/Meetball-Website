<?php

namespace Tests\Unit\Actions\Matches;

use App\Actions\Matches\SaveMatchAppearanceAction;
use App\Actions\Matches\StoreMatchPlayerStatsAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use RuntimeException;
use Tests\TestCase;

class StoreMatchPlayerStatsActionTest extends TestCase
{
    public function test_it_saves_an_appearance_for_every_selected_player_with_defaults_for_missing_values(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => null]);
        $scorer = Player::factory()->create();
        $reserve = Player::factory()->create(['missed_games' => 0]);

        StoreMatchPlayerStatsAction::run(match: $match, players: [
            $scorer->id => ['team' => 'Salmons', 'played' => 1, 'goals' => '3', 'assists' => '1'],
            $reserve->id => ['reserve' => 1],
        ], selected: [$scorer->id, $reserve->id]);

        $scorerRow = MatchPlayer::where('player_id', $scorer->id)->sole();
        $reserveRow = MatchPlayer::where('player_id', $reserve->id)->sole();
        $this->assertSame(['Salmons', true, false, 3, 1, $season->id], [$scorerRow->team, $scorerRow->played, $scorerRow->reserve, $scorerRow->goals, $scorerRow->assists, $scorerRow->season_id]);
        $this->assertSame([null, false, true, 0, 0], [$reserveRow->team, $reserveRow->played, $reserveRow->reserve, $reserveRow->goals, $reserveRow->assists]);
        $this->assertSame(1, $reserve->fresh()->missed_games);
    }

    public function test_it_sets_the_ticked_player_of_the_match_on_the_match_and_clears_everyone_elses_flag(): void
    {
        $season = Season::factory()->create();
        $oldWinner = Player::factory()->create();
        $newWinner = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => $oldWinner->id]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($oldWinner)->create(['team' => 'Salmons', 'player_of_match' => true]);

        StoreMatchPlayerStatsAction::run(match: $match, players: [
            $newWinner->id => ['team' => 'Lemons', 'played' => 1, 'player_of_match' => 1],
        ], selected: [$newWinner->id]);

        $this->assertSame($newWinner->id, $match->fresh()->player_of_match_id);
        $this->assertSame([$newWinner->id], MatchPlayer::where('match_id', $match->id)->where('player_of_match', true)->pluck('player_id')->all());
    }

    public function test_it_keeps_the_existing_player_of_the_match_when_nobody_is_ticked(): void
    {
        $season = Season::factory()->create();
        $winner = Player::factory()->create();
        $other = Player::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => $winner->id]);

        StoreMatchPlayerStatsAction::run(match: $match, players: [
            $winner->id => ['team' => 'Salmons', 'played' => 1],
            $other->id => ['team' => 'Salmons', 'played' => 1],
        ], selected: [$winner->id, $other->id]);

        $this->assertSame($winner->id, $match->fresh()->player_of_match_id);
        $this->assertTrue(MatchPlayer::where('player_id', $winner->id)->sole()->player_of_match);
        $this->assertFalse(MatchPlayer::where('player_id', $other->id)->sole()->player_of_match);
    }

    public function test_it_saves_nothing_when_a_later_player_fails_to_save(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => null]);
        $first = Player::factory()->create();
        $second = Player::factory()->create();
        $calls = 0;
        SaveMatchAppearanceAction::mock()
            ->shouldReceive('handle')
            ->andReturnUsing(function (int $matchId, int $seasonId, int $playerId) use (&$calls) {
                $calls++;
                $appearance = MatchPlayer::factory()->played()->create(['match_id' => $matchId, 'season_id' => $seasonId, 'player_id' => $playerId]);
                if ($calls === 2) {
                    throw new RuntimeException('boom');
                }

                return $appearance;
            });

        try {
            StoreMatchPlayerStatsAction::run(match: $match, players: [
                $first->id => ['team' => 'Salmons', 'played' => 1],
                $second->id => ['team' => 'Salmons', 'played' => 1],
            ], selected: [$first->id, $second->id]);
            $this->fail('The failure should have been rethrown.');
        } catch (RuntimeException) {
            $this->assertSame(0, MatchPlayer::count());
        }
    }
}

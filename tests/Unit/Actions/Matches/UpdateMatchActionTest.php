<?php

namespace Tests\Unit\Actions\Matches;

use App\Actions\Matches\UpdateMatchAction;
use App\Enums\TeamsEnum;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class UpdateMatchActionTest extends TestCase
{
    public function test_it_saves_the_score_for_salmons_and_their_opponent_and_clears_the_others(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => 9, 'bleu_goals' => 9, 'lemon_goals' => 9, 'green_goals' => 9]);

        UpdateMatchAction::run(match: $match, matchDate: '2026-01-08', homeTeam: TeamsEnum::SALMONS, homeGoals: 2, awayTeam: TeamsEnum::GREENS, awayGoals: 5, playerOfMatchId: null, players: [], selected: []);

        $match->refresh();
        $this->assertSame([2, null, null, 5], [$match->salmon_goals, $match->bleu_goals, $match->lemon_goals, $match->green_goals]);
    }

    public function test_it_saves_the_score_for_two_non_salmon_teams_and_clears_salmons(): void
    {
        $match = FootballMatch::factory()->create(['salmon_goals' => 0, 'bleu_goals' => null, 'lemon_goals' => 10, 'green_goals' => 9]);

        UpdateMatchAction::run(match: $match, matchDate: '2026-01-08', homeTeam: TeamsEnum::LES_BLEUS, homeGoals: 4, awayTeam: TeamsEnum::LEMONS, awayGoals: 10, playerOfMatchId: null, players: [], selected: []);

        $match->refresh();
        $this->assertSame([null, 4, 10, null], [$match->salmon_goals, $match->bleu_goals, $match->lemon_goals, $match->green_goals]);
    }

    public function test_it_keeps_a_selected_player_of_the_match_on_the_match_and_their_appearance(): void
    {
        $match = FootballMatch::factory()->create(['player_of_match_id' => null]);
        $winner = Player::factory()->create();
        $other = Player::factory()->create();

        UpdateMatchAction::run(match: $match, matchDate: '2026-01-08', homeTeam: TeamsEnum::SALMONS, homeGoals: 1, awayTeam: TeamsEnum::LEMONS, awayGoals: 0, playerOfMatchId: $winner->id, players: [
            $winner->id => ['team' => 'Salmons', 'played' => 1],
            $other->id => ['team' => 'Salmons', 'played' => 1],
        ], selected: [$winner->id, $other->id]);

        $this->assertSame($winner->id, $match->fresh()->player_of_match_id);
        $this->assertTrue(MatchPlayer::where('player_id', $winner->id)->sole()->player_of_match);
        $this->assertFalse(MatchPlayer::where('player_id', $other->id)->sole()->player_of_match);
    }

    public function test_it_drops_a_player_of_the_match_who_is_not_selected(): void
    {
        $notSelected = Player::factory()->create();
        $match = FootballMatch::factory()->create(['player_of_match_id' => $notSelected->id]);

        UpdateMatchAction::run(match: $match, matchDate: '2026-01-08', homeTeam: TeamsEnum::SALMONS, homeGoals: 1, awayTeam: TeamsEnum::LEMONS, awayGoals: 0, playerOfMatchId: $notSelected->id, players: [], selected: []);

        $this->assertNull($match->fresh()->player_of_match_id);
    }

    public function test_it_removes_appearances_of_players_who_are_not_selected_on_this_match_only(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $otherMatch = FootballMatch::factory()->for($season)->create();
        $kept = Player::factory()->create();
        $removed = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($kept)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($removed)->create(['team' => 'Salmons']);
        MatchPlayer::factory()->played()->for($otherMatch, 'match')->for($season)->for($removed)->create(['team' => 'Salmons']);

        UpdateMatchAction::run(match: $match, matchDate: '2026-01-08', homeTeam: TeamsEnum::SALMONS, homeGoals: 1, awayTeam: TeamsEnum::LEMONS, awayGoals: 0, playerOfMatchId: null, players: [
            $kept->id => ['team' => 'Salmons', 'played' => 1],
        ], selected: [$kept->id]);

        $this->assertSame([$kept->id], MatchPlayer::where('match_id', $match->id)->pluck('player_id')->all());
        $this->assertSame(1, MatchPlayer::where('match_id', $otherMatch->id)->count());
    }

    public function test_it_saves_the_match_date(): void
    {
        $match = FootballMatch::factory()->create(['match_date' => '2026-01-08']);

        UpdateMatchAction::run(match: $match, matchDate: '2026-01-06', homeTeam: TeamsEnum::SALMONS, homeGoals: 1, awayTeam: TeamsEnum::LEMONS, awayGoals: 0, playerOfMatchId: null, players: [], selected: []);

        $this->assertSame('2026-01-06', (string) $match->fresh()->match_date);
    }

    public function test_it_stores_the_matchs_season_on_each_appearance(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();

        UpdateMatchAction::run(match: $match, matchDate: '2026-01-08', homeTeam: TeamsEnum::SALMONS, homeGoals: 1, awayTeam: TeamsEnum::LEMONS, awayGoals: 0, playerOfMatchId: null, players: [
            $player->id => ['team' => 'Salmons', 'played' => 1, 'goals' => 2, 'assists' => 1],
        ], selected: [$player->id]);

        $saved = MatchPlayer::sole();
        $this->assertSame([$season->id, 'Salmons', 2, 1], [$saved->season_id, $saved->team, $saved->goals, $saved->assists]);
    }

    public function test_it_removes_every_appearance_when_nobody_is_selected(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for(Player::factory()->create())->create(['team' => 'Salmons']);

        UpdateMatchAction::run(match: $match, matchDate: '2026-01-08', homeTeam: TeamsEnum::SALMONS, homeGoals: 1, awayTeam: TeamsEnum::LEMONS, awayGoals: 0, playerOfMatchId: null, players: [], selected: []);

        $this->assertSame(0, MatchPlayer::where('match_id', $match->id)->count());
    }
}

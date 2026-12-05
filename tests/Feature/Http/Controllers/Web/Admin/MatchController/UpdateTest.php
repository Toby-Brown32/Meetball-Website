<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\MatchController;

use App\Actions\Matches\UpdateMatchAction;
use App\Enums\TeamsEnum;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class UpdateTest extends TestCase
{
    public function test_it_saves_the_score_against_lemons_and_clears_the_other_opponents(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['salmon_goals' => 9, 'bleu_goals' => 9, 'lemon_goals' => null, 'green_goals' => 9]);

        $this->put(route('admin.matches.update', $match), [
            'match_date' => '2026-01-08',
            'score' => ['home_team' => 'Salmons', 'home_goals' => 2, 'away_team' => 'Lemons', 'away_goals' => 5],
        ])->assertRedirect(route('admin.matches.index'))
            ->assertSessionHas('success', 'Match updated successfully');

        $match->refresh();
        $this->assertSame([2, null, 5, null], [$match->salmon_goals, $match->bleu_goals, $match->lemon_goals, $match->green_goals]);
    }

    public function test_it_moves_the_match_to_a_new_date(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['match_date' => '2026-01-08']);

        $this->put(route('admin.matches.update', $match), [
            'match_date' => '2026-01-07',
            'score' => ['home_team' => 'Salmons', 'home_goals' => 1, 'away_team' => 'Lemons', 'away_goals' => 1],
        ])->assertRedirect(route('admin.matches.index'));

        $this->assertSame('2026-01-07', (string) $match->fresh()->match_date);
    }

    public function test_it_requires_a_valid_date(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['match_date' => '2026-01-08']);
        $score = ['home_team' => 'Salmons', 'home_goals' => 1, 'away_team' => 'Lemons', 'away_goals' => 1];

        $this->put(route('admin.matches.update', $match), ['score' => $score])->assertSessionHasErrors(['match_date']);
        $this->put(route('admin.matches.update', $match), ['match_date' => 'not a date', 'score' => $score])->assertSessionHasErrors(['match_date']);
        $this->put(route('admin.matches.update', $match), ['match_date' => 'Jan 7 2026', 'score' => $score])->assertSessionHasErrors(['match_date']);

        $this->assertSame('2026-01-08', (string) $match->fresh()->match_date);
    }

    public function test_it_requires_a_valid_score(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['salmon_goals' => 3]);

        $this->put(route('admin.matches.update', $match), [])->assertSessionHasErrors(['score']);
        $this->put(route('admin.matches.update', $match), ['match_date' => '2026-01-08', 'score' => ['home_team' => 'Strangers', 'home_goals' => -1, 'away_team' => 'Visitors', 'away_goals' => 'abc']])
            ->assertSessionHasErrors(['score.home_team', 'score.home_goals', 'score.away_team', 'score.away_goals']);
        $this->put(route('admin.matches.update', $match), ['match_date' => '2026-01-08', 'score' => ['home_team' => 'Salmons', 'away_team' => 'Lemons']])
            ->assertSessionHasErrors(['score.home_goals', 'score.away_goals']);

        $this->assertSame(3, $match->fresh()->salmon_goals);
    }

    public function test_it_rejects_the_same_team_on_both_sides(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['salmon_goals' => 3]);

        $this->put(route('admin.matches.update', $match), ['match_date' => '2026-01-08', 'score' => ['home_team' => 'Lemons', 'home_goals' => 1, 'away_team' => 'Lemons', 'away_goals' => 2]])
            ->assertSessionHasErrors(['score.away_team' => 'The two teams must be different.']);

        $this->assertSame(3, $match->fresh()->salmon_goals);
    }

    public function test_it_saves_a_match_between_two_non_salmon_teams(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['salmon_goals' => 0, 'bleu_goals' => null, 'lemon_goals' => 10, 'green_goals' => null]);

        $this->put(route('admin.matches.update', $match), [
            'match_date' => '2026-01-08',
            'score' => ['home_team' => 'Les Bleus', 'home_goals' => 4, 'away_team' => 'Lemons', 'away_goals' => 10],
        ])->assertRedirect(route('admin.matches.index'));

        $match->refresh();
        $this->assertSame([null, 4, 10, null], [$match->salmon_goals, $match->bleu_goals, $match->lemon_goals, $match->green_goals]);
    }

    public function test_it_rejects_an_unknown_player_of_the_match(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();

        $this->put(route('admin.matches.update', $match), [
            'match_date' => '2026-01-08',
            'score' => ['home_team' => 'Salmons', 'home_goals' => 2, 'away_team' => 'Les Bleus', 'away_goals' => 1],
            'player_of_match_id' => 999999,
        ])->assertSessionHasErrors(['player_of_match_id']);
    }

    public function test_it_updates_the_match_with_the_update_match_action(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create();
        UpdateMatchAction::shouldRun()
            ->once()
            ->withArgs(fn (FootballMatch $given, string $matchDate, TeamsEnum $homeTeam, int $homeGoals, TeamsEnum $awayTeam, int $awayGoals, ?int $playerOfMatchId, array $players, array $selected) => $given->is($match)
                && [$matchDate, $homeTeam, $homeGoals, $awayTeam, $awayGoals, $playerOfMatchId, $selected] === ['2026-01-08', TeamsEnum::SALMONS, 2, TeamsEnum::GREENS, 3, $player->id, [$player->id]]);

        $this->put(route('admin.matches.update', $match), [
            'match_date' => '2026-01-08',
            'score' => ['home_team' => 'Salmons', 'home_goals' => 2, 'away_team' => 'Greens', 'away_goals' => 3],
            'player_of_match_id' => $player->id,
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ])->assertRedirect(route('admin.matches.index'));
    }

    public function test_it_rejects_negative_or_non_numeric_goals_and_assists(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $first = Player::factory()->create();
        $second = Player::factory()->create();

        $this->put(route('admin.matches.update', $match), [
            'match_date' => '2026-01-08',
            'score' => ['home_team' => 'Salmons', 'home_goals' => 1, 'away_team' => 'Les Bleus', 'away_goals' => 0],
            'players' => [
                $first->id => ['team' => 'Salmons', 'played' => 1, 'goals' => '-1'],
                $second->id => ['team' => 'Salmons', 'played' => 1, 'assists' => 'abc'],
            ],
            'selected' => [$first->id, $second->id],
        ])->assertSessionHasErrors(['players.'.$first->id.'.goals', 'players.'.$second->id.'.assists']);

        $this->assertSame(0, MatchPlayer::count());
    }

    public function test_it_adds_one_missed_game_for_a_new_reserve(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create(['missed_games' => 0]);

        $this->put(route('admin.matches.update', $match), [
            'match_date' => '2026-01-08',
            'score' => ['home_team' => 'Salmons', 'home_goals' => 1, 'away_team' => 'Les Bleus', 'away_goals' => 0],
            'players' => [$player->id => ['team' => 'Salmons', 'reserve' => 1]],
            'selected' => [$player->id],
        ]);

        $this->assertSame(1, $player->fresh()->missed_games);
    }

    public function test_it_takes_back_the_missed_game_when_a_reserve_is_corrected_to_played(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['missed_games' => 2]);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $this->put(route('admin.matches.update', $match), [
            'match_date' => '2026-01-08',
            'score' => ['home_team' => 'Salmons', 'home_goals' => 1, 'away_team' => 'Les Bleus', 'away_goals' => 0],
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ]);

        $this->assertSame(1, $player->fresh()->missed_games);
    }
}

<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\MatchController;

use App\Actions\Matches\UpdateMatchAction;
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
            'score' => ['salmon_goals' => 2, 'opponent' => 'Lemons', 'opponent_goals' => 5],
        ])->assertRedirect(route('admin.matches.index'))
            ->assertSessionHas('success', 'Match updated successfully');

        $match->refresh();
        $this->assertSame([2, null, 5, null], [$match->salmon_goals, $match->bleu_goals, $match->lemon_goals, $match->green_goals]);
    }

    public function test_it_requires_a_valid_score(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create(['salmon_goals' => 3]);

        $this->put(route('admin.matches.update', $match), [])->assertSessionHasErrors(['score']);
        $this->put(route('admin.matches.update', $match), ['score' => ['opponent' => 'Strangers', 'salmon_goals' => -1, 'opponent_goals' => 'abc']])
            ->assertSessionHasErrors(['score.opponent', 'score.salmon_goals', 'score.opponent_goals']);
        $this->put(route('admin.matches.update', $match), ['score' => ['opponent' => 'Lemons']])
            ->assertSessionHasErrors(['score.salmon_goals', 'score.opponent_goals']);

        $this->assertSame(3, $match->fresh()->salmon_goals);
    }

    public function test_it_rejects_an_unknown_player_of_the_match(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();

        $this->put(route('admin.matches.update', $match), [
            'score' => ['salmon_goals' => 2, 'opponent' => 'Les Bleus', 'opponent_goals' => 1],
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
            ->withArgs(fn (FootballMatch $given, string $opponent, int $salmonGoals, int $opponentGoals, ?int $playerOfMatchId, array $players, array $selected) => $given->is($match)
                && [$opponent, $salmonGoals, $opponentGoals, $playerOfMatchId, $selected] === ['Greens', 2, 3, $player->id, [$player->id]]);

        $this->put(route('admin.matches.update', $match), [
            'score' => ['salmon_goals' => 2, 'opponent' => 'Greens', 'opponent_goals' => 3],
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
            'score' => ['salmon_goals' => 1, 'opponent' => 'Les Bleus', 'opponent_goals' => 0],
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
            'score' => ['salmon_goals' => 1, 'opponent' => 'Les Bleus', 'opponent_goals' => 0],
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
            'score' => ['salmon_goals' => 1, 'opponent' => 'Les Bleus', 'opponent_goals' => 0],
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ]);

        $this->assertSame(1, $player->fresh()->missed_games);
    }
}

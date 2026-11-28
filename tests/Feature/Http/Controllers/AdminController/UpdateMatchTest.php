<?php

namespace Tests\Feature\Http\Controllers\AdminController;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class UpdateMatchTest extends TestCase
{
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

    public function test_it_does_not_add_a_missed_game_for_a_player_who_played(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create(['missed_games' => 0]);

        $this->put(route('admin.matches.update', $match), [
            'score' => ['salmon_goals' => 1, 'opponent' => 'Les Bleus', 'opponent_goals' => 0],
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ]);

        $this->assertSame(0, $player->fresh()->missed_games);
    }

    public function test_it_only_counts_a_missed_game_once_when_the_match_is_saved_again_unchanged(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        $player = Player::factory()->create(['missed_games' => 0]);
        $payload = [
            'score' => ['salmon_goals' => 1, 'opponent' => 'Les Bleus', 'opponent_goals' => 0],
            'players' => [$player->id => ['team' => 'Salmons', 'reserve' => 1]],
            'selected' => [$player->id],
        ];

        $this->put(route('admin.matches.update', $match), $payload);
        $this->put(route('admin.matches.update', $match), $payload);
        $this->put(route('admin.matches.update', $match), $payload);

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

    public function test_it_never_takes_missed_games_below_zero_when_a_reserve_is_corrected_after_a_reset(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['missed_games' => 0]);
        MatchPlayer::factory()->reserve()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $this->put(route('admin.matches.update', $match), [
            'score' => ['salmon_goals' => 1, 'opponent' => 'Les Bleus', 'opponent_goals' => 0],
            'players' => [$player->id => ['team' => 'Salmons', 'played' => 1]],
            'selected' => [$player->id],
        ]);

        $this->assertSame(0, $player->fresh()->missed_games);
    }

    public function test_it_counts_a_missed_game_when_a_player_who_played_is_changed_to_reserve(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create(['missed_games' => 0]);
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create(['team' => 'Salmons']);

        $this->put(route('admin.matches.update', $match), [
            'score' => ['salmon_goals' => 1, 'opponent' => 'Les Bleus', 'opponent_goals' => 0],
            'players' => [$player->id => ['team' => 'Salmons', 'reserve' => 1]],
            'selected' => [$player->id],
        ]);

        $this->assertSame(1, $player->fresh()->missed_games);
    }
}

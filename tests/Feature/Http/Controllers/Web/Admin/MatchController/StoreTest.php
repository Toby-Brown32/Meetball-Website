<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\MatchController;

use App\Actions\Matches\CreateMatchAction;
use App\Models\FootballMatch;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class StoreTest extends TestCase
{
    public function test_it_stores_a_match_and_redirects_back_with_a_success_message(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $player = Player::factory()->create();

        $this->from(route('admin.match_played'))
            ->post(route('admin.match_played.store'), [
                'season_id' => $season->id,
                'match_date' => '2026-01-10',
                'salmon_goals' => 3,
                'bleu_goals' => 2,
                'lemon_goals' => '',
                'green_goals' => '',
                'player_of_match_id' => $player->id,
            ])
            ->assertRedirect(route('admin.match_played'))
            ->assertSessionHas('success', 'Match added successfully');

        $match = FootballMatch::sole();
        $this->assertSame($season->id, $match->season_id);
        $this->assertSame('2026-01-10', substr((string) $match->match_date, 0, 10));
        $this->assertSame(3, $match->salmon_goals);
        $this->assertSame(2, $match->bleu_goals);
        $this->assertNull($match->lemon_goals);
        $this->assertNull($match->green_goals);
        $this->assertSame($player->id, $match->player_of_match_id);
    }

    public function test_it_stores_a_goalless_draw_as_zeroes_not_nulls(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();

        $this->post(route('admin.match_played.store'), [
            'season_id' => $season->id,
            'match_date' => '2026-01-10',
            'salmon_goals' => '0',
            'bleu_goals' => '0',
            'lemon_goals' => '',
            'green_goals' => '',
        ])->assertSessionHas('success');

        $match = FootballMatch::sole();
        $this->assertSame(0, $match->salmon_goals);
        $this->assertSame(0, $match->bleu_goals);
        $this->assertNull($match->lemon_goals);
        $this->assertNull($match->green_goals);
    }

    public function test_it_stores_blank_goal_boxes_and_player_of_the_match_as_null(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();

        $this->post(route('admin.match_played.store'), [
            'season_id' => $season->id,
            'match_date' => '2026-01-10',
            'salmon_goals' => '',
            'bleu_goals' => '',
            'lemon_goals' => '',
            'green_goals' => '',
            'player_of_match_id' => '',
        ])->assertSessionHas('success');

        $match = FootballMatch::sole();
        $this->assertNull($match->salmon_goals);
        $this->assertNull($match->bleu_goals);
        $this->assertNull($match->player_of_match_id);
    }

    public function test_it_does_not_create_any_player_appearances(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();

        $this->post(route('admin.match_played.store'), ['season_id' => $season->id, 'match_date' => '2026-01-10', 'salmon_goals' => 1, 'bleu_goals' => 0]);

        $this->assertDatabaseCount('match_player', 0);
    }

    public function test_it_requires_a_season_and_a_date(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.match_played.store'), ['salmon_goals' => 1])
            ->assertSessionHasErrors(['season_id', 'match_date']);

        $this->assertDatabaseCount('matches', 0);
    }

    public function test_it_rejects_an_unknown_season_an_invalid_date_and_an_unknown_player_of_the_match(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.match_played.store'), ['season_id' => 999999, 'match_date' => 'yesterday-ish', 'player_of_match_id' => 999999])
            ->assertSessionHasErrors(['season_id', 'match_date', 'player_of_match_id']);

        $this->assertDatabaseCount('matches', 0);
    }

    public function test_it_rejects_negative_or_non_integer_goals(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $base = ['season_id' => $season->id, 'match_date' => '2026-01-10'];

        $this->post(route('admin.match_played.store'), $base + ['salmon_goals' => -1])->assertSessionHasErrors('salmon_goals');
        $this->post(route('admin.match_played.store'), $base + ['bleu_goals' => 1.5])->assertSessionHasErrors('bleu_goals');
        $this->post(route('admin.match_played.store'), $base + ['lemon_goals' => 'two'])->assertSessionHasErrors('lemon_goals');
        $this->post(route('admin.match_played.store'), $base + ['green_goals' => -3])->assertSessionHasErrors('green_goals');

        $this->assertDatabaseCount('matches', 0);
    }

    public function test_it_keeps_the_entered_values_when_validation_fails(): void
    {
        $this->actingAsAdministrator();

        $this->from(route('admin.match_played'))
            ->post(route('admin.match_played.store'), ['salmon_goals' => 4])
            ->assertRedirect(route('admin.match_played'))
            ->assertSessionHasInput('salmon_goals', 4);
    }

    public function test_it_creates_the_match_with_the_create_match_action(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $player = Player::factory()->create();
        CreateMatchAction::shouldRun()
            ->once()
            ->withArgs(fn (int $seasonId, string $matchDate, ?int $salmonGoals, ?int $bleuGoals, ?int $lemonGoals, ?int $greenGoals, ?int $playerOfMatchId) => [$seasonId, $matchDate, $salmonGoals, $bleuGoals, $lemonGoals, $greenGoals, $playerOfMatchId] === [$season->id, '2026-01-10', 3, 0, null, null, $player->id])
            ->andReturn(FootballMatch::factory()->make());

        $this->post(route('admin.match_played.store'), [
            'season_id' => $season->id,
            'match_date' => '2026-01-10',
            'salmon_goals' => 3,
            'bleu_goals' => 0,
            'lemon_goals' => '',
            'green_goals' => '',
            'player_of_match_id' => $player->id,
        ])->assertRedirect();
    }
}

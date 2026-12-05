<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\WeeklyDrawController;

use App\Actions\Draw\FinalisePlannedGameAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use App\Models\Player;
use App\Models\Season;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FinaliseTest extends TestCase
{
    public function test_it_turns_the_saved_lineup_into_a_match_and_opens_it_for_the_stats(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $season = Season::factory()->create();
        $salmon = Player::factory()->create();
        $lemon = Player::factory()->create();
        $reserve = Player::factory()->create();
        $out = Player::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($salmon)->salmons()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($lemon)->lemons()->create();
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for($reserve)->reserve()->create();

        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => $season->id])
            ->assertRedirect(route('admin.matches.edit', FootballMatch::sole()))
            ->assertSessionHas('success', 'Lineup saved as the match. Enter the score, goals and assists.');

        $match = FootballMatch::sole();
        $this->assertSame('2026-01-22', substr((string) $match->match_date, 0, 10));
        $this->assertSame($season->id, $match->season_id);
        $this->assertEqualsCanonicalizing([$salmon->id, $lemon->id, $reserve->id], MatchPlayer::pluck('player_id')->all());
        $this->assertNotContains($out->id, MatchPlayer::pluck('player_id')->all());
        $this->assertSame($match->id, $game->fresh()->match_id);
    }

    public function test_it_finalises_with_the_finalise_planned_game_action(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for(Player::factory()->create())->salmons()->create();
        FinalisePlannedGameAction::shouldRun()
            ->once()
            ->withArgs(fn (PlannedGame $given, int $seasonId) => $given->is($game) && $seasonId === $season->id)
            ->andReturn(FootballMatch::factory()->make(['id' => 123]));

        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => $season->id])->assertRedirect();
    }

    public function test_the_next_draw_moves_on_to_the_following_week_once_the_game_is_finalised(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for(Player::factory()->create())->salmons()->create();

        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => $season->id]);

        $this->get(route('admin.weekly_draw'))
            ->assertViewHas('gameDate', fn ($date) => $date->toDateString() === '2026-01-29')
            ->assertViewHas('teams', fn ($value) => $value === null);
    }

    public function test_it_saves_the_match_on_the_date_the_draw_was_moved_to(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-20']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for(Player::factory()->create())->salmons()->create();

        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => $season->id])
            ->assertRedirect(route('admin.matches.edit', FootballMatch::sole()));

        $this->assertSame('2026-01-20', substr((string) FootballMatch::sole()->match_date, 0, 10));
    }

    public function test_it_requires_a_known_season(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for(Player::factory()->create())->salmons()->create();

        $this->post(route('admin.weekly_draw.finalise'), [])->assertSessionHasErrors(['season_id']);
        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => 999999])->assertSessionHasErrors(['season_id']);

        $this->assertSame(0, FootballMatch::count());
        $this->assertFalse($game->fresh()->isFinalised());
    }

    public function test_it_sends_you_back_with_an_error_when_there_is_no_saved_lineup(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();

        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => $season->id])
            ->assertRedirect(route('admin.weekly_draw'))
            ->assertSessionHas('error', 'There is no saved lineup to turn into a match.');

        $this->assertSame(0, FootballMatch::count());
    }

    public function test_it_will_not_finalise_a_lineup_with_only_reserves(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for(Player::factory()->create())->reserve()->create();

        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => $season->id])->assertSessionHas('error');

        $this->assertSame(0, FootballMatch::count());
    }

    public function test_it_cannot_finalise_the_same_game_twice(): void
    {
        $this->actingAsAdministrator();
        $this->travelTo(Carbon::parse('2026-01-21'));
        $season = Season::factory()->create();
        $game = PlannedGame::factory()->create(['game_on' => '2026-01-22']);
        PlannedGamePlayer::factory()->for($game, 'plannedGame')->for(Player::factory()->create())->salmons()->create();

        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => $season->id]);
        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => $season->id])->assertSessionHas('error');

        $this->assertSame(1, FootballMatch::count());
    }

    public function test_it_is_forbidden_to_guests_and_non_administrators(): void
    {
        $season = Season::factory()->create();

        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => $season->id])->assertRedirect();

        $this->actingAs(User::factory()->create());
        $this->post(route('admin.weekly_draw.finalise'), ['season_id' => $season->id])->assertForbidden();
        $this->assertSame(0, FootballMatch::count());
    }
}

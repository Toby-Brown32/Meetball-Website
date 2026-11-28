<?php

namespace Tests\Feature\Http\Controllers\Web\Admin\MatchController;

use App\Actions\Matches\DeleteMatchAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class DestroyTest extends TestCase
{
    public function test_it_deletes_the_match_and_its_appearances_and_redirects_to_the_index(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();

        $this->delete(route('admin.matches.destroy', $match))
            ->assertRedirect(route('admin.matches.index'))
            ->assertSessionHas('success', 'Match deleted successfully');

        $this->assertDatabaseMissing('matches', ['id' => $match->id]);
        $this->assertDatabaseMissing('match_player', ['match_id' => $match->id]);
        $this->assertDatabaseHas('players', ['id' => $player->id]);
    }

    public function test_it_deletes_the_match_with_the_delete_match_action(): void
    {
        $this->actingAsAdministrator();
        $match = FootballMatch::factory()->create();
        DeleteMatchAction::shouldRun()->once()->withArgs(fn (FootballMatch $given) => $given->is($match));

        $this->delete(route('admin.matches.destroy', $match))->assertRedirect(route('admin.matches.index'));
    }

    public function test_it_leaves_other_matches_and_their_appearances_alone(): void
    {
        $this->actingAsAdministrator();
        $season = Season::factory()->create();
        $doomed = FootballMatch::factory()->for($season)->create();
        $kept = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($doomed, 'match')->for($season)->for($player)->create();
        MatchPlayer::factory()->played()->for($kept, 'match')->for($season)->for($player)->create();

        $this->delete(route('admin.matches.destroy', $doomed));

        $this->assertDatabaseHas('matches', ['id' => $kept->id]);
        $this->assertSame(1, MatchPlayer::where('match_id', $kept->id)->count());
    }

    public function test_it_returns_not_found_for_an_unknown_match(): void
    {
        $this->actingAsAdministrator();

        $this->delete(route('admin.matches.destroy', 999999))->assertNotFound();
    }
}

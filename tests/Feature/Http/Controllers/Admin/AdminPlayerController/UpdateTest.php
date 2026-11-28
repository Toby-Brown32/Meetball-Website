<?php

namespace Tests\Feature\Http\Controllers\Admin\AdminPlayerController;

use App\Actions\Player\UpdatePlayerAction;
use App\Models\Player;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpdateTest extends TestCase
{
    public function test_it_updates_a_player_and_redirects_to_the_players_index(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['forename' => 'Old', 'surname' => 'Name', 'nickname' => null, 'player_level' => 2, 'missed_games' => 1]);

        $this->put(route('admin.players.update', $player), [
            'forename' => 'New',
            'surname' => 'Surname',
            'nickname' => 'NN',
            'player_level' => 6,
            'missed_games' => 5,
        ])
            ->assertRedirect(route('admin.players.index'))
            ->assertSessionHas('success', 'Player updated successfully');

        $this->assertDatabaseHas('players', [
            'id' => $player->id,
            'forename' => 'New',
            'surname' => 'Surname',
            'nickname' => 'NN',
            'player_level' => 6,
            'missed_games' => 5,
        ]);
    }

    public function test_it_only_changes_the_given_player(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['forename' => 'Target']);
        $bystander = Player::factory()->create(['forename' => 'Bystander', 'surname' => 'Unchanged', 'player_level' => 5]);

        $this->put(route('admin.players.update', $player), ['forename' => 'Changed', 'surname' => 'Surname', 'nickname' => '', 'player_level' => 3]);

        $this->assertDatabaseHas('players', ['id' => $bystander->id, 'forename' => 'Bystander', 'surname' => 'Unchanged', 'player_level' => 5]);
    }

    public function test_it_clears_the_nickname_when_it_is_blank(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['nickname' => 'Old Nick']);

        $this->put(route('admin.players.update', $player), ['forename' => 'A', 'surname' => 'B', 'nickname' => '', 'player_level' => 3]);

        $this->assertNull($player->fresh()->nickname);
    }

    public function test_it_keeps_the_existing_missed_games_when_the_field_is_blank(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['missed_games' => 4]);

        $this->put(route('admin.players.update', $player), ['forename' => 'A', 'surname' => 'B', 'nickname' => '', 'player_level' => 3, 'missed_games' => '']);

        $this->assertSame(4, $player->fresh()->missed_games);
    }

    public function test_it_can_set_missed_games_to_zero(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['missed_games' => 4]);

        $this->put(route('admin.players.update', $player), ['forename' => 'A', 'surname' => 'B', 'nickname' => '', 'player_level' => 3, 'missed_games' => 0]);

        $this->assertSame(0, $player->fresh()->missed_games);
    }

    public function test_it_requires_a_forename_surname_and_level(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['forename' => 'Keep', 'player_level' => 2]);

        $this->put(route('admin.players.update', $player), ['nickname' => ''])
            ->assertSessionHasErrors(['forename', 'surname', 'player_level']);

        $this->assertDatabaseHas('players', ['id' => $player->id, 'forename' => 'Keep', 'player_level' => 2]);
    }

    public function test_it_accepts_levels_one_and_eight_and_rejects_anything_outside_that_range(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['player_level' => 4]);
        $payload = ['forename' => 'A', 'surname' => 'B', 'nickname' => ''];

        $this->put(route('admin.players.update', $player), $payload + ['player_level' => 1])->assertSessionHasNoErrors();
        $this->put(route('admin.players.update', $player), $payload + ['player_level' => 8])->assertSessionHasNoErrors();
        $this->put(route('admin.players.update', $player), $payload + ['player_level' => 0])->assertSessionHasErrors('player_level');
        $this->put(route('admin.players.update', $player), $payload + ['player_level' => 99])->assertSessionHasErrors('player_level');

        $this->assertSame(8, $player->fresh()->player_level);
    }

    public function test_it_rejects_negative_missed_games_and_overlong_names(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create();

        $this->put(route('admin.players.update', $player), ['forename' => 'A', 'surname' => 'B', 'nickname' => '', 'player_level' => 3, 'missed_games' => -2])
            ->assertSessionHasErrors('missed_games');
        $this->put(route('admin.players.update', $player), ['forename' => Str::random(256), 'surname' => 'B', 'nickname' => '', 'player_level' => 3])
            ->assertSessionHasErrors('forename');
    }

    public function test_it_returns_not_found_for_an_unknown_player(): void
    {
        $this->actingAsAdministrator();

        $this->put(route('admin.players.update', 999999), ['forename' => 'A', 'surname' => 'B', 'nickname' => '', 'player_level' => 3])->assertNotFound();
    }

    public function test_it_updates_a_player_when_the_nickname_field_is_not_sent_at_all(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['nickname' => 'Old Nick', 'missed_games' => 4]);

        $this->put(route('admin.players.update', $player), ['forename' => 'Same', 'surname' => 'Person', 'player_level' => 3])
            ->assertRedirect(route('admin.players.index'))
            ->assertSessionHasNoErrors();

        $saved = $player->fresh();
        $this->assertNull($saved->nickname);
        $this->assertSame(4, $saved->missed_games);
    }

    public function test_it_updates_the_player_with_the_update_player_action(): void
    {
        $this->actingAsAdministrator();
        $player = Player::factory()->create(['missed_games' => 3]);
        UpdatePlayerAction::shouldRun()
            ->once()
            ->withArgs(fn (Player $given, string $forename, string $surname, ?string $nickname, int $playerLevel, int $missedGames) => $given->is($player) && [$forename, $surname, $nickname, $playerLevel, $missedGames] === ['New', 'Name', null, 5, 3])
            ->andReturn($player);

        $this->put(route('admin.players.update', $player), ['forename' => 'New', 'surname' => 'Name', 'nickname' => '', 'player_level' => 5])
            ->assertRedirect(route('admin.players.index'));
    }
}

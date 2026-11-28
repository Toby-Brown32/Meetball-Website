<?php

namespace Tests\Feature\Http\Controllers\Admin\AdminPlayerController;

use App\Actions\Player\CreatePlayerAction;
use App\Models\Player;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreTest extends TestCase
{
    public function test_it_creates_a_player_and_redirects_to_the_players_index(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.players.store'), [
            'forename' => 'John',
            'surname' => 'Doe',
            'nickname' => 'JD',
            'player_level' => 4,
            'missed_games' => 3,
        ])
            ->assertRedirect(route('admin.players.index'))
            ->assertSessionHas('success', 'Player added successfully');

        $this->assertDatabaseHas('players', [
            'forename' => 'John',
            'surname' => 'Doe',
            'nickname' => 'JD',
            'player_level' => 4,
            'missed_games' => 3,
        ]);
    }

    public function test_it_stores_a_blank_nickname_as_null(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.players.store'), ['forename' => 'John', 'surname' => 'Doe', 'nickname' => '', 'player_level' => 4]);

        $this->assertNull(Player::where('forename', 'John')->firstOrFail()->nickname);
    }

    public function test_it_defaults_missed_games_to_zero_when_blank_or_absent(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.players.store'), ['forename' => 'Blank', 'surname' => 'One', 'nickname' => '', 'player_level' => 2, 'missed_games' => '']);
        $this->post(route('admin.players.store'), ['forename' => 'Absent', 'surname' => 'Two', 'nickname' => '', 'player_level' => 2]);

        $this->assertSame(0, Player::where('forename', 'Blank')->firstOrFail()->missed_games);
        $this->assertSame(0, Player::where('forename', 'Absent')->firstOrFail()->missed_games);
    }

    public function test_the_legacy_add_players_route_creates_a_player_the_same_way(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.add_players.store'), ['forename' => 'Legacy', 'surname' => 'Route', 'nickname' => '', 'player_level' => 3])
            ->assertRedirect(route('admin.players.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('players', ['forename' => 'Legacy', 'surname' => 'Route', 'player_level' => 3]);
    }

    public function test_it_requires_a_forename_surname_and_level(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.players.store'), [])
            ->assertSessionHasErrors(['forename', 'surname', 'player_level']);

        $this->assertDatabaseCount('players', 0);
    }

    public function test_it_accepts_levels_one_and_eight_and_rejects_anything_outside_that_range(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.players.store'), ['forename' => 'Low', 'surname' => 'Level', 'nickname' => '', 'player_level' => 1])->assertSessionHasNoErrors();
        $this->post(route('admin.players.store'), ['forename' => 'High', 'surname' => 'Level', 'nickname' => '', 'player_level' => 8])->assertSessionHasNoErrors();
        $this->post(route('admin.players.store'), ['forename' => 'Zero', 'surname' => 'Level', 'nickname' => '', 'player_level' => 0])->assertSessionHasErrors('player_level');
        $this->post(route('admin.players.store'), ['forename' => 'Nine', 'surname' => 'Level', 'nickname' => '', 'player_level' => 9])->assertSessionHasErrors('player_level');
        $this->post(route('admin.players.store'), ['forename' => 'Text', 'surname' => 'Level', 'nickname' => '', 'player_level' => 'high'])->assertSessionHasErrors('player_level');

        $this->assertSame(['High', 'Low'], Player::orderBy('forename')->pluck('forename')->all());
    }

    public function test_it_rejects_negative_or_non_integer_missed_games(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.players.store'), ['forename' => 'A', 'surname' => 'B', 'player_level' => 2, 'missed_games' => -1])->assertSessionHasErrors('missed_games');
        $this->post(route('admin.players.store'), ['forename' => 'A', 'surname' => 'B', 'player_level' => 2, 'missed_games' => 1.5])->assertSessionHasErrors('missed_games');
        $this->post(route('admin.players.store'), ['forename' => 'A', 'surname' => 'B', 'player_level' => 2, 'missed_games' => 'lots'])->assertSessionHasErrors('missed_games');
    }

    public function test_it_limits_names_and_nicknames_to_255_characters(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.players.store'), ['forename' => Str::random(256), 'surname' => Str::random(256), 'nickname' => Str::random(256), 'player_level' => 2])
            ->assertSessionHasErrors(['forename', 'surname', 'nickname']);
        $this->post(route('admin.players.store'), ['forename' => Str::random(255), 'surname' => Str::random(255), 'nickname' => Str::random(255), 'player_level' => 2])
            ->assertSessionHasNoErrors();
    }

    public function test_it_keeps_the_entered_values_when_validation_fails(): void
    {
        $this->actingAsAdministrator();

        $this->from(route('admin.players.create'))
            ->post(route('admin.players.store'), ['forename' => 'Jane', 'player_level' => 2])
            ->assertRedirect(route('admin.players.create'))
            ->assertSessionHasInput('forename', 'Jane');

        $this->assertDatabaseMissing('players', ['forename' => 'Jane']);
    }

    public function test_it_creates_a_player_when_the_nickname_field_is_not_sent_at_all(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.players.store'), ['forename' => 'No', 'surname' => 'Nickname', 'player_level' => 3])
            ->assertRedirect(route('admin.players.index'))
            ->assertSessionHasNoErrors();

        $this->assertNull(Player::sole()->nickname);
    }

    public function test_it_creates_the_player_with_the_create_player_action(): void
    {
        $this->actingAsAdministrator();
        CreatePlayerAction::shouldRun()
            ->once()
            ->withArgs(fn (string $forename, string $surname, ?string $nickname, int $playerLevel, int $missedGames) => [$forename, $surname, $nickname, $playerLevel, $missedGames] === ['Jane', 'Doe', null, 4, 2])
            ->andReturn(Player::factory()->make());

        $this->post(route('admin.players.store'), ['forename' => 'Jane', 'surname' => 'Doe', 'nickname' => '', 'player_level' => 4, 'missed_games' => 2])
            ->assertRedirect(route('admin.players.index'));
    }
}

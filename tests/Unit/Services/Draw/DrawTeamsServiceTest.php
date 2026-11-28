<?php

namespace Tests\Unit\Services\Draw;

use App\Models\Player;
use App\Services\Draw\DrawTeamsService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DrawTeamsServiceTest extends TestCase
{
    public function test_it_splits_an_even_number_of_players_into_equal_teams(): void
    {
        $players = Player::factory()->count(8)->create(['player_level' => 5]);

        $result = (new DrawTeamsService)->draw(new Collection($players->map->toArray()));

        $this->assertCount(4, $result['A']['players']);
        $this->assertCount(4, $result['B']['players']);
        $this->assertSame(20, $result['A']['level']);
        $this->assertSame(20, $result['B']['level']);
    }

    public function test_it_gives_team_a_the_extra_player_when_the_number_is_odd(): void
    {
        $players = Player::factory()->count(7)->create(['player_level' => 5]);

        $result = (new DrawTeamsService)->draw(new Collection($players->map->toArray()));

        $this->assertCount(4, $result['A']['players']);
        $this->assertCount(3, $result['B']['players']);
    }

    public function test_it_neither_loses_nor_duplicates_players(): void
    {
        $players = Player::factory()->count(10)->create();

        $result = (new DrawTeamsService)->draw(new Collection($players->map->toArray()));

        $drawnIds = collect($result['A']['players'])->pluck('id')
            ->merge(collect($result['B']['players'])->pluck('id'))
            ->sort()
            ->values();
        $this->assertEquals($players->pluck('id')->sort()->values(), $drawnIds);
    }

    public function test_it_reports_each_teams_total_level(): void
    {
        $players = Player::factory()->count(6)->sequence(
            ['player_level' => 1],
            ['player_level' => 2],
            ['player_level' => 3],
            ['player_level' => 4],
            ['player_level' => 5],
            ['player_level' => 6],
        )->create();

        $result = (new DrawTeamsService)->draw(new Collection($players->map->toArray()));

        $this->assertSame($result['A']['players']->sum('player_level'), $result['A']['level']);
        $this->assertSame($result['B']['players']->sum('player_level'), $result['B']['level']);
        $this->assertSame(21, $result['A']['level'] + $result['B']['level']);
    }

    public function test_it_balances_levels_within_the_tolerance_when_a_balanced_split_exists(): void
    {
        $players = Player::factory()->count(8)->sequence(
            ['player_level' => 1],
            ['player_level' => 1],
            ['player_level' => 1],
            ['player_level' => 1],
            ['player_level' => 10],
            ['player_level' => 10],
            ['player_level' => 10],
            ['player_level' => 10],
        )->create();

        $result = (new DrawTeamsService)->draw(new Collection($players->map->toArray()));

        $this->assertLessThanOrEqual(5, abs($result['A']['level'] - $result['B']['level']));
    }

    public function test_it_returns_the_unshuffled_split_when_no_tries_are_allowed(): void
    {
        $players = Player::factory()->count(8)->sequence(
            ['player_level' => 1],
            ['player_level' => 1],
            ['player_level' => 1],
            ['player_level' => 1],
            ['player_level' => 10],
            ['player_level' => 10],
            ['player_level' => 10],
            ['player_level' => 10],
        )->create();

        $result = (new DrawTeamsService)->draw(new Collection($players->map->toArray()), 0);

        $this->assertSame($players->take(4)->pluck('id')->all(), $result['A']['players']->pluck('id')->all());
        $this->assertSame($players->skip(4)->pluck('id')->all(), $result['B']['players']->pluck('id')->all());
        $this->assertSame(4, $result['A']['level']);
        $this->assertSame(40, $result['B']['level']);
    }

    public function test_it_returns_a_valid_split_when_no_balanced_split_exists(): void
    {
        $players = Player::factory()->count(2)->sequence(
            ['player_level' => 1],
            ['player_level' => 10],
        )->create();

        $result = (new DrawTeamsService)->draw(new Collection($players->map->toArray()));

        $drawnIds = collect($result['A']['players'])->pluck('id')
            ->merge(collect($result['B']['players'])->pluck('id'))
            ->sort()
            ->values();
        $this->assertCount(1, $result['A']['players']);
        $this->assertCount(1, $result['B']['players']);
        $this->assertSame(9, abs($result['A']['level'] - $result['B']['level']));
        $this->assertEquals($players->pluck('id')->sort()->values(), $drawnIds);
    }

    public function test_it_works_with_a_single_player(): void
    {
        $player = Player::factory()->create(['player_level' => 4]);

        $result = (new DrawTeamsService)->draw(new Collection([$player->toArray()]));

        $this->assertCount(1, $result['A']['players']);
        $this->assertCount(0, $result['B']['players']);
        $this->assertSame(4, $result['A']['level']);
        $this->assertSame(0, $result['B']['level']);
    }

    public function test_it_works_with_no_players(): void
    {
        $result = (new DrawTeamsService)->draw(new Collection);

        $this->assertCount(0, $result['A']['players']);
        $this->assertCount(0, $result['B']['players']);
        $this->assertSame(0, $result['A']['level']);
        $this->assertSame(0, $result['B']['level']);
    }

    public function test_it_accepts_player_models(): void
    {
        $players = Player::factory()->count(4)->create(['player_level' => 3]);

        $result = (new DrawTeamsService)->draw($players);

        $this->assertCount(2, $result['A']['players']);
        $this->assertCount(2, $result['B']['players']);
        $this->assertSame(6, $result['A']['level']);
    }
}

<?php

namespace Tests\Unit\Services\Draw;

use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use App\Services\Draw\WeeklyDrawService;
use Tests\TestCase;

class WeeklyDrawServiceTest extends TestCase
{
    public function test_a_redraw_starts_the_selection_from_a_random_position_while_a_normal_draw_keeps_the_order(): void
    {
        $season = Season::factory()->create();
        $match = FootballMatch::factory()->for($season)->create(['player_of_match_id' => null]);
        $players = Player::factory()->count(8)->sequence(fn ($sequence) => ['forename' => 'P', 'surname' => 'Player'.$sequence->index])->create(['missed_games' => 2, 'player_level' => 5]);
        foreach ($players as $player) {
            MatchPlayer::factory()->played()->for($match, 'match')->for($season)->for($player)->create();
        }
        $inputOrder = $players->pluck('id')->all();
        mt_srand(99);
        $offset = rand(0, 7);
        $this->assertGreaterThan(0, $offset);

        $normal = app(WeeklyDrawService::class)->draw($players, $inputOrder, false);
        mt_srand(99);
        $redrawn = app(WeeklyDrawService::class)->draw($players, $inputOrder, true);

        $this->assertSame($inputOrder, $normal['guaranteed']->pluck('id')->all());
        $this->assertSame(
            array_merge(array_slice($inputOrder, $offset), array_slice($inputOrder, 0, $offset)),
            $redrawn['guaranteed']->pluck('id')->all(),
        );
    }

    public function test_it_lists_the_drawn_player_ids_by_team_and_the_reasons_to_keep(): void
    {
        [$a, $b, $c] = Player::factory()->count(3)->create();
        $b->guaranteed_reasons = ['Missed games (2)'];
        $teams = [
            'A' => ['players' => collect([$a]), 'level' => 1],
            'B' => ['players' => collect([$b]), 'level' => 1],
            'reserves' => collect([$c]),
        ];

        $service = app(WeeklyDrawService::class);

        $this->assertSame(['salmons' => [$a->id], 'lemons' => [$b->id], 'reserves' => [$c->id]], $service->lineupIds($teams));
        $this->assertSame([$b->id => ['Missed games (2)']], $service->reasonsByPlayer($teams));
    }
}

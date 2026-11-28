<?php

namespace Tests\Unit\Actions\Matches;

use App\Actions\Matches\DeleteMatchAction;
use App\Models\FootballMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\Season;
use Tests\TestCase;

class DeleteMatchActionTest extends TestCase
{
    public function test_it_deletes_the_match_and_its_appearances_but_not_other_matches_or_players(): void
    {
        $season = Season::factory()->create();
        $doomed = FootballMatch::factory()->for($season)->create();
        $kept = FootballMatch::factory()->for($season)->create();
        $player = Player::factory()->create();
        MatchPlayer::factory()->played()->for($doomed, 'match')->for($season)->for($player)->create();
        MatchPlayer::factory()->played()->for($kept, 'match')->for($season)->for($player)->create();

        DeleteMatchAction::run(match: $doomed);

        $this->assertModelMissing($doomed);
        $this->assertSame(0, MatchPlayer::where('match_id', $doomed->id)->count());
        $this->assertModelExists($kept);
        $this->assertSame(1, MatchPlayer::where('match_id', $kept->id)->count());
        $this->assertModelExists($player);
    }
}

<?php

namespace Tests\Unit\Actions\Player;

use App\Actions\Player\DeletePlayerAction;
use App\Models\Player;
use Tests\TestCase;

class DeletePlayerActionTest extends TestCase
{
    public function test_it_deletes_only_the_given_player(): void
    {
        $doomed = Player::factory()->create();
        $kept = Player::factory()->create();

        DeletePlayerAction::run(player: $doomed);

        $this->assertModelMissing($doomed);
        $this->assertModelExists($kept);
    }
}

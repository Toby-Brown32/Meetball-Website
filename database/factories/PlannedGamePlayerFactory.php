<?php

namespace Database\Factories;

use App\Enums\DraftSlotEnum;
use App\Models\PlannedGame;
use App\Models\PlannedGamePlayer;
use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlannedGamePlayer>
 */
class PlannedGamePlayerFactory extends Factory
{
    protected $model = PlannedGamePlayer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'planned_game_id' => PlannedGame::factory(),
            'player_id' => Player::factory(),
            'slot' => DraftSlotEnum::SALMONS,
            'position' => 0,
        ];
    }

    public function salmons(): static
    {
        return $this->state(['slot' => DraftSlotEnum::SALMONS]);
    }

    public function lemons(): static
    {
        return $this->state(['slot' => DraftSlotEnum::LEMONS]);
    }

    public function reserve(): static
    {
        return $this->state(['slot' => DraftSlotEnum::RESERVE]);
    }
}

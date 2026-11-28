<?php

namespace Database\Factories;

use App\Models\PlannedGame;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlannedGame>
 */
class PlannedGameFactory extends Factory
{
    protected $model = PlannedGame::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'game_on' => $this->faker->unique()->dateTimeBetween('+1 day', '+5 years')->format('Y-m-d'),
            'match_id' => null,
        ];
    }

    public function finalised(): static
    {
        return $this->state(['match_id' => \App\Models\FootballMatch::factory()]);
    }
}

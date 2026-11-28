<?php

namespace App\Models;

use App\Enums\DraftSlotEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $planned_game_id
 * @property int $player_id
 * @property DraftSlotEnum $slot
 * @property int $position
 * @property list<string>|null $reasons
 */
class PlannedGamePlayer extends BaseModel
{
    /** @use HasFactory<\Database\Factories\PlannedGamePlayerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planned_game_id' => 'int',
            'player_id' => 'int',
            'slot' => DraftSlotEnum::class,
            'position' => 'int',
            'reasons' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PlannedGame, $this> */
    public function plannedGame(): BelongsTo
    {
        return $this->belongsTo(PlannedGame::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}

<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property CarbonImmutable $game_on
 * @property int|null $match_id
 */
class PlannedGame extends BaseModel
{
    /** @use HasFactory<\Database\Factories\PlannedGameFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'game_on' => 'immutable_date',
            'match_id' => 'int',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function isFinalised(): bool
    {
        return $this->match_id !== null;
    }

    /** @return HasMany<PlannedGamePlayer, $this> */
    public function players(): HasMany
    {
        return $this->hasMany(PlannedGamePlayer::class)->orderBy('position');
    }

    /** @return BelongsTo<FootballMatch, $this> */
    public function match(): BelongsTo
    {
        return $this->belongsTo(FootballMatch::class, 'match_id');
    }
}

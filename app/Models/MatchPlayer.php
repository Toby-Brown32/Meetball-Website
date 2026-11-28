<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string|null $team
 */
class MatchPlayer extends BaseModel
{
    /** @use HasFactory<\Database\Factories\MatchPlayerFactory> */
    use HasFactory;

    protected $table = 'match_player';

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'played' => 'bool',
        'reserve' => 'bool',
        'player_of_match' => 'bool',
        'goals' => 'int',
        'assists' => 'int',
        'match_id' => 'int',
        'player_id' => 'int',
        'season_id' => 'int',
    ];

    /** @return BelongsTo<FootballMatch, $this> */
    public function match(): BelongsTo
    {
        return $this->belongsTo(FootballMatch::class, 'match_id');
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }
}

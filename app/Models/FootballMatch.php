<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $season_id
 * @property int|null $player_of_match_id
 */
class FootballMatch extends BaseModel
{
    /** @use HasFactory<\Database\Factories\FootballMatchFactory> */
    use HasFactory;

    protected $table = 'matches';

    /** @return BelongsTo<Season, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /** @return BelongsToMany<Player, $this> */
    public function players(): BelongsToMany
    {
        return $this->belongsToMany(Player::class, 'match_player', 'match_id', 'player_id')->withPivot([
            'team',
            'played',
            'reserve',
            'goals',
            'assists',
            'player_of_match',
            'season_id',
        ]);
    }

    /** @return BelongsTo<Player, $this> */
    public function playerOfTheMatch(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_of_match_id');
    }
}

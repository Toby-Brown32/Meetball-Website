<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $missed_games
 * @property bool $guaranteed Set by the weekly draw.
 * @property array<int, string> $guaranteed_reasons Set by the weekly draw.
 * @property string|null $guaranteed_reason Set by the weekly draw.
 * @property bool $is_reserve_overflow Set by the weekly draw.
 * @property-read object{team: string|null, played: int|bool, reserve: int|bool, goals: int, assists: int, player_of_match: int|bool, season_id: int} $pivot The appearance row when loaded through a match.
 */
class Player extends BaseModel
{
    /** @use HasFactory<\Database\Factories\PlayerFactory> */
    use HasFactory;

    /** @return BelongsToMany<FootballMatch, $this> */
    public function matches(): BelongsToMany
    {
        return $this->belongsToMany(FootballMatch::class, 'match_player', 'player_id', 'match_id')->withPivot([
            'team',
            'played',
            'reserve',
            'goals',
            'assists',
            'player_of_match',
            'season_id',
        ]);
    }

    /** @return HasMany<FootballMatch, $this> */
    public function playerOfTheMatch(): HasMany
    {
        return $this->hasMany(FootballMatch::class, 'player_of_match_id');
    }

    /** @return HasOne<User, $this> */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }
}

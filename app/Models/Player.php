<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property bool $guaranteed Set by the weekly draw.
 * @property array<int, string> $guaranteed_reasons Set by the weekly draw.
 * @property string|null $guaranteed_reason Set by the weekly draw.
 * @property bool $is_reserve_overflow Set by the weekly draw.
 */
class Player extends Model
{
    use HasFactory;

    protected $fillable = ['forename', 'surname', 'nickname', 'player_level', 'missed_games'];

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

    public function playerOfTheMatch(): HasMany
    {
        return $this->hasMany(FootballMatch::class, 'player_of_match_id');
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }
}

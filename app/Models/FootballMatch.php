<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FootballMatch extends BaseModel
{
    use HasFactory;

    protected $table = 'matches';

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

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

    public function playerOfTheMatch(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_of_match_id');
    }
}

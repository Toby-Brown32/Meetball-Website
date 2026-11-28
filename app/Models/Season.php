<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Season extends BaseModel
{
    use HasFactory;

    /**
     * Get the matches for the season.
     */
    public function matches(): HasMany
    {
        return $this->hasMany(FootballMatch::class);
    }
}

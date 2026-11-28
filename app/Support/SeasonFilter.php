<?php

namespace App\Support;

class SeasonFilter
{
    /**
     * Turns the season value from a request ('all', a season id, or nothing) into a season id,
     * or null for all seasons. Anything that is not an id (including nothing) matches no season.
     */
    public static function fromInput(mixed $value): ?int
    {
        if ($value === 'all') {
            return null;
        }

        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return (int) $value;
        }

        return 0;
    }
}

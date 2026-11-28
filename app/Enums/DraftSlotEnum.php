<?php

namespace App\Enums;

enum DraftSlotEnum: string
{
    case SALMONS = 'salmons';
    case LEMONS = 'lemons';
    case RESERVE = 'reserve';

    public function label(): string
    {
        return match ($this) {
            self::SALMONS => 'Salmons',
            self::LEMONS => 'Lemons',
            self::RESERVE => 'Reserves',
        };
    }
}

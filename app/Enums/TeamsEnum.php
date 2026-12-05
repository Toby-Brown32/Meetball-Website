<?php

namespace App\Enums;

enum TeamsEnum: string
{
    case LES_BLEUS = 'Les Bleus';
    case SALMONS = 'Salmons';
    case LEMONS = 'Lemons';
    case GREENS = 'Greens';

    /**
     * The team at a position when the four team colours are cycled in order: Salmons, Lemons, Les Bleus, Greens.
     */
    public static function cycle(int $position): self
    {
        return self::matchOrder()[$position % 4];
    }

    /**
     * @return list<self>
     */
    public static function matchOrder(): array
    {
        return [self::SALMONS, self::LEMONS, self::LES_BLEUS, self::GREENS];
    }

    public function goalsColumn(): string
    {
        return match ($this) {
            self::SALMONS => 'salmon_goals',
            self::LEMONS => 'lemon_goals',
            self::LES_BLEUS => 'bleu_goals',
            self::GREENS => 'green_goals',
        };
    }

    public function fillClasses(): string
    {
        return match ($this) {
            self::SALMONS => 'bg-team-salmons text-ink',
            self::LEMONS => 'bg-team-lemons text-ink',
            self::LES_BLEUS => 'bg-team-bleus text-ink',
            self::GREENS => 'bg-team-greens text-ink',
        };
    }

    public function textClasses(): string
    {
        return match ($this) {
            self::SALMONS => 'text-team-salmons',
            self::LEMONS => 'text-team-lemons',
            self::LES_BLEUS => 'text-team-bleus',
            self::GREENS => 'text-team-greens',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::SALMONS => 'bg-team-salmons',
            self::LEMONS => 'bg-team-lemons',
            self::LES_BLEUS => 'bg-team-bleus',
            self::GREENS => 'bg-team-greens',
        };
    }

    public function borderClasses(): string
    {
        return match ($this) {
            self::SALMONS => 'border-team-salmons',
            self::LEMONS => 'border-team-lemons',
            self::LES_BLEUS => 'border-team-bleus',
            self::GREENS => 'border-team-greens',
        };
    }
}

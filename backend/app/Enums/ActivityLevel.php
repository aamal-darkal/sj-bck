<?php

namespace App\Enums;

/**
 * How much movement a place or service needs, from the least to the most.
 */
enum ActivityLevel: string
{
    case Calm = 'calm';
    case Normal = 'normal';
    case Active = 'active';

    public function rank(): int
    {
        return array_search($this, self::cases(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Calm => 'هادئ',
            self::Normal => 'عادي',
            self::Active => 'حركي',
        };
    }
}

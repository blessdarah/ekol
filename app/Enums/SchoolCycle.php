<?php

namespace App\Enums;

/**
 * The stage a level belongs to, listed in the order students climb them.
 */
enum SchoolCycle: string
{
    case Nursery = 'nursery';
    case Primary = 'primary';
    case Secondary = 'secondary';
    case HighSchool = 'high_school';

    public function section(): SchoolSection
    {
        return match ($this) {
            self::Nursery => SchoolSection::Nursery,
            self::Primary => SchoolSection::Primary,
            self::Secondary, self::HighSchool => SchoolSection::Secondary,
        };
    }

    /**
     * Where the cycle stands in the climb, from 0.
     */
    public function position(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    /**
     * @return list<string>
     */
    public static function assessed(): array
    {
        return array_values(array_map(
            fn (self $cycle) => $cycle->value,
            array_filter(self::cases(), fn (self $cycle) => $cycle->section()->isAssessed()),
        ));
    }
}

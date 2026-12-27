<?php

namespace App\Enums;

/**
 * A part of a school with its own way of working. A school runs one or
 * several; a class belongs to the section of its level's cycle.
 */
enum SchoolSection: string
{
    case Nursery = 'nursery';
    case Primary = 'primary';
    case Secondary = 'secondary';

    public function label(): string
    {
        return match ($this) {
            self::Nursery => __('Nursery'),
            self::Primary => __('Primary'),
            self::Secondary => __('Secondary school'),
        };
    }

    /**
     * Whether one class teacher takes the class's subjects. Elsewhere a
     * form master follows the class and each subject has its teacher.
     */
    public function hasClassTeacher(): bool
    {
        return $this !== self::Secondary;
    }

    /**
     * Whether its classes sit assessments and get report cards.
     */
    public function isAssessed(): bool
    {
        return $this !== self::Nursery;
    }

    /**
     * The chosen sections, each once, in school order.
     *
     * @param  array<int, string>  $values
     * @return list<string>
     */
    public static function inOrder(array $values): array
    {
        return array_values(array_filter(
            array_column(self::cases(), 'value'),
            fn (string $value) => in_array($value, $values, true),
        ));
    }
}

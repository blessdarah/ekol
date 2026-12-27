<?php

namespace App\Enums;

/**
 * How a school-paid teacher's salary is worked out: one amount for the
 * month, or a rate for each period taught.
 */
enum PayBasis: string
{
    case Monthly = 'monthly';
    case PerPeriod = 'per_period';
}

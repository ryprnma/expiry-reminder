<?php

namespace App\Enums;

enum RenewalCycle: string
{
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case SemiAnnual = 'semi_annual';
    case Yearly = 'yearly';
    case TwoYears = 'two_years';
    case ThreeYears = 'three_years';
    case OneTime = 'one_time';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::Quarterly => 'Quarterly',
            self::SemiAnnual => 'Every 6 months',
            self::Yearly => 'Yearly',
            self::TwoYears => 'Every 2 years',
            self::ThreeYears => 'Every 3 years',
            self::OneTime => 'One-time',
        };
    }
}

<?php

namespace App\Enums;

enum ExpiryStatus: string
{
    case Safe = 'safe';
    case ExpiringSoon = 'expiring_soon';
    case Expired = 'expired';
    case NoDate = 'no_date';

    public function label(): string
    {
        return match ($this) {
            self::Safe => 'Safe',
            self::ExpiringSoon => 'Expiring soon',
            self::Expired => 'Expired',
            self::NoDate => 'No date yet',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Safe => 'check',
            self::ExpiringSoon, self::NoDate => 'clock',
            self::Expired => 'expired',
        };
    }
}

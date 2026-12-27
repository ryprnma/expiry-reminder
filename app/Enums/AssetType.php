<?php

namespace App\Enums;

enum AssetType: string
{
    case Ssl = 'ssl';
    case Domain = 'domain';
    case Subscription = 'subscription';

    public function label(): string
    {
        return match ($this) {
            self::Ssl => 'SSL',
            self::Domain => 'Domain',
            self::Subscription => 'Subscription',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Ssl => 'Date read from the server',
            self::Domain => 'Date entered by hand',
            self::Subscription => 'Software, licences, hosting',
        };
    }
}

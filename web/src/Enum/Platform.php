<?php

namespace App\Enum;

enum Platform: string
{
    case Android = 'android';
    case Ios = 'ios';
    case Web = 'web';

    public function label(): string
    {
        return match ($this) {
            self::Android => 'Android',
            self::Ios => 'iPhone',
            self::Web => 'Navigateur',
        };
    }
}

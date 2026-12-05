<?php

namespace App\Enum;

enum Profile: string
{
    case HighSchool = 'lyceen';
    case Student = 'etudiant';
    case Worker = 'actif';
    case Other = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::HighSchool => 'Lycéen·ne',
            self::Student => 'Étudiant·e',
            self::Worker => 'En activité',
            self::Other => 'Autre',
        };
    }
}

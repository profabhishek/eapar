<?php

namespace App\Enums;

enum ServiceGroup: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case Local = 'LOCAL';

    public function label(): string
    {
        return match ($this) {
            self::A => 'Group A',
            self::B => 'Group B',
            self::C => 'Group C',
            self::Local => 'Locally engaged staff (Missions)',
        };
    }
}

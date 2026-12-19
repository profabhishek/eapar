<?php

namespace App\Enums;

enum OfficeType: string
{
    case Headquarters = 'headquarters';
    case RegionalOffice = 'regional_office';
    case Mission = 'mission';

    public function label(): string
    {
        return match ($this) {
            self::Headquarters => 'Headquarters',
            self::RegionalOffice => 'Regional Office',
            self::Mission => 'Mission / Post / Cultural Centre abroad',
        };
    }
}

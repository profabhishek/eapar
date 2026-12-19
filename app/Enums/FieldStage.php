<?php

namespace App\Enums;

/** Which person fills a custom form field. */
enum FieldStage: string
{
    case Employee = 'employee';
    case Reporting = 'reporting';
    case Reviewing = 'reviewing';

    public function label(): string
    {
        return match ($this) {
            self::Employee => 'Employee (self-appraisal)',
            self::Reporting => 'Reporting Officer',
            self::Reviewing => 'Reviewing Officer',
        };
    }
}

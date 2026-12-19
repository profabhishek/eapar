<?php

namespace App\Enums;

enum Role: string
{
    case Employee = 'employee';
    case Admin = 'admin';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::Employee => 'Employee',
            self::Admin => 'Administration Section',
            self::SuperAdmin => 'Super Admin',
        };
    }
}

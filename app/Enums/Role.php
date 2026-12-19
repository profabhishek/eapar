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
            self::Admin => 'Admin Section',
            self::SuperAdmin => 'Admin Section (Super Admin)',
        };
    }
}

<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Principal = 'principal';
    case Teacher = 'teacher';
    case Accounts = 'accounts';
    case Parent = 'parent';

    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Principal => 'Principal',
            self::Teacher => 'Teacher',
            self::Accounts => 'Accounts',
            self::Parent => 'Student/Parent',
        };
    }
}

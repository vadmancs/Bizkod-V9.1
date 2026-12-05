<?php

namespace App\Enums;

enum UserRole: string
{
    case Tourist = 'tourist';
    case Guide = 'guide';
    case Agency = 'agency';
    case Admin = 'admin';

    /**
     * Roles a visitor may choose on the public registration form.
     * Agency and admin accounts are never self-assigned.
     *
     * @return list<string>
     */
    public static function selfAssignable(): array
    {
        return [self::Tourist->value, self::Guide->value];
    }
}

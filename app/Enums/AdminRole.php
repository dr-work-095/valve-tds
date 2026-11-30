<?php

namespace App\Enums;

enum AdminRole: string
{
    case Admin = 'admin';
    case Sales = 'sales';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}

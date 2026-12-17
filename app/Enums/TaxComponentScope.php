<?php

namespace App\Enums;

enum TaxComponentScope: string
{
    case IntraState = 'intra_state';
    case InterState = 'inter_state';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::IntraState => 'Intra-state (Local)',
            self::InterState => 'Inter-state',
            self::All => 'All supplies',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $scope): string => $scope->value, self::cases());
    }
}

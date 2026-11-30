<?php

namespace App\Enums;

enum TenantPlan: string
{
    case Monthly = 'monthly';
    case SixMonth = 'six_month';
    case Annual = 'annual';
    case Trial = 'trial';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::SixMonth => '6 months',
            self::Annual => 'Annual',
            self::Trial => 'Trial',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $plan): string => $plan->value, self::cases());
    }
}

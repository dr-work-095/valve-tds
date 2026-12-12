<?php

namespace App\Enums;

enum SalesLineFulfilmentStatus: string
{
    case Pending = 'pending';
    case PartiallyDelivered = 'partially_delivered';
    case Delivered = 'delivered';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Not sent',
            self::PartiallyDelivered => 'Partly sent',
            self::Delivered => 'Fully sent',
            self::Closed => 'Closed (remaining not to send)',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
            self::PartiallyDelivered => 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
            self::Delivered => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
            self::Closed => 'bg-amber-50 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
        };
    }

    public static function fromValue(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Pending;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $s): string => $s->value, self::cases());
    }

    public static function pendingQuantityFor(float $ordered, float $delivered, self $current): float
    {
        return $current === self::Closed ? 0.0 : max(0.0, round($ordered - $delivered, 3));
    }

    public static function determine(float $ordered, float $delivered, bool $allowOver): self
    {
        if ($delivered <= 0) {
            return self::Pending;
        }
        if ($allowOver ? $delivered >= $ordered - 0.0005 : $delivered >= $ordered - 0.0005) {
            return self::Delivered;
        }
        return self::PartiallyDelivered;
    }
}

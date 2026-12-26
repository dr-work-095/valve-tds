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
            self::Pending => 'badge badge-slate',
            self::PartiallyDelivered => 'badge badge-sky',
            self::Delivered => 'badge badge-emerald',
            self::Closed => 'badge badge-amber',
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

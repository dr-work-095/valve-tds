<?php

namespace App\Enums;

enum PurchaseLineReceivingStatus: string
{
    case Pending = 'pending';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Not received',
            self::PartiallyReceived => 'Partly received',
            self::Received => 'Fully received',
            self::Closed => 'Closed (remaining not to receive)',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'badge badge-slate',
            self::PartiallyReceived => 'badge badge-sky',
            self::Received => 'badge badge-emerald',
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

    public static function determine(float $ordered, float $received): self
    {
        if ($received <= 0) {
            return self::Pending;
        }
        if ($received >= $ordered - 0.0005) {
            return self::Received;
        }

        return self::PartiallyReceived;
    }
}

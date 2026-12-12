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
            self::Pending => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
            self::PartiallyReceived => 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
            self::Received => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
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

<?php

namespace App\Enums;

enum SalesOrderStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case InProduction = 'in_production';
    case OnHold = 'on_hold';
    case ProductionCompleted = 'production_completed';
    case UnderInspection = 'under_inspection';
    case ReadyForDispatch = 'ready_for_dispatch';
    case PartiallyDispatched = 'partially_dispatched';
    case Dispatched = 'dispatched';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Approved => 'Approved',
            self::InProduction => 'In Production',
            self::OnHold => 'On Hold',
            self::ProductionCompleted => 'Production Completed',
            self::UnderInspection => 'QC / Testing',
            self::ReadyForDispatch => 'Ready for Dispatch',
            self::PartiallyDispatched => 'Partially Dispatched',
            self::Dispatched => 'Dispatched',
            self::Delivered => 'Delivered / Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'badge badge-slate',
            self::Approved => 'badge badge-blue',
            self::InProduction => 'badge badge-indigo',
            self::OnHold => 'badge badge-amber',
            self::ProductionCompleted => 'badge badge-cyan',
            self::UnderInspection => 'badge badge-purple',
            self::ReadyForDispatch => 'badge badge-teal',
            self::PartiallyDispatched => 'badge badge-sky',
            self::Dispatched => 'badge badge-emerald',
            self::Delivered => 'badge badge-emerald-strong',
            self::Cancelled => 'badge badge-red',
        };
    }

    public function stageGroup(): string
    {
        return match ($this) {
            self::Draft => 'draft',
            self::Dispatched, self::Delivered => 'fulfilled',
            self::Cancelled => 'cancelled',
            default => 'open_confirmed',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Approved, self::Cancelled],
            self::Approved => [
                self::InProduction,
                self::ReadyForDispatch,
                self::Delivered,
                self::OnHold,
                self::Cancelled,
            ],
            self::InProduction => [
                self::ProductionCompleted,
                self::OnHold,
                self::Cancelled,
            ],
            self::OnHold => [
                self::Approved,
                self::InProduction,
                self::ProductionCompleted,
                self::UnderInspection,
                self::ReadyForDispatch,
                self::Cancelled,
            ],
            self::ProductionCompleted => [
                self::UnderInspection,
                self::ReadyForDispatch,
                self::OnHold,
                self::Cancelled,
            ],
            self::UnderInspection => [
                self::ReadyForDispatch,
                self::InProduction,
                self::OnHold,
                self::Cancelled,
            ],
            self::ReadyForDispatch => [
                self::PartiallyDispatched,
                self::Dispatched,
                self::OnHold,
                self::Cancelled,
            ],
            self::PartiallyDispatched => [
                self::Dispatched,
                self::OnHold,
            ],
            self::Dispatched => [
                self::Delivered,
            ],
            self::Delivered, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function canCreatePurchaseOrder(): bool
    {
        return in_array($this, [
            self::Approved,
            self::InProduction,
            self::ProductionCompleted,
            self::UnderInspection,
            self::ReadyForDispatch,
            self::OnHold,
        ], true);
    }

    public static function fromValue(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Draft;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }

    /**
     * @return list<string>
     */
    public static function openConfirmedValues(): array
    {
        return [
            self::Approved->value,
            self::InProduction->value,
            self::OnHold->value,
            self::ProductionCompleted->value,
            self::UnderInspection->value,
            self::ReadyForDispatch->value,
            self::PartiallyDispatched->value,
        ];
    }

    /**
     * @return list<string>
     */
    public static function fulfilledValues(): array
    {
        return [
            self::Dispatched->value,
            self::Delivered->value,
        ];
    }

    /**
     * @return list<string>
     */
    public static function confirmedValues(): array
    {
        return array_values(array_merge(self::openConfirmedValues(), self::fulfilledValues()));
    }
}

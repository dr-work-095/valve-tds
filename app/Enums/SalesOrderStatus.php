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
            self::Draft => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
            self::Approved => 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300',
            self::InProduction => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300',
            self::OnHold => 'bg-amber-50 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
            self::ProductionCompleted => 'bg-cyan-50 text-cyan-700 dark:bg-cyan-950/60 dark:text-cyan-300',
            self::UnderInspection => 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300',
            self::ReadyForDispatch => 'bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300',
            self::PartiallyDispatched => 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
            self::Dispatched => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
            self::Delivered => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200',
            self::Cancelled => 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300',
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

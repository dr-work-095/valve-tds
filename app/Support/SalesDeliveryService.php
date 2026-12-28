<?php

namespace App\Support;

use App\Enums\SalesLineFulfilmentStatus;
use App\Enums\SalesOrderStatus;
use App\Models\SalesDelivery;
use App\Models\SalesOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesDeliveryService
{
    public function __construct(private SalesDeliveryNumberGenerator $gen) {}

    public function record(SalesOrder $order, array $data): SalesDelivery
    {
        return DB::connection('tenant')->transaction(function () use ($order, $data) {
            $locked = SalesOrder::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $this->ensureCanDeliver($locked);
            $settings = DeliveryReceivingSettings::get();
            $lines = $data['lines'] ?? [];
            if ($lines === []) {
                throw ValidationException::withMessages(['lines' => 'Enter quantity sent for at least one item.']);
            }
            $items = $locked->items()->lockForUpdate()->get()->keyBy('id');
            $prepared = [];
            foreach ($lines as $line) {
                $item = $items->get((int) $line['item_id']);
                if (! $item) {
                    throw ValidationException::withMessages(['lines' => 'One item does not belong to this sales order.']);
                }
                $qty = round((float) $line['quantity'], 3);
                if ($qty <= 0) {
                    continue;
                }
                if (SalesLineFulfilmentStatus::fromValue($item->fulfilment_status) === SalesLineFulfilmentStatus::Closed) {
                    throw ValidationException::withMessages(['lines' => "Item {$item->line_number} is closed. Remaining quantity will not be sent."]);
                }
                $allowed = $this->maxAllowed((float) $item->quantity, $settings);
                if ((float) $item->delivered_quantity + $qty > $allowed + 0.0005) {
                    $msg = $settings['allow_over_delivery']
                        ? "Sent quantity for item {$item->line_number} is more than allowed. Maximum is {$allowed} {$item->unit}."
                        : "Sent quantity for item {$item->line_number} is more than ordered quantity ({$item->quantity} {$item->unit}).";
                    throw ValidationException::withMessages(['lines' => $msg]);
                }
                $prepared[] = [$item, $qty];
            }
            if ($prepared === []) {
                throw ValidationException::withMessages(['lines' => 'Enter quantity sent for at least one item.']);
            }
            $year = (int) date('Y', strtotime($data['delivery_date']));
            $delivery = SalesDelivery::create(['sales_order_id' => $locked->getKey(), 'delivery_number' => $this->gen->next($year), 'delivery_date' => $data['delivery_date'], 'challan_number' => $data['challan_number'] ?? null, 'transporter' => $data['transporter'] ?? null, 'notes' => $data['notes'] ?? null, 'created_by_user_id' => (int) Auth::guard('web')->id()]);
            foreach ($prepared as [$item,$qty]) {
                $delivery->items()->create(['sales_order_item_id' => $item->getKey(), 'quantity' => $qty]);
                $newQty = round((float) $item->delivered_quantity + $qty, 3);
                $item->update(['delivered_quantity' => $newQty, 'fulfilment_status' => SalesLineFulfilmentStatus::determine((float) $item->quantity, $newQty, $settings['allow_over_delivery'])->value]);
            }
            $this->syncOrderStatus($locked->fresh('items'));

            return $delivery;
        });
    }

    public function closeLine(SalesOrder $order, int $itemId): void
    {
        DB::connection('tenant')->transaction(function () use ($order, $itemId) {
            $locked = SalesOrder::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $this->ensureCanDeliver($locked);
            $item = $locked->items()->whereKey($itemId)->lockForUpdate()->firstOrFail();
            if (SalesLineFulfilmentStatus::fromValue($item->fulfilment_status) === SalesLineFulfilmentStatus::Delivered) {
                return;
            }
            $item->update(['fulfilment_status' => SalesLineFulfilmentStatus::Closed->value]);
            $this->syncOrderStatus($locked->fresh('items'));
        });
    }

    private function ensureCanDeliver(SalesOrder $order): void
    {
        if (in_array($order->status, [SalesOrderStatus::Draft->value, SalesOrderStatus::Cancelled->value, SalesOrderStatus::Delivered->value], true)) {
            throw ValidationException::withMessages(['sales_order' => 'Delivery can be recorded only for approved sales orders.']);
        }
        if ($order->status === SalesOrderStatus::InProduction->value) {
            throw ValidationException::withMessages(['sales_order' => 'Delivery cannot be recorded while the sales order is in production. Complete production before recording delivery.']);
        }
        if ($order->status === SalesOrderStatus::OnHold->value) {
            throw ValidationException::withMessages(['sales_order' => 'This order is on hold. Remove hold before recording delivery.']);
        }
    }

    private function maxAllowed(float $ordered, array $settings): float
    {
        if (! $settings['allow_over_delivery'] || $settings['over_delivery_limit_percent'] <= 0) {
            return $ordered;
        }

        return round($ordered + ($ordered * $settings['over_delivery_limit_percent'] / 100), 3);
    }

    private function syncOrderStatus(SalesOrder $order): void
    {
        $items = $order->items;
        if ($items->isEmpty()) {
            return;
        }
        $allDone = $items->every(fn ($i) => in_array($i->fulfilment_status, [SalesLineFulfilmentStatus::Delivered->value, SalesLineFulfilmentStatus::Closed->value], true));
        $anySent = $items->some(fn ($i) => (float) $i->delivered_quantity > 0);
        $current = SalesOrderStatus::fromValue($order->status);
        if (in_array($current, [SalesOrderStatus::Draft, SalesOrderStatus::Cancelled, SalesOrderStatus::Delivered, SalesOrderStatus::OnHold, SalesOrderStatus::InProduction], true)) {
            return;
        }
        $target = null;
        if ($allDone) {
            if ($items->some(fn ($i) => $i->fulfilment_status === SalesLineFulfilmentStatus::Delivered->value)) {
                $target = SalesOrderStatus::Dispatched;
            } else {
                return;
            }
        } elseif ($anySent) {
            $target = SalesOrderStatus::PartiallyDispatched;
        }
        if (! $target || $current === $target) {
            return;
        }

        if (in_array($current, [
            SalesOrderStatus::Approved,
            SalesOrderStatus::ProductionCompleted,
            SalesOrderStatus::UnderInspection,
        ], true)) {
            if ($current->canTransitionTo(SalesOrderStatus::ReadyForDispatch)) {
                $order->update([
                    'status' => SalesOrderStatus::ReadyForDispatch->value,
                    'updated_by_user_id' => (int) Auth::guard('web')->id(),
                ]);
                $current = SalesOrderStatus::ReadyForDispatch;
            }
        }

        if ($current !== $target && $current->canTransitionTo($target)) {
            $order->update([
                'status' => $target->value,
                'updated_by_user_id' => (int) Auth::guard('web')->id(),
            ]);
        }
    }
}

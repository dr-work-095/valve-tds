@php
    $money = fn (mixed $value): string => number_format((float) $value, 2);
    $companyName = $company['company_name'] ?? tenant('company_name');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Order Reports — {{ ucfirst($tab) }}</title>
    <style>
        @page { margin: 12mm; }
        * { box-sizing: border-box; }
        body { color: #000; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.35; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .header { border-bottom: 1px solid #444; padding-bottom: 6px; margin-bottom: 10px; }
        .title { font-size: 16px; font-weight: 700; }
        .sub { font-size: 9px; color: #333; margin-top: 2px; }
        .kpis { margin-bottom: 12px; }
        .kpis td { border: 1px solid #ccc; padding: 6px 8px; width: 16.6%; vertical-align: top; }
        .kpi-label { font-size: 7px; text-transform: uppercase; color: #444; }
        .kpi-value { font-size: 12px; font-weight: 700; margin-top: 2px; }
        h2 { font-size: 11px; margin: 12px 0 4px; text-transform: uppercase; border-bottom: 1px solid #888; padding-bottom: 2px; }
        .data th { border-top: 1px solid #444; border-bottom: 1px solid #444; padding: 4px; font-size: 8px; text-align: left; text-transform: uppercase; }
        .data td { border-bottom: 1px solid #ddd; padding: 4px; vertical-align: top; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="title">{{ $companyName }} — Order Reports ({{ \Illuminate\Support\Str::headline($tab) }})</div>
                <div class="sub">Made on: {{ $generatedAt }} · Sales order status: {{ $filters['so_status'] }} · Purchase order status: {{ $filters['po_status'] }}</div>
            </td>
        </tr>
    </table>

    <table class="kpis">
        <tr>
            <td><div class="kpi-label">Approved Sales</div><div class="kpi-value">{{ $money($kpis['confirmed_sales_value']) }}</div><div>{{ $kpis['confirmed_sales_count'] }} sales orders</div></td>
            <td><div class="kpi-label">Approved Purchases</div><div class="kpi-value">{{ $money($kpis['approved_purchase_value']) }}</div><div>{{ $kpis['approved_purchase_count'] }} purchase orders</div></td>
            <td><div class="kpi-label">Late Sales Items</div><div class="kpi-value">{{ $kpis['overdue_sales_count'] }}</div><div>{{ $money($kpis['overdue_sales_value']) }}</div></td>
            <td><div class="kpi-label">Late Purchase Items</div><div class="kpi-value">{{ $kpis['overdue_purchase_count'] }}</div><div>{{ $money($kpis['overdue_purchase_value']) }}</div></td>
            <td><div class="kpi-label">Draft Orders Waiting</div><div class="kpi-value">{{ $kpis['draft_sales_count'] + $kpis['draft_purchase_count'] }}</div><div>Sales {{ $kpis['draft_sales_count'] }} / Purchase {{ $kpis['draft_purchase_count'] }}</div></td>
            <td><div class="kpi-label">Orders Waiting for Purchase</div><div class="kpi-value">{{ $kpis['uncovered_so_count'] }}</div><div>{{ $money($kpis['uncovered_so_value']) }}</div></td>
        </tr>
    </table>

    @if ($tab === 'overview')
        <h2>Sales Orders: Work Progress</h2>
        <table class="data">
            <thead><tr><th>Step</th><th class="right">Orders</th><th class="right">Total Value</th><th class="right">Average Days</th></tr></thead>
            <tbody>
                @foreach ($pipeline['funnel'] as $stage)
                    <tr><td>{{ $stage['label'] }}</td><td class="right">{{ $stage['count'] }}</td><td class="right">{{ $money($stage['value']) }}</td><td class="right">{{ $stage['avg_days'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($tab === 'sales')
        <h2>Monthly Sales Orders and Money Received</h2>
        <table class="data">
            <thead><tr><th>Month</th><th class="right">Draft</th><th class="right">Open</th><th class="right">Sent / Delivered</th><th class="right">Cancelled</th><th class="right">Final Total</th></tr></thead>
            <tbody>
            @foreach ($monthlyBook as $row)
                <tr><td>{{ $row['month_label'] }}</td><td class="right">{{ $row['draft_count'] }}</td><td class="right">{{ $row['open_count'] }}</td><td class="right">{{ $row['fulfilled_count'] }}</td><td class="right">{{ $row['cancelled_count'] }}</td><td class="right">{{ $money($row['grand_total']) }}</td></tr>
            @endforeach
            </tbody>
        </table>
        <h2>Sales GST Tax Register</h2>
        <table class="data">
            <thead><tr><th>Tax %</th><th class="right">Items</th><th class="right">Before Tax</th><th class="right">CGST</th><th class="right">SGST</th><th class="right">IGST</th><th class="right">Total Tax</th><th class="right">Final Total</th></tr></thead>
            <tbody>
                @foreach ($salesTaxRegister as $tax)
                    <tr><td>{{ $tax['tax_percentage'] }}%</td><td class="right">{{ $tax['line_count'] }}</td><td class="right">{{ $money($tax['taxable_value']) }}</td><td class="right">{{ $money($tax['cgst_amount']) }}</td><td class="right">{{ $money($tax['sgst_amount']) }}</td><td class="right">{{ $money($tax['igst_amount']) }}</td><td class="right">{{ $money($tax['tax_amount']) }}</td><td class="right">{{ $money($tax['line_total']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($tab === 'procurement')
        <h2>Purchases by Supplier</h2>
        <table class="data">
            <thead><tr><th>Supplier</th><th class="right">Purchase Orders</th><th class="right">Final Total</th><th class="right">Share %</th><th class="right">Average Delivery Days</th></tr></thead>
            <tbody>
                @foreach ($supplierRows as $row)
                    <tr><td>{{ $row['supplier_name'] }}</td><td class="right">{{ $row['po_count'] }}</td><td class="right">{{ $money($row['grand_total']) }}</td><td class="right">{{ $row['spend_share'] }}%</td><td class="right">{{ $row['avg_lead_days'] ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <h2>Purchase GST Tax Register</h2>
        <table class="data">
            <thead><tr><th>Tax %</th><th class="right">Items</th><th class="right">Before Tax</th><th class="right">CGST</th><th class="right">SGST</th><th class="right">IGST</th><th class="right">Total Tax</th><th class="right">Final Total</th></tr></thead>
            <tbody>
                @foreach ($purchaseTaxRegister as $tax)
                    <tr><td>{{ $tax['tax_percentage'] }}%</td><td class="right">{{ $tax['line_count'] }}</td><td class="right">{{ $money($tax['taxable_value']) }}</td><td class="right">{{ $money($tax['cgst_amount']) }}</td><td class="right">{{ $money($tax['sgst_amount']) }}</td><td class="right">{{ $money($tax['igst_amount']) }}</td><td class="right">{{ $money($tax['tax_amount']) }}</td><td class="right">{{ $money($tax['line_total']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($tab === 'delivery-receiving')
        <h2>Items Still to Send to Customers</h2>
        <p>Value still to send: {{ $money($pendingDeliveries['total_pending_value']) }} · Not sent at all: {{ $pendingDeliveries['unshipped_count'] }} · Partly sent: {{ $pendingDeliveries['partial_count'] }}</p>
        <table class="data">
            <thead><tr><th>Sales Order No.</th><th>Customer</th><th>Item</th><th class="right">Ordered</th><th class="right">Sent So Far</th><th class="right">Still to Send</th><th class="right">Value Still to Send</th><th>Promised Date</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($pendingDeliveries['lines'] as $row)
                    <tr><td>{{ $row['order_number'] }}</td><td>{{ $row['customer_name'] }}</td><td>{{ $row['description'] }}</td><td class="right">{{ $row['ordered_quantity'] }} {{ $row['unit'] }}</td><td class="right">{{ $row['delivered_quantity'] }}</td><td class="right">{{ $row['pending_quantity'] }}</td><td class="right">{{ $money($row['pending_value']) }}</td><td>{{ $row['due_date'] }}</td><td>{{ $row['status_label'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <h2>Items Still to Receive from Suppliers</h2>
        <p>Value still to receive: {{ $money($pendingReceipts['total_pending_value']) }} · Partly received orders: {{ $pendingReceipts['partial_po_count'] }} · Rejected %: {{ $pendingReceipts['rejected_rate'] }}%</p>
        <table class="data">
            <thead><tr><th>Purchase Order No.</th><th>Supplier</th><th>Item</th><th class="right">Ordered</th><th class="right">Received So Far</th><th class="right">Still to Receive</th><th class="right">Value Still to Receive</th><th>Expected Date</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($pendingReceipts['lines'] as $row)
                    <tr><td>{{ $row['order_number'] }}</td><td>{{ $row['supplier_name'] }}</td><td>{{ $row['description'] }}</td><td class="right">{{ $row['ordered_quantity'] }} {{ $row['unit'] }}</td><td class="right">{{ $row['received_quantity'] }}</td><td class="right">{{ $row['pending_quantity'] }}</td><td class="right">{{ $money($row['pending_value']) }}</td><td>{{ $row['due_date'] }}</td><td>{{ $row['status_label'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <h2>Delivered on Time</h2>
        <p>Sent on time %: {{ $onTime['customer_otd_pct'] ?? '—' }} · Received on time %: {{ $onTime['supplier_otd_pct'] ?? '—' }}</p>
    @else
        <h2>Profit on Sales Orders Linked to Purchase Orders</h2>
        <table class="data">
            <thead><tr><th>Sales Order No.</th><th>Customer</th><th>Linked Purchase Orders</th><th class="right">Sales Amount Before Tax</th><th class="right">Purchase Amount Before Tax</th><th class="right">Estimated Profit</th><th>Dates Match?</th></tr></thead>
            <tbody>
                @foreach ($linkedMargins as $row)
                    <tr><td>{{ $row['so_number'] }}</td><td>{{ $row['customer_name'] }}</td><td>{{ $row['po_numbers'] }}</td><td class="right">{{ $money($row['so_subtotal']) }}</td><td class="right">{{ $money($row['po_subtotal']) }}</td><td class="right">{{ $money($row['estimated_margin']) }}</td><td>{{ $row['schedule_status'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>

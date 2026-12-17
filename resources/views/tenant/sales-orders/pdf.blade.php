@php
    $customer = $salesOrder->customer_snapshot ?? [];
    $billingAddress = $customer['billing_address'] ?? '';
    $shippingAddress = $customer['shipping_address'] ?? '';
    $companyName = $company['company_name'] ?? tenant('company_name');
    $companyState = \App\Support\IndianGstHelper::formatStateLabel($company['state_code'] ?? null, $company['state_name'] ?? null);
    $customerState = \App\Support\IndianGstHelper::formatStateLabel($customer['state_code'] ?? null, $customer['state_name'] ?? null);
    $taxableTotal = (float) ($salesOrder->taxable_total ?: ((float) $salesOrder->subtotal - (float) $salesOrder->discount_total));
    $showHsnSummary = collect($hsnSummary ?? [])->contains(fn (array $row): bool => $row['hsn_code'] !== '—' || $row['tax_amount'] > 0);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Sales Order {{ $salesOrder->order_number }}</title>
    <style>
        @page { margin: 14mm 13mm 16mm; }
        * { box-sizing: border-box; }
        body { color: #000; font-family: DejaVu Sans, sans-serif; font-size: 10px; line-height: 1.4; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        p, h1, h2 { margin: 0; }
        .letterhead { border-bottom: 1px solid #777; padding-bottom: 8px; }
        .letterhead td { vertical-align: top; }
        .company-name { font-size: 18px; font-weight: 700; letter-spacing: .02em; }
        .company-detail { margin-top: 3px; font-size: 9px; white-space: pre-line; }
        .document-title { font-size: 20px; font-weight: 700; text-align: right; text-transform: uppercase; }
        .document-number { margin-top: 3px; font-size: 11px; text-align: right; }
        .party-grid { margin-top: 9px; table-layout: fixed; }
        .party-grid > tbody > tr > td { border-bottom: 1px solid #ddd; padding: 7px 8px 8px 0; vertical-align: top; }
        .party-grid > tbody > tr > td + td { padding-left: 12px; }
        .label { display: block; margin-bottom: 3px; font-size: 8px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
        .party-name { font-size: 11px; font-weight: 700; }
        .address { margin-top: 3px; white-space: pre-line; }
        .meta { margin-top: 8px; table-layout: fixed; }
        .meta td { padding: 6px 8px 2px 0; vertical-align: top; }
        .section-title { margin-top: 12px; padding-bottom: 3px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
        .items { margin-top: 5px; table-layout: fixed; }
        .items th { border-top: 1px solid #555; border-bottom: 1px solid #555; padding: 6px 4px; font-size: 8px; letter-spacing: .03em; text-align: left; text-transform: uppercase; }
        .items td { border-bottom: 1px solid #ddd; padding: 7px 4px; vertical-align: top; }
        .items .item-name { font-weight: 700; }
        .items .subline { margin-top: 2px; font-size: 8px; }
        .right { text-align: right; }
        .center { text-align: center; }
        .summary-table { margin-top: 8px; table-layout: fixed; }
        .summary-table > tbody > tr > td { vertical-align: top; }
        .totals { width: 100%; margin-left: auto; }
        .totals td { border-bottom: 1px solid #777; padding: 4px 6px; }
        .totals .grand td { border-top: 1px solid #777; border-bottom: 1px solid #777; font-size: 11px; font-weight: 700; }
        .notes-box { min-height: 42px; padding: 5px 8px 5px 0; white-space: pre-line; }
        .signatures { margin-top: 22px; table-layout: fixed; }
        .signatures td { padding: 0 16px; text-align: center; vertical-align: bottom; }
        .signature-line { height: 28px; border-bottom: 1px solid #888; }
        .signature-label { margin-top: 3px; font-size: 8px; text-transform: uppercase; }
        .footer { position: fixed; right: 0; bottom: -10mm; left: 0; border-top: 1px solid #aaa; padding-top: 3px; font-size: 8px; text-align: center; }
    </style>
</head>
<body>
    <table class="letterhead">
        <tr>
            <td width="62%">
                <div class="company-name">{{ $companyName }}</div>
                <div class="company-detail">{{ $company['address'] ?? '' }}</div>
                @if (! empty($company['tax_id_gst']))
                    <div>GSTIN: {{ $company['tax_id_gst'] }}</div>
                @endif
                @if ($companyState)
                    <div>State: {{ $companyState }}</div>
                @endif
            </td>
            <td width="38%">
                <div class="document-title">Sales Order</div>
                <div class="document-number">{{ $salesOrder->order_number }}</div>
            </td>
        </tr>
    </table>

    <table class="party-grid">
        <tr>
            <td width="50%">
                <span class="label">Bill to</span>
                <div class="party-name">{{ $salesOrder->customer_name }}</div>
                <div class="address">{{ $billingAddress ?: '—' }}</div>
                @if (! empty($customer['gstin']))
                    <div>GSTIN: {{ $customer['gstin'] }}</div>
                @endif
                @if ($customerState)
                    <div>State: {{ $customerState }}</div>
                @endif
                @if (! empty($customer['email']) || ! empty($customer['phone']))
                    <div>{{ collect([$customer['email'] ?? null, $customer['phone'] ?? null])->filter()->join(' · ') }}</div>
                @endif
            </td>
            <td width="50%">
                <span class="label">Ship to</span>
                <div class="address">{{ $shippingAddress ?: $billingAddress ?: '—' }}</div>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td width="20%"><span class="label">Order date</span>{{ $salesOrder->order_date->format('d M Y') }}</td>
            <td width="20%"><span class="label">Requested delivery</span>{{ $salesOrder->requested_delivery_date?->format('d M Y') ?? '—' }}</td>
            <td width="20%"><span class="label">Customer PO / ref.</span>{{ $salesOrder->customer_po_number ?: '—' }}</td>
            <td width="20%"><span class="label">Project ref.</span>{{ $salesOrder->project_reference ?: '—' }}</td>
            <td width="20%"><span class="label">Place of supply</span>{{ $salesOrder->place_of_supply ?: '—' }}</td>
        </tr>
    </table>

    <div class="section-title">Items</div>
    <table class="items">
        <thead>
            <tr>
                <th width="4%" class="center">Sr.</th>
                <th width="31%">Description of goods / services</th>
                <th width="9%" class="center">HSN/SAC</th>
                <th width="7%" class="center">Qty</th>
                <th width="6%" class="center">Unit</th>
                <th width="10%" class="right">Unit rate</th>
                <th width="6%" class="right">Disc.</th>
                <th width="16%" class="right">Tax</th>
                <th width="11%" class="right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($salesOrder->items as $item)
                <tr>
                    <td class="center">{{ $item->line_number }}</td>
                    <td>
                        <div class="item-name">{{ $item->description }}</div>
                        @if ($item->valve_snapshot)
                            <div class="subline">
                                {{ $item->valve_snapshot['model_name'] }}
                                · {{ $item->valve_snapshot['size_dn'] ?: $item->valve_snapshot['size_inch'] }}
                                · {{ $item->valve_snapshot['pressure_class'] }}
                                · {{ $item->valve_snapshot['end_connection'] }}
                            </div>
                        @endif
                        <div class="subline">
                            @if ($item->delivery_date)
                                Required: {{ $item->delivery_date->format('d M Y') }}
                            @endif
                        </div>
                    </td>
                    <td class="center">{{ $item->hsn_code ?: '—' }}</td>
                    <td class="center">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}</td>
                    <td class="center">{{ $item->unit }}</td>
                    <td class="right">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="right">{{ number_format((float) $item->discount_percentage, 2) }}%</td>
                    <td class="right">
                        @if ($item->taxes->isNotEmpty())
                            <div>{{ number_format((float) $item->tax_amount, 2) }}</div>
                            <div class="subline">{{ $item->taxes->map(fn ($t) => $t->component_name.' '.rtrim(rtrim(number_format((float) $t->rate, 2, '.', ''), '0'), '.').'%')->implode(' + ') }}</div>
                        @else
                            {{ number_format((float) $item->tax_percentage, 2) }}%
                        @endif
                    </td>
                    <td class="right">{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-table">
        <tr>
            <td width="58%">
                <span class="label">Order notes</span>
                <div class="notes-box">{{ $salesOrder->notes ?: 'No additional notes.' }}</div>
            </td>
            <td width="5%"></td>
            <td width="37%">
                <table class="totals">
                    <tr><td>Subtotal</td><td class="right">{{ number_format((float) $salesOrder->subtotal, 2) }}</td></tr>
                    <tr><td>Discount</td><td class="right">{{ number_format((float) $salesOrder->discount_total, 2) }}</td></tr>
                    <tr><td>Taxable value</td><td class="right">{{ number_format($taxableTotal, 2) }}</td></tr>
                    @if (is_array($salesOrder->tax_summary) && $salesOrder->tax_summary !== [])
                        @foreach ($salesOrder->tax_summary as $taxRow)
                            <tr><td>{{ $taxRow['name'] }} ({{ number_format((float) $taxRow['rate'], 2) }}%)</td><td class="right">{{ number_format((float) $taxRow['tax_amount'], 2) }}</td></tr>
                        @endforeach
                    @endif
                    <tr><td>Total tax</td><td class="right">{{ number_format((float) $salesOrder->tax_total, 2) }}</td></tr>
                    <tr class="grand"><td>Order total</td><td class="right">{{ number_format((float) $salesOrder->grand_total, 2) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($showHsnSummary)
        <div class="section-title">HSN / SAC Tax Summary</div>
        <table class="items">
            <thead>
                <tr>
                    <th width="16%">HSN / SAC</th>
                    <th width="17%" class="right">Taxable value</th>
                    <th width="13%" class="right">CGST</th>
                    <th width="13%" class="right">SGST</th>
                    <th width="13%" class="right">IGST</th>
                    <th width="13%" class="right">Other tax</th>
                    <th width="15%" class="right">Total tax</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($hsnSummary as $row)
                    <tr>
                        <td>{{ $row['hsn_code'] }}</td>
                        <td class="right">{{ number_format($row['taxable_amount'], 2) }}</td>
                        <td class="right">{{ number_format($row['cgst_amount'], 2) }}</td>
                        <td class="right">{{ number_format($row['sgst_amount'], 2) }}</td>
                        <td class="right">{{ number_format($row['igst_amount'], 2) }}</td>
                        <td class="right">{{ number_format($row['other_tax_amount'], 2) }}</td>
                        <td class="right">{{ number_format($row['tax_amount'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="signatures">
        <tr>
            <td><div class="signature-line"></div><div class="signature-label">Prepared by</div></td>
            <td><div class="signature-line"></div><div class="signature-label">Approved by</div></td>
            <td><div class="signature-line"></div><div class="signature-label">Customer acceptance</div></td>
        </tr>
    </table>

    <div class="footer">
        {{ $companyName }} · {{ $salesOrder->order_number }} · Generated {{ now()->format('d M Y H:i') }}
        @if (! empty($company['footer_text']))
            · {{ $company['footer_text'] }}
        @endif
    </div>
</body>
</html>

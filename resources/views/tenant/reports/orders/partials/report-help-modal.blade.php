<dialog id="report-help-modal" class="app-dialog app-dialog--lg">
    <div class="app-dialog-header app-dialog-header--bar">
        <h2 class="app-dialog-title">How these reports are calculated</h2>
        <button type="button" data-close-modal="report-help-modal" class="app-dialog-close" aria-label="Close">&times;</button>
    </div>
    <div class="app-dialog-content report-help-stack">
        <p><strong>Simple words:</strong> “Still to send” means ordered quantity minus sent quantity. “Still to receive” means ordered quantity minus accepted (good) quantity received. Rejected quantity is shown separately and does <strong>not</strong> reduce “still to receive” — the supplier must still send good material.</p>
        <div>
            <h3 class="report-subheading">Items still to send / still to receive</h3>
            <ul class="report-bullet-list">
                <li>Only approved sales orders (not draft, cancelled or delivered) are counted for “still to send”.</li>
                <li>Only approved purchase orders are counted for “still to receive”.</li>
                <li>Value still to send/receive = item total × (pending quantity ÷ ordered quantity).</li>
                <li>An item closed by the team (remaining quantity will not be sent/received) is not counted as pending.</li>
                <li>Deliveries made before this feature was switched on are not recorded, so they show as still to send/receive until a challan is entered. This is intentional — please do not enter old challans again unless needed for stock reconciliation.</li>
            </ul>
        </div>
        <div>
            <h3 class="report-subheading">Delivered on time %</h3>
            <p class="mt-1">For fully sent items only: final challan date compared with promised delivery date (item date, else order date). Percentage of items sent on or before the promised date. Same logic for supplier side with goods receipt date vs expected date. A dash means no completed item yet.</p>
        </div>
        <div>
            <h3 class="report-subheading">Sending &amp; receiving register</h3>
            <p class="mt-1">Every challan (DC number) and goods receipt (GRN number) in date order. Value is proportional: item total × (quantity in this challan ÷ ordered quantity).</p>
        </div>
        <div>
            <h3 class="report-subheading">Other tabs</h3>
            <p class="mt-1">Overview, Sales, Procurement and Cross-Order tabs use order status and order dates as before. Phase B quantities do not change those money totals; they only add physical movement tracking and auto-updates sales order status to “Partly sent” / “Sent” when challans are recorded (Delivered status stays manual).</p>
        </div>
        <p class="text-xs text-muted">Tip: hover the small ? icon next to any number or column heading on a report page for a one-line explanation.</p>
    </div>
    <div class="app-dialog-footer">
        <button type="button" data-close-modal="report-help-modal" class="btn btn-primary btn-primary--solid">Close</button>
    </div>
</dialog>
<script>
    document.querySelectorAll('[data-open-modal="report-help-modal"]').forEach((b)=>b.addEventListener('click',()=>document.getElementById('report-help-modal')?.showModal()));
    document.querySelectorAll('[data-close-modal="report-help-modal"]').forEach((b)=>b.addEventListener('click',()=>document.getElementById('report-help-modal')?.close()));
</script>

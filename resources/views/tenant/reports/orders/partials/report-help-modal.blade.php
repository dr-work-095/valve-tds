<dialog id="report-help-modal" class="max-h-[calc(100vh-2rem)] w-[calc(100%-2rem)] max-w-3xl overflow-y-auto rounded-xl border border-slate-200 p-0 shadow-xl backdrop:bg-slate-900/40">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
        <h2 class="text-base font-semibold text-slate-900 dark:text-white">How these reports are calculated</h2>
        <button type="button" data-close-modal="report-help-modal" class="text-slate-500 hover:text-slate-800" aria-label="Close">&times;</button>
    </div>
    <div class="space-y-4 px-5 py-5 text-sm leading-relaxed text-slate-700 dark:text-slate-300">
        <p><strong>Simple words:</strong> “Still to send” means ordered quantity minus sent quantity. “Still to receive” means ordered quantity minus accepted (good) quantity received. Rejected quantity is shown separately and does <strong>not</strong> reduce “still to receive” — the supplier must still send good material.</p>
        <div>
            <h3 class="font-semibold text-slate-900 dark:text-white">Items still to send / still to receive</h3>
            <ul class="mt-1 list-disc pl-5">
                <li>Only approved sales orders (not draft, cancelled or delivered) are counted for “still to send”.</li>
                <li>Only approved purchase orders are counted for “still to receive”.</li>
                <li>Value still to send/receive = item total × (pending quantity ÷ ordered quantity).</li>
                <li>An item closed by the team (remaining quantity will not be sent/received) is not counted as pending.</li>
                <li>Deliveries made before this feature was switched on are not recorded, so they show as still to send/receive until a challan is entered. This is intentional — please do not enter old challans again unless needed for stock reconciliation.</li>
            </ul>
        </div>
        <div>
            <h3 class="font-semibold text-slate-900 dark:text-white">Delivered on time %</h3>
            <p class="mt-1">For fully sent items only: final challan date compared with promised delivery date (item date, else order date). Percentage of items sent on or before the promised date. Same logic for supplier side with goods receipt date vs expected date. A dash means no completed item yet.</p>
        </div>
        <div>
            <h3 class="font-semibold text-slate-900 dark:text-white">Sending &amp; receiving register</h3>
            <p class="mt-1">Every challan (DC number) and goods receipt (GRN number) in date order. Value is proportional: item total × (quantity in this challan ÷ ordered quantity).</p>
        </div>
        <div>
            <h3 class="font-semibold text-slate-900 dark:text-white">Other tabs</h3>
            <p class="mt-1">Overview, Sales, Procurement and Cross-Order tabs use order status and order dates as before. Phase B quantities do not change those money totals; they only add physical movement tracking and auto-updates sales order status to “Partly sent” / “Sent” when challans are recorded (Delivered status stays manual).</p>
        </div>
        <p class="text-xs text-slate-500">Tip: hover the small ? icon next to any number or column heading on a report page for a one-line explanation.</p>
    </div>
    <div class="flex justify-end border-t border-slate-200 px-5 py-4">
        <button type="button" data-close-modal="report-help-modal" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Close</button>
    </div>
</dialog>
<script>
    document.querySelectorAll('[data-open-modal="report-help-modal"]').forEach((b)=>b.addEventListener('click',()=>document.getElementById('report-help-modal')?.showModal()));
    document.querySelectorAll('[data-close-modal="report-help-modal"]').forEach((b)=>b.addEventListener('click',()=>document.getElementById('report-help-modal')?.close()));
</script>

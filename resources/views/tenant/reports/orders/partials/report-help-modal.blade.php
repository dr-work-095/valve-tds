<dialog id="report-help-modal" class="app-dialog app-dialog--lg">
    <div class="app-dialog-header app-dialog-header--bar">
        <h2 class="app-dialog-title">Quick guide — How reports work</h2>
        <button type="button" data-close-modal="report-help-modal" class="app-dialog-close" aria-label="Close">&times;</button>
    </div>
    <div class="app-dialog-content report-help-stack">
        <p><strong>Basic idea:</strong> All reports update instantly when you change the date, status, or customer/supplier in <strong>Filters</strong>. Hover over any small <strong>?</strong> icon for a quick one-line tip.</p>

        <div>
            <h3 class="report-subheading">Common questions</h3>
            <ul class="report-bullet-list">
                <li><strong>What is “Pending qty”?</strong> Ordered qty minus qty already sent (for Sales) or good qty received (for Purchase).</li>
                <li><strong>What is “Pending value”?</strong> Example: if 4 out of 10 valves are still pending, pending value is 40% of that item’s total.</li>
                <li><strong>Does rejected qty reduce pending?</strong> <strong>No.</strong> Rejected material is tracked separately — the supplier still owes good qty.</li>
                <li><strong>What happens when we close an item?</strong> Closed balance qty will no longer show as pending.</li>
                <li><strong>Why is there a dash (—)?</strong> It means there is no data for that metric yet.</li>
            </ul>
        </div>

        <div>
            <h3 class="report-subheading">What each report page shows</h3>
            <ul class="report-bullet-list">
                <li><strong>Overview &amp; schedule:</strong> Order work progress, upcoming/late delivery dates, expected purchases, and drafts waiting for approval.</li>
                <li><strong>Sales analytics:</strong> Monthly sales totals, top customers, projects, valve demand, GST register, HSN/SAC summary, and team work.</li>
                <li><strong>Purchase analytics:</strong> Monthly buying totals, suppliers, purchase types, materials bought, GST register, HSN/SAC summary, and team work.</li>
                <li><strong>Linked orders:</strong> Profit comparison on sales orders linked to POs, orders waiting for PO, and parties who both buy and sell.</li>
                <li><strong>Delivery &amp; receiving:</strong> Items pending to send or receive, on-time delivery %, and the full DC / GRN register.</li>
            </ul>
        </div>

        <div>
            <h3 class="report-subheading">Good to know</h3>
            <ul class="report-bullet-list">
                <li>Only <strong>approved</strong> orders count as pending to send or receive. Draft and cancelled orders are excluded.</li>
                <li><strong>On time %</strong> checks fully sent/received items only — final DC or GRN date vs promised/expected date.</li>
                <li>Click <strong>Export CSV</strong> above any table to download a file that opens directly in Excel.</li>
            </ul>
        </div>
    </div>
    <div class="app-dialog-footer">
        <button type="button" data-close-modal="report-help-modal" class="btn btn-primary btn-primary--solid">Close</button>
    </div>
</dialog>
<script>
    document.querySelectorAll('[data-open-modal="report-help-modal"]').forEach((b)=>b.addEventListener('click',()=>document.getElementById('report-help-modal')?.showModal()));
    document.querySelectorAll('[data-close-modal="report-help-modal"]').forEach((b)=>b.addEventListener('click',()=>document.getElementById('report-help-modal')?.close()));
</script>

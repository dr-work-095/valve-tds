<x-layouts.dashboard :page-title="'Purchase orders'" :admin-mode="false" :tenant="$tenant" :user="$user">
    @if (session('status'))<div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
    <section class="app-datatable overflow-hidden dark:bg-slate-800">
        <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 dark:border-slate-700/60">
            <div><h2 class="text-base font-medium text-slate-900 dark:text-white">Purchase orders</h2><p class="mt-1 text-xs text-slate-500">Purchases and outsourcing orders.</p></div>
            <div class="flex items-center gap-3">
                <input id="purchaseOrdersSearch" type="search" placeholder="Search purchase orders" aria-label="Search purchase orders" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm sm:w-64 dark:border-slate-700 dark:bg-slate-900/60">
                <a href="{{ route('tenant.purchase-orders.create') }}" class="inline-flex shrink-0 items-center rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><i data-lucide="plus" class="mr-2 h-4 w-4"></i>New purchase order</a>
            </div>
        </div>
        <div class="overflow-x-auto"><table id="purchaseOrdersTable" class="w-full text-left text-sm"><thead><tr><th class="px-6">PO number</th><th class="px-6">Supplier</th><th class="px-6">Order date</th><th class="px-6">Total</th><th class="px-6">Status</th><th class="px-6">Actions</th></tr></thead><tbody></tbody></table></div>
    </section>
    @push('styles')<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">@endpush
    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script><script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
        <script>
            $(function () {
                const icon = name => `<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">${({eye:'<path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/>','file-text':'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',pencil:'<path d="m18.5 3.5 2 2L8 18l-4 1 1-4Z"/>','file-plus':'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M12 12v6M9 15h6"/>'})[name]}</svg>`;
                const money = new Intl.NumberFormat('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                const table = $('#purchaseOrdersTable').DataTable({serverSide:true,pageLength:10,lengthMenu:[10,25,50,100],dom:'t<"dt-footer"ip>',ajax:@json(route('tenant.purchase-orders.data')),order:[[2,'desc']],columns:[{data:'order_number'},{data:'supplier_name'},{data:'order_date'},{data:'grand_total',render:v=>money.format(v||0)},{data:'status'},{data:'view_url',orderable:false}],createdRow(row,data){
                    const links=[['View purchase order',data.view_url,'eye','text-blue-600 hover:bg-blue-50'],['View PDF',data.pdf_url,'file-text','text-red-600 hover:bg-red-50']];
                    if(data.is_editable) links.push(['Edit purchase order',data.edit_url,'pencil','text-amber-600 hover:bg-amber-50']);
                    const actions=row.querySelectorAll('td')[5]; actions.innerHTML='';
                    links.forEach(([label,href,name,color])=>{const a=document.createElement('a');a.className=`inline-flex h-8 w-8 items-center justify-center rounded-lg ${color}`;a.href=href;a.title=label;a.ariaLabel=label;a.innerHTML=icon(name);if(label==='View PDF'){a.target='_blank';a.rel='noopener';}actions.appendChild(a);});
                    const conversion=document.createElement('form');
                    conversion.method='POST';
                    conversion.action=data.convert_to_sales_order_url;
                    conversion.className='inline-flex';
                    conversion.innerHTML=`<input type="hidden" name="_token" value="${@json(csrf_token())}"><button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-50" title="Create sales order" aria-label="Create sales order">${icon('file-plus')}</button>`;
                    actions.appendChild(conversion);
                }});
                let timeout; $('#purchaseOrdersSearch').on('input',function(){clearTimeout(timeout);timeout=setTimeout(()=>table.search(this.value).draw(),300);});
            });
        </script>
    @endpush
</x-layouts.dashboard>

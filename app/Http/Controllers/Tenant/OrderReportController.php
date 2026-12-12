<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\OrderReportFilterRequest;
use App\Support\OrderReportService;
use App\Support\UserActivityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderReportController extends Controller
{
    public function __construct(
        private OrderReportService $reports,
        private UserActivityService $activities,
    ) {}

    public function overview(OrderReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $this->activities->addActivityForCurrentUser('order_reports', null, 'Viewed order reports overview.');

        return view('tenant.reports.orders.overview', [
            ...$this->sharedViewData('overview', $filters),
            ...$this->reports->overviewData($filters),
        ]);
    }

    public function sales(OrderReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $this->activities->addActivityForCurrentUser('order_reports', null, 'Viewed sales order analytics.');

        return view('tenant.reports.orders.sales', [
            ...$this->sharedViewData('sales', $filters),
            ...$this->reports->salesData($filters),
        ]);
    }

    public function procurement(OrderReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $this->activities->addActivityForCurrentUser('order_reports', null, 'Viewed purchase order analytics.');

        return view('tenant.reports.orders.procurement', [
            ...$this->sharedViewData('procurement', $filters),
            ...$this->reports->procurementData($filters),
        ]);
    }

    public function crossOrder(OrderReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $this->activities->addActivityForCurrentUser('order_reports', null, 'Viewed cross-order analytics.');

        return view('tenant.reports.orders.cross-order', [
            ...$this->sharedViewData('cross-order', $filters),
            ...$this->reports->crossOrderData($filters),
        ]);
    }

    public function deliveryReceiving(OrderReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $this->activities->addActivityForCurrentUser('order_reports', null, 'Viewed delivery and receiving reports.');

        return view('tenant.reports.orders.delivery-receiving', [
            ...$this->sharedViewData('delivery-receiving', $filters),
            ...$this->reports->deliveryReceivingData($filters),
        ]);
    }

    public function exportCsv(OrderReportFilterRequest $request): StreamedResponse
    {
        $filters = $request->filters();
        $section = (string) ($request->validated('section') ?? 'sales-summary');
        $payload = $this->reports->csvPayload($section, $filters);

        $this->activities->addActivityForCurrentUser(
            'order_reports',
            null,
            "Exported order report CSV ({$section}).",
        );

        return response()->streamDownload(function () use ($payload): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $payload['headers']);
            foreach ($payload['rows'] as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $payload['filename'], [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache',
        ]);
    }

    public function exportPdf(OrderReportFilterRequest $request): Response
    {
        $filters = $request->filters();
        $tab = (string) ($request->validated('tab') ?? 'overview');
        $company = (array) (DB::connection('tenant')->table('company_settings')->where('id', 1)->first() ?? []);

        $reportData = match ($tab) {
            'sales' => $this->reports->salesData($filters),
            'procurement' => $this->reports->procurementData($filters),
            'cross-order' => $this->reports->crossOrderData($filters),
            'delivery-receiving' => $this->reports->deliveryReceivingData($filters),
            default => $this->reports->overviewData($filters),
        };

        $this->activities->addActivityForCurrentUser(
            'order_reports',
            null,
            "Downloaded order report PDF ({$tab}).",
        );

        $filename = "order-report-{$tab}.pdf";

        $pdf = Pdf::loadView('tenant.reports.orders.pdf', [
            'tab' => $tab,
            'filters' => $filters,
            'company' => $company,
            'generatedAt' => now()->format('d M Y, h:i A'),
            ...$reportData,
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false);

        return $pdf->stream($filename, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function sharedViewData(string $activeTab, array $filters): array
    {
        return [
            'activeTab' => $activeTab,
            'filters' => $filters,
            'filterOptions' => $this->reports->filterOptions(),
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ];
    }
}

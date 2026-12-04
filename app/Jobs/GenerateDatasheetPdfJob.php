<?php

namespace App\Jobs;

use App\Models\GeneratedDatasheet;
use App\Models\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Browsershot\Browsershot;
use Throwable;

class GenerateDatasheetPdfJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public array $backoff = [10, 30, 60];

    public function __construct(
        public int $tenantId,
        public int $datasheetId,
    ) {
        $this->onQueue('high');
    }

    public function handle(): void
    {
        $tenant = Tenant::on('central')->findOrFail($this->tenantId);
        tenancy()->initialize($tenant);

        try {
            $datasheet = GeneratedDatasheet::findOrFail($this->datasheetId);
            if ($datasheet->status !== 'queued') {
                return;
            }

            $html = view('tenant.datasheets.pdf', [
                'datasheet' => $datasheet,
                'snapshot' => $datasheet->selected_specs,
            ])->render();

            $filename = 'datasheet-'.$datasheet->document_number.'-'.$datasheet->revision.'-'.Str::lower(Str::random(8)).'.pdf';
            $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) ?: 'datasheet.pdf';
            $relativePath = $tenant->tenant_uid.'/datasheets/'.$filename;
            $absolutePath = Storage::disk('tenant_private')->path($relativePath);
            $tempPath = rtrim((string) config('services.browsershot.temp_path'), DIRECTORY_SEPARATOR);
            $temporaryPdfPath = $tempPath.DIRECTORY_SEPARATOR.Str::uuid().'.pdf';

            if ((! is_dir($tempPath) && ! mkdir($tempPath, 0700, true) && ! is_dir($tempPath))
                || ! is_writable($tempPath)) {
                throw new RuntimeException("The Browsershot temporary directory is not writable: {$tempPath}");
            }

            $datasheetDirectory = dirname($absolutePath);
            if (! is_dir($datasheetDirectory) && ! mkdir($datasheetDirectory, 0755, true) && ! is_dir($datasheetDirectory)) {
                throw new RuntimeException('Unable to create the tenant datasheet directory.');
            }

            if (! chmod($datasheetDirectory, 0755)) {
                throw new RuntimeException('Unable to set readable permissions on the tenant datasheet directory.');
            }

            try {
                Browsershot::html($html)
                    ->setChromePath((string) config('services.browsershot.chrome_path'))
                    ->setCustomTempPath($tempPath)
                    ->showBackground()
                    ->showBrowserHeaderAndFooter()
                    ->hideHeader()
                    ->footerHtml(
                        '<div style="width: 100%; margin: 0 13mm; color: #778397; font-family: Arial, Helvetica, sans-serif; font-size: 7px;">'
                        .'<span style="float: left;">Industrial Valve Engineering Datasheet - Standard Specification Template</span>'
                        .'<span style="float: right;">Page <span class="pageNumber"></span> of <span class="totalPages"></span></span>'
                        .'</div>',
                    )
                    ->format('A4')
                    ->margins(12, 13, 17, 13)
                    ->save($temporaryPdfPath);

                if (! is_file($temporaryPdfPath) || filesize($temporaryPdfPath) < 100) {
                    throw new RuntimeException('The generated PDF is empty or invalid.');
                }

                if (! copy($temporaryPdfPath, $absolutePath)) {
                    throw new RuntimeException('Unable to move the generated PDF into tenant storage.');
                }

                if (! chmod($absolutePath, 0644)) {
                    throw new RuntimeException('Unable to set readable permissions on the generated PDF.');
                }
            } finally {
                if (is_file($temporaryPdfPath)) {
                    unlink($temporaryPdfPath);
                }
            }

            $datasheet->update([
                'status' => 'generated',
                'pdf_path' => $relativePath,
            ]);
        } finally {
            if (tenancy()->initialized) {
                tenancy()->end();
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        $tenant = Tenant::on('central')->find($this->tenantId);

        if ($tenant) {
            tenancy()->initialize($tenant);
            try {
                GeneratedDatasheet::whereKey($this->datasheetId)->update(['status' => 'failed']);
            } finally {
                if (tenancy()->initialized) {
                    tenancy()->end();
                }
            }
        }

        Log::error('Datasheet PDF generation failed.', [
            'tenant_id' => $this->tenantId,
            'datasheet_id' => $this->datasheetId,
            'exception' => $exception?->getMessage(),
        ]);
    }
}

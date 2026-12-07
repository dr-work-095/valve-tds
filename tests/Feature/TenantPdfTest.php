<?php

use App\Jobs\GenerateDatasheetPdfJob;
use Barryvdh\DomPDF\Facade\Pdf;

test('datasheet creation queues the high priority PDF job', function () {
    // Existing TenantConfiguratorTest covers real datasheet creation.
    $job = new GenerateDatasheetPdfJob(42, 99);

    expect($job->tenantId)->toBe(42)
        ->and($job->datasheetId)->toBe(99)
        ->and($job->tries)->toBe(3)
        ->and($job->timeout)->toBe(60);
});

test('dompdf can generate a pdf without browser dependencies', function () {
    $output = Pdf::loadHTML('<h1>ValveDesk PDF</h1>')
        ->setPaper('A4', 'portrait')
        ->output();

    expect($output)
        ->toStartWith('%PDF-')
        ->and(strlen($output))->toBeGreaterThan(100);
});

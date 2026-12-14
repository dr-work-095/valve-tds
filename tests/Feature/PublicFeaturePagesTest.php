<?php

test('guests can browse public pages for the selected features and report areas', function () {
    $pages = [
        [route('features.show', ['feature' => 'sales-orders']), 'Sales Orders'],
        [route('features.show', ['feature' => 'purchase-orders']), 'Purchase Orders'],
        [route('features.show', ['feature' => 'datasheets']), 'Datasheets & Revisions'],
        [route('features.show', ['feature' => 'reports']), 'Reports & Metrics'],
        [route('features.reports.show', ['report' => 'overview-schedule']), 'Overview & Schedule'],
        [route('features.reports.show', ['report' => 'sales-analytics']), 'Sales Analytics'],
        [route('features.reports.show', ['report' => 'procurement-analytics']), 'Procurement Analytics'],
        [route('features.reports.show', ['report' => 'cross-order-links']), 'Cross-Order & Links'],
        [route('features.reports.show', ['report' => 'delivery-receiving']), 'Delivery & Receiving'],
    ];

    foreach ($pages as [$url, $title]) {
        $this->get($url)
            ->assertOk()
            ->assertSee($title)
            ->assertSee(route('login'), false);
    }
});

test('the public landing page links to the selected feature pages and nested report pages', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('features.show', ['feature' => 'sales-orders']), false)
        ->assertSee(route('features.show', ['feature' => 'purchase-orders']), false)
        ->assertSee(route('features.show', ['feature' => 'datasheets']), false)
        ->assertSee(route('features.show', ['feature' => 'reports']), false)
        ->assertSee(route('features.reports.show', ['report' => 'overview-schedule']), false)
        ->assertSee(route('features.reports.show', ['report' => 'sales-analytics']), false)
        ->assertSee(route('features.reports.show', ['report' => 'procurement-analytics']), false)
        ->assertSee(route('features.reports.show', ['report' => 'cross-order-links']), false)
        ->assertSee(route('features.reports.show', ['report' => 'delivery-receiving']), false);
});

test('public feature pages explain the implemented sales purchasing and datasheet capabilities', function () {
    $this->get(route('features.show', ['feature' => 'sales-orders']))
        ->assertOk()
        ->assertSee('Every sales order')
        ->assertSee('Correct totals')
        ->assertSee('Delivery challan entry')
        ->assertSee('For Indian valve businesses')
        ->assertDontSee('tenant', false);

    $this->get(route('features.show', ['feature' => 'purchase-orders']))
        ->assertOk()
        ->assertSee('Every purchase')
        ->assertSee('Goods follow-up')
        ->assertSee('Record goods arrival')
        ->assertDontSee('tenant', false);

    $this->get(route('features.show', ['feature' => 'datasheets']))
        ->assertOk()
        ->assertSee('Valve datasheets')
        ->assertSee('All important details')
        ->assertSee('Easy revisions')
        ->assertDontSee('tenant', false)
        ->assertDontSee('snapshot', false);
});

test('public report pages describe the report areas measures and delivery boundaries', function () {
    $this->get(route('features.show', ['feature' => 'reports']))
        ->assertOk()
        ->assertSee('Five reports')
        ->assertSee('Excel CSV')
        ->assertSee('Delivery & Receiving')
        ->assertDontSee('tenant', false);

    $this->get(route('features.reports.show', ['report' => 'sales-analytics']))
        ->assertOk()
        ->assertSee('Understand where sales are coming from')
        ->assertSee('How this report helps')
        ->assertDontSee('tenant', false);

    $this->get(route('features.reports.show', ['report' => 'procurement-analytics']))
        ->assertOk()
        ->assertSee('Know where purchase money is going')
        ->assertSee('Supplier comparison')
        ->assertDontSee('tenant', false);

    $this->get(route('features.reports.show', ['report' => 'cross-order-links']))
        ->assertOk()
        ->assertSee('Connect customer work with supplier buying')
        ->assertSee('Find missing buying')
        ->assertDontSee('tenant', false);

    $this->get(route('features.reports.show', ['report' => 'delivery-receiving']))
        ->assertOk()
        ->assertSee('Track what is still to send or receive')
        ->assertSee('Movement register')
        ->assertSee('Goods receiving')
        ->assertDontSee('tenant', false);
});

test('unknown public feature and report pages return not found', function () {
    $this->get('/features/not-a-feature')->assertNotFound();
    $this->get('/features/reports/not-a-report')->assertNotFound();
});

test('operational feature routes still require sign in', function () {
    $routes = [
        route('tenant.sales-orders.index'),
        route('tenant.purchase-orders.index'),
        route('tenant.datasheets.index'),
        route('tenant.reports.orders.index'),
    ];

    foreach ($routes as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
});

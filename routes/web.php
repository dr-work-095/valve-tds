<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\SeoPageController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\TenantDataTableController;
use App\Http\Controllers\Admin\TenantMetricsController;
use App\Http\Controllers\Admin\TenantSubscriptionController;
use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicFeatureController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Tenant\CompanySettingsController;
use App\Http\Controllers\Tenant\CustomerController;
use App\Http\Controllers\Tenant\CustomerDataTableController;
use App\Http\Controllers\Tenant\DatasheetController;
use App\Http\Controllers\Tenant\DatasheetDataTableController;
use App\Http\Controllers\Tenant\MaterialController;
use App\Http\Controllers\Tenant\MaterialDataTableController;
use App\Http\Controllers\Tenant\MediaController;
use App\Http\Controllers\Tenant\OrderReportController;
use App\Http\Controllers\Tenant\PurchaseOrderController;
use App\Http\Controllers\Tenant\PurchaseOrderDataTableController;
use App\Http\Controllers\Tenant\PurchaseOrderToSalesOrderController;
use App\Http\Controllers\Tenant\PurchaseReceiptController;
use App\Http\Controllers\Tenant\SalesDeliveryController;
use App\Http\Controllers\Tenant\SalesOrderController;
use App\Http\Controllers\Tenant\SalesOrderDataTableController;
use App\Http\Controllers\Tenant\SalesOrderToPurchaseOrderController;
use App\Http\Controllers\Tenant\TaxGroupController;
use App\Http\Controllers\Tenant\TaxGroupDataTableController;
use App\Http\Controllers\Tenant\ValveBomTemplateController;
use App\Http\Controllers\Tenant\ValveDimensionController;
use App\Http\Controllers\Tenant\ValveModelController;
use App\Http\Controllers\Tenant\ValveModelDataTableController;
use App\Http\Controllers\TenantSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth('web')->check()) {
        return redirect()->route('dashboard');
    }

    if (auth('admin')->check()) {
        return redirect()->route('admin.dashboard');
    }

    return view('welcome');
})->name('home');

Route::get('/features/reports/{report}', [PublicFeatureController::class, 'report'])
    ->name('features.reports.show');
Route::get('/features/{feature}', [PublicFeatureController::class, 'show'])
    ->name('features.show');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('seo.robots');

Route::middleware('guest:web')->group(function () {
    Route::get('/login', [TenantSessionController::class, 'create'])->name('login');
    Route::post('/login', [TenantSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::post('/logout', [TenantSessionController::class, 'destroy'])
    ->middleware('auth:web')
    ->name('logout');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AdminSessionController::class, 'create'])->name('login');
        Route::post('/login', [AdminSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    });

    Route::middleware(['auth:admin', 'admin.active'])->group(function () {
        Route::post('/logout', [AdminSessionController::class, 'destroy'])->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::resource('admin-users', AdminUserController::class)
            ->except(['show'])
            ->parameters(['admin-users' => 'adminUser'])
            ->middleware('can:viewAny,App\\Models\\Admin');
        Route::resource('plans', PlanController::class)
            ->except(['show'])
            ->middleware('can:viewAny,App\\Models\\Plan');
        Route::get('/seo-pages', [SeoPageController::class, 'index'])->name('seo-pages.index');
        Route::get('/seo-pages/{seoPage}/edit', [SeoPageController::class, 'edit'])->name('seo-pages.edit');
        Route::put('/seo-pages/{seoPage}', [SeoPageController::class, 'update'])->name('seo-pages.update');
        Route::get('/tenants/data', TenantDataTableController::class)->name('tenants.data');
        Route::get('/tenants/{tenant}/billing', [TenantSubscriptionController::class, 'show'])
            ->name('tenants.billing.show');
        Route::put('/tenants/{tenant}/billing', [TenantSubscriptionController::class, 'update'])
            ->name('tenants.billing.update');
        Route::post('/tenants/{tenant}/billing/plan', [TenantSubscriptionController::class, 'store'])
            ->name('tenants.billing.plan');
        Route::post('/tenants/{tenant}/billing/renew', [TenantSubscriptionController::class, 'renew'])
            ->name('tenants.billing.renew');
        Route::get('/tenants/{tenant}/metrics', TenantMetricsController::class)
            ->name('tenants.metrics');
        Route::post('/tenants/{tenant}/provisioning-retry', [TenantController::class, 'retryProvisioning'])
            ->name('tenants.provisioning.retry');
        Route::resource('tenants', TenantController::class)->except(['show', 'destroy']);
    });
});

Route::middleware(['auth:web', 'tenant.initialize'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'tenant'])->name('dashboard');
    Route::get('/purchase-orders/data', PurchaseOrderDataTableController::class)
        ->name('tenant.purchase-orders.data');
    Route::post('/purchase-orders/{purchaseOrder}/convert-to-sales-order', PurchaseOrderToSalesOrderController::class)
        ->name('tenant.purchase-orders.convert-to-sales-order');
    Route::resource('purchase-orders', PurchaseOrderController::class)
        ->parameters(['purchase-orders' => 'purchaseOrder'])
        ->names([
            'index' => 'tenant.purchase-orders.index',
            'create' => 'tenant.purchase-orders.create',
            'store' => 'tenant.purchase-orders.store',
            'show' => 'tenant.purchase-orders.show',
            'edit' => 'tenant.purchase-orders.edit',
            'update' => 'tenant.purchase-orders.update',
            'destroy' => 'tenant.purchase-orders.destroy',
        ]);
    Route::get('/purchase-orders/{purchaseOrder}/pdf', [PurchaseOrderController::class, 'pdf'])
        ->name('tenant.purchase-orders.pdf');
    Route::get('/sales-orders/data', SalesOrderDataTableController::class)
        ->name('tenant.sales-orders.data');
    Route::post('/sales-orders/{salesOrder}/deliveries', [SalesDeliveryController::class, 'store'])->name('tenant.sales-orders.deliveries.store');
    Route::post('/sales-orders/{salesOrder}/items/{item}/close', [SalesDeliveryController::class, 'closeLine'])->name('tenant.sales-orders.items.close');
    Route::post('/purchase-orders/{purchaseOrder}/receipts', [PurchaseReceiptController::class, 'store'])->name('tenant.purchase-orders.receipts.store');
    Route::post('/purchase-orders/{purchaseOrder}/items/{item}/close', [PurchaseReceiptController::class, 'closeLine'])->name('tenant.purchase-orders.items.close');
    Route::post('/sales-orders/{salesOrder}/convert-to-purchase-order', SalesOrderToPurchaseOrderController::class)
        ->name('tenant.sales-orders.convert-to-purchase-order');
    Route::patch('/sales-orders/{salesOrder}/status', [SalesOrderController::class, 'updateStatus'])
        ->name('tenant.sales-orders.status.update');
    Route::resource('sales-orders', SalesOrderController::class)
        ->parameters(['sales-orders' => 'salesOrder'])
        ->names([
            'index' => 'tenant.sales-orders.index',
            'create' => 'tenant.sales-orders.create',
            'store' => 'tenant.sales-orders.store',
            'show' => 'tenant.sales-orders.show',
            'edit' => 'tenant.sales-orders.edit',
            'update' => 'tenant.sales-orders.update',
            'destroy' => 'tenant.sales-orders.destroy',
        ]);
    Route::get('/sales-orders/{salesOrder}/pdf', [SalesOrderController::class, 'pdf'])
        ->name('tenant.sales-orders.pdf');
    Route::prefix('reports/orders')->name('tenant.reports.orders.')->group(function () {
        Route::get('/', [OrderReportController::class, 'overview'])->name('index');
        Route::get('/sales', [OrderReportController::class, 'sales'])->name('sales');
        Route::get('/procurement', [OrderReportController::class, 'procurement'])->name('procurement');
        Route::get('/cross-order', [OrderReportController::class, 'crossOrder'])->name('cross-order');
        Route::get('/delivery-receiving', [OrderReportController::class, 'deliveryReceiving'])->name('delivery-receiving');
        Route::get('/export/csv', [OrderReportController::class, 'exportCsv'])->name('export.csv');
        // Deprecated: UI button removed for now
        Route::get('/export/pdf', [OrderReportController::class, 'exportPdf'])->name('export.pdf');
    });
    Route::get('/contacts/{customer}/sales-orders/data', SalesOrderDataTableController::class)
        ->name('tenant.contacts.sales-orders.data');
    Route::get('/contacts/{customer}/purchase-orders/data', PurchaseOrderDataTableController::class)
        ->name('tenant.contacts.purchase-orders.data');
    Route::get('/contacts/lookup', [CustomerController::class, 'lookup'])
        ->name('tenant.contacts.lookup');
    Route::get('/contacts/data', CustomerDataTableController::class)->name('tenant.contacts.data');
    Route::resource('contacts', CustomerController::class)
        ->parameters(['contacts' => 'customer'])
        ->names([
            'index' => 'tenant.contacts.index',
            'create' => 'tenant.contacts.create',
            'store' => 'tenant.contacts.store',
            'show' => 'tenant.contacts.show',
            'edit' => 'tenant.contacts.edit',
            'update' => 'tenant.contacts.update',
            'destroy' => 'tenant.contacts.destroy',
        ]);
    Route::get('/datasheets/data', DatasheetDataTableController::class)->name('tenant.datasheets.data');
    Route::resource('datasheets', DatasheetController::class)
        ->only(['index', 'create', 'store'])
        ->names([
            'index' => 'tenant.datasheets.index',
            'create' => 'tenant.datasheets.create',
            'store' => 'tenant.datasheets.store',
        ]);
    Route::post('/datasheets/editor', [DatasheetController::class, 'prepare'])
        ->name('tenant.datasheets.prepare');
    Route::get('/datasheets/editor/{draft}', [DatasheetController::class, 'editor'])
        ->name('tenant.datasheets.editor');
    Route::post('/datasheets/editor/{draft}/preview', [DatasheetController::class, 'preview'])
        ->name('tenant.datasheets.preview');
    Route::post('/datasheets/editor/{draft}/back', [DatasheetController::class, 'backToSetup'])
        ->name('tenant.datasheets.editor.back');
    Route::post('/datasheets/{datasheet}/revision', [DatasheetController::class, 'revision'])
        ->name('tenant.datasheets.revision');
    Route::get('/datasheets/{datasheet}/download', [DatasheetController::class, 'download'])
        ->name('tenant.datasheets.download');
    Route::post('/datasheets/{datasheet}/retry', [DatasheetController::class, 'retry'])
        ->name('tenant.datasheets.retry');
    Route::get('/datasheet-lookups/models', [DatasheetController::class, 'modelsLookup'])
        ->name('tenant.datasheets.lookups.models');
    Route::get('/datasheet-lookups/models/{valveModel}', [DatasheetController::class, 'modelLookup'])
        ->name('tenant.datasheets.lookups.model');

    Route::middleware('tenant.admin')->group(function () {
        Route::get('/settings', [CompanySettingsController::class, 'edit'])->name('tenant.settings.edit');
        Route::put('/settings', [CompanySettingsController::class, 'update'])->name('tenant.settings.update');
        Route::get('/tax-groups/data', TaxGroupDataTableController::class)->name('tenant.tax-groups.data');
        Route::post('/tax-groups/seed-defaults', [TaxGroupController::class, 'seedDefaults'])
            ->name('tenant.tax-groups.seed-defaults');
        Route::resource('tax-groups', TaxGroupController::class)
            ->parameters(['tax-groups' => 'taxGroup'])
            ->names([
                'index' => 'tenant.tax-groups.index',
                'create' => 'tenant.tax-groups.create',
                'store' => 'tenant.tax-groups.store',
                'edit' => 'tenant.tax-groups.edit',
                'update' => 'tenant.tax-groups.update',
                'destroy' => 'tenant.tax-groups.destroy',
            ])
            ->except(['show']);
        Route::get('/materials/data', MaterialDataTableController::class)->name('tenant.materials.data');
        Route::resource('materials', MaterialController::class)
            ->names([
                'index' => 'tenant.materials.index',
                'create' => 'tenant.materials.create',
                'store' => 'tenant.materials.store',
                'edit' => 'tenant.materials.edit',
                'update' => 'tenant.materials.update',
            ])
            ->except(['show', 'destroy']);
        Route::get('/valve-models/data', ValveModelDataTableController::class)->name('tenant.valve-models.data');
        Route::resource('valve-models', ValveModelController::class, [
            'parameters' => ['valve-models' => 'valveModel'],
        ])
            ->names([
                'index' => 'tenant.valve-models.index',
                'show' => 'tenant.valve-models.show',
                'create' => 'tenant.valve-models.create',
                'store' => 'tenant.valve-models.store',
                'edit' => 'tenant.valve-models.edit',
                'update' => 'tenant.valve-models.update',
            ])
            ->except(['destroy']);
        Route::prefix('valve-models/{valveModel}')->name('tenant.valve-models.')->group(function () {
            Route::get('/dimensions', [ValveDimensionController::class, 'index'])->name('dimensions.index');
            Route::post('/dimensions', [ValveDimensionController::class, 'store'])->name('dimensions.store');
            Route::put('/dimensions/{dimension}', [ValveDimensionController::class, 'update'])->name('dimensions.update');
            Route::delete('/dimensions/{dimension}', [ValveDimensionController::class, 'destroy'])->name('dimensions.destroy');
            Route::get('/bom', [ValveBomTemplateController::class, 'index'])->name('bom.index');
            Route::post('/bom', [ValveBomTemplateController::class, 'store'])->name('bom.store');
            Route::put('/bom/{bom}', [ValveBomTemplateController::class, 'update'])->name('bom.update');
            Route::delete('/bom/{bom}', [ValveBomTemplateController::class, 'destroy'])->name('bom.destroy');
        });
    });

    Route::get('/media/{category}/{path}', MediaController::class)
        ->where('category', 'logos|schematics')
        ->where('path', '.*')
        ->name('tenant.media');
});

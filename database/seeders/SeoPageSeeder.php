<?php

namespace Database\Seeders;

use App\Models\SeoPage;
use App\Support\SeoManager;
use Illuminate\Database\Seeder;

class SeoPageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'page_key' => 'home',
                'label' => 'Landing Page',
                'path' => '/',
                'meta_title' => 'ValveDesk · Valve datasheets, orders & reports',
                'meta_description' => 'ValveDesk helps industrial valve companies manage datasheets, sales orders, purchase orders, deliveries, and reports in one workspace.',
            ],
            [
                'page_key' => 'features.datasheets',
                'label' => 'Datasheets Feature',
                'path' => '/features/datasheets',
                'meta_title' => 'Datasheets · ValveDesk',
                'meta_description' => 'Create accurate valve technical datasheets from saved models, track revisions, and download clean PDFs.',
            ],
            [
                'page_key' => 'features.sales-orders',
                'label' => 'Sales Orders Feature',
                'path' => '/features/sales-orders',
                'meta_title' => 'Sales Orders · ValveDesk',
                'meta_description' => 'Create sales orders, calculate GST and totals, follow production, and record deliveries in one simple workspace.',
            ],
            [
                'page_key' => 'features.purchase-orders',
                'label' => 'Purchase Orders Feature',
                'path' => '/features/purchase-orders',
                'meta_title' => 'Purchase Orders · ValveDesk',
                'meta_description' => 'Create purchase orders for materials and outsourcing, link them to sales orders, and track goods receipts.',
            ],
            [
                'page_key' => 'features.reports',
                'label' => 'Reports Overview Feature',
                'path' => '/features/reports',
                'meta_title' => 'Reports · ValveDesk',
                'meta_description' => 'Track sales, purchases, pending deliveries, goods receipts, and GST summaries in one place.',
            ],
            [
                'page_key' => 'features.reports.overview-schedule',
                'label' => 'Report — Overview & Schedule',
                'path' => '/features/reports/overview-schedule',
                'meta_title' => 'Overview & Schedule Report · ValveDesk',
                'meta_description' => 'See work in production, due sales orders, expected purchase deliveries, and drafts waiting for approval.',
            ],
            [
                'page_key' => 'features.reports.sales-analytics',
                'label' => 'Report — Sales Analytics',
                'path' => '/features/reports/sales-analytics',
                'meta_title' => 'Sales Analytics Report · ValveDesk',
                'meta_description' => 'Review customers, projects, valves, GST summaries, sales value, and team activity.',
            ],
            [
                'page_key' => 'features.reports.procurement-analytics',
                'label' => 'Report — Purchase Analytics',
                'path' => '/features/reports/procurement-analytics',
                'meta_title' => 'Purchase Analytics Report · ValveDesk',
                'meta_description' => 'Compare suppliers, purchase spend, materials, GST details, and purchase team activity.',
            ],
            [
                'page_key' => 'features.reports.cross-order-links',
                'label' => 'Report — Linked Orders',
                'path' => '/features/reports/cross-order-links',
                'meta_title' => 'Linked Orders Report · ValveDesk',
                'meta_description' => 'Match Sales Orders with Purchase Orders, compare estimated profit, and spot orders waiting for buying.',
            ],
            [
                'page_key' => 'features.reports.delivery-receiving',
                'label' => 'Report — Delivery & Receiving',
                'path' => '/features/reports/delivery-receiving',
                'meta_title' => 'Delivery & Receiving Report · ValveDesk',
                'meta_description' => 'Track items still to send, items still to receive, on-time delivery percentage, and challan/GRN registers.',
            ],
        ];

        foreach ($pages as $page) {
            SeoPage::firstOrCreate(
                ['page_key' => $page['page_key']],
                [
                    ...$page,
                    'robots' => 'index,follow',
                ]
            );
        }

        SeoManager::forgetCache();
    }
}

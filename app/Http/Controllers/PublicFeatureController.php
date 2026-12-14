<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PublicFeatureController extends Controller
{
    private const FEATURES = [
        'sales-orders' => [
            'title' => 'Sales Orders',
            'eyebrow' => 'Trading · Sales',
            'description' => 'Prepare customer orders, keep commercial details together, and follow each commitment from draft through delivery.',
            'highlights' => [
                'Create customer commitments with an order date, requested delivery date, customer PO number, project reference, and notes.',
                'Use active tenant Contacts and combine valve model and dimension selections with custom trading, outsourcing, or service lines.',
                'Calculate quantities, unit prices, discounts, GST, line totals, and the final order total consistently on the server.',
                'Save an approved order with customer and valve snapshots, keep commercial fields locked, and generate a private PDF.',
                'Move confirmed work through Draft, production, inspection, dispatch, delivery, hold, or cancellation statuses.',
                'Record delivery challans and dispatched quantities, and create linked Purchase Orders for external supply.',
            ],
            'steps' => [
                'Choose an active Contact and enter customer PO, project, date, and delivery details.',
                'Add catalogue valve lines or custom work, then review quantities, prices, discounts, GST, and delivery dates.',
                'Save as Draft or review and approve the order to lock its commercial details.',
                'Follow the order through its execution stages, create purchasing where needed, and record dispatches.',
                'Download the A4 PDF and keep historical customer, item, and project details unchanged.',
            ],
            'capabilities' => [
                ['title' => 'Flexible order lines', 'description' => 'Combine catalog valve and dimension selections with manufacturing, trading, outsourcing, and service descriptions.'],
                ['title' => 'Accurate totals', 'description' => 'Server-calculated subtotal, discount, tax, and grand total values remain the authoritative commercial result.'],
                ['title' => 'Controlled approval', 'description' => 'Draft orders can be edited or deleted. Approved and later-stage orders keep commercial fields read-only.'],
                ['title' => 'Historical snapshots', 'description' => 'Customer details and selected valve configurations are saved with the order so later catalog edits do not rewrite history.'],
                ['title' => 'Execution tracking', 'description' => 'Follow production, hold, inspection, ready-for-dispatch, partial dispatch, full dispatch, delivered, and cancelled stages.'],
                ['title' => 'Connected purchasing', 'description' => 'Create linked Purchase Orders for external supply and record delivery challans with quantities and transport details.'],
            ],
            'guardrails' => [
                'Line and order totals are recalculated by the server; the browser does not decide the final value.',
                'Only Draft orders can be edited or deleted. Status changes keep commercial fields locked.',
                'SO-YYYY-0001 numbers, item snapshots, and customer snapshots are tenant-scoped and preserved for reporting.',
                'The current workflow does not include invoicing, payment, or warehouse stock ledgers.',
            ],
        ],
        'purchase-orders' => [
            'title' => 'Purchase Orders',
            'eyebrow' => 'Trading · Procurement',
            'description' => 'Manage supplier and outsourcing commitments with clear line items, approval controls, and delivery follow-up.',
            'highlights' => [
                'Capture supplier, order date, expected delivery date, notes, item quantities, prices, discounts, GST, and line totals.',
                'Select an active supplier Contact and add valve, dimension, material, purchase, outsourcing, job-work, or service lines.',
                'Save Draft or Approved orders, preserve supplier and item snapshots, and lock commercial details after approval.',
                'Record goods receipt notes with accepted and rejected quantities for approved Purchase Orders.',
                'Create Purchase Orders from eligible Sales Orders or convert an approved Purchase Order back to a Sales Order.',
                'Download the A4 Purchase Order PDF and close individual lines when procurement is complete.',
            ],
            'steps' => [
                'Choose an active supplier Contact and enter order and expected-delivery details.',
                'Add valves, materials, or custom work and review quantities, prices, discounts, GST, and supply type.',
                'Save as Draft or approve the order to lock its commercial details.',
                'Record goods receipts, accepted quantities, rejected quantities, and supplier challan information.',
                'Follow remaining quantities, close lines where appropriate, and download the private PO PDF.',
            ],
            'capabilities' => [
                ['title' => 'Complete supplier setup', 'description' => 'Use tenant Contacts for supplier names and details while recording order dates, delivery expectations, and notes.'],
                ['title' => 'Multiple supply types', 'description' => 'Procure standard items or plan outsourcing, job work, and service work with clear supply classifications.'],
                ['title' => 'Master-data line items', 'description' => 'Choose active valve/dimension combinations or materials while supporting custom descriptions.'],
                ['title' => 'Goods receiving', 'description' => 'Record receipt dates, GRN numbers, supplier challans, accepted quantities, and rejected quantities.'],
                ['title' => 'Approval and snapshots', 'description' => 'Keep Draft POs editable and preserve approved supplier and item values as historical snapshots.'],
                ['title' => 'Order connections', 'description' => 'Maintain order-level links to Sales Orders and follow purchasing work from the original sales commitment.'],
            ],
            'guardrails' => [
                'Purchase Order numbers use independent PO-YYYY-0001 sequences.',
                'Only approved POs can receive goods. Over-receiving follows the tenant company setting and optional limit.',
                'Rejected quantity is recorded separately and does not reduce the still-to-receive quantity.',
                'The workflow does not add quotations, invoicing, payment, or inventory-ledger transactions.',
            ],
        ],
        'datasheets' => [
            'title' => 'Datasheets & Revisions',
            'eyebrow' => 'Engineering',
            'description' => 'Create consistent, project-specific valve datasheets from reusable engineering information.',
            'highlights' => [
                'Configure documents only from ready, active valve models with dimensions and BOM rows.',
                'Capture client, project, document number, model, line size, process conditions, and project-specific data.',
                'Edit a structured datasheet covering identification, engineering, actuation, compliance, quality, and sign-off.',
                'Preview the current form before it creates a record or queues a PDF.',
                'Freeze company, model, dimension, BOM, material, notes, project, and document values in an immutable snapshot.',
                'Generate private A4 PDFs, download generated revisions, retry failures, and preserve prior document versions.',
            ],
            'steps' => [
                'Choose a ready valve model and dimension, then enter client, project, and document details.',
                'Complete the engineering editor; reusable catalog defaults can be adapted for this datasheet only.',
                'Preview the PDF layout, return to edit if needed, and submit the final snapshot.',
                'A background job generates the private PDF; queued and failed states remain visible in the list.',
                'Create a linked revision when requirements change, with the next revision number allocated safely.',
            ],
            'capabilities' => [
                ['title' => 'Reusable valve catalog', 'description' => 'Use active models, controlled valve categories and types, dimension matrices, materials, standards, and ordered BOM templates.'],
                ['title' => 'Project-ready editor', 'description' => 'Record identification, operating conditions, mechanical construction, BOM, control performance, actuation, testing, quality, and sign-off.'],
                ['title' => 'Editable per document', 'description' => 'Model and BOM prefills can be changed in the datasheet without modifying reusable catalog records.'],
                ['title' => 'Accurate snapshot PDF', 'description' => 'The PDF uses only the persisted immutable snapshot, even if company or catalog details change later.'],
                ['title' => 'Revision history', 'description' => 'Clone a generated source datasheet, allocate a monotonic revision number, and keep earlier snapshots and PDFs unchanged.'],
                ['title' => 'Quota and queue safety', 'description' => 'Dynamic monthly limits, tenant-aware jobs, private storage, secure downloads, and failed-job retries support controlled usage.'],
            ],
            'guardrails' => [
                'Only tenant-owned active models with at least one valid dimension and one BOM row are eligible.',
                'Preview does not create a datasheet or queue a PDF. Submission creates the immutable record first.',
                'Generated documents use the saved snapshot and are isolated to the owning tenant.',
                'Control-performance fields apply to Control / Modulating valve categories; other models do not show them.',
            ],
            'included_sections' => [
                ['title' => 'A · Identification', 'description' => 'Client, project, document, valve model, revision, status, and selected dimension details.'],
                ['title' => 'B · Operating conditions', 'description' => 'Project line size, process values, sizing basis, and applicable operating inputs.'],
                ['title' => 'C · Mechanical construction', 'description' => 'Body, bonnet, bore, ports, flange, flow characteristic, seat leakage, and end connections.'],
                ['title' => 'D · BOM', 'description' => 'Ordered component groups, part details, quantities, units, materials, and datasheet-specific edits.'],
                ['title' => 'E · Control performance', 'description' => 'Applicable control and modulating inputs, rangeability, characteristics, and performance values.'],
                ['title' => 'F · Actuation', 'description' => 'Actuator, accessories, fail position, action, supply, and project-specific actuation details.'],
                ['title' => 'G · Testing & compliance', 'description' => 'Testing, inspection, standards, certificates, compliance, and quality requirements.'],
                ['title' => 'H · Quality & sign-off', 'description' => 'ITP/TPI, witness points, documents, target dates, planning notes, and revision sign-off.'],
            ],
        ],
        'reports' => [
            'title' => 'Reports & Metrics',
            'eyebrow' => 'Reports',
            'description' => 'Use focused reports to review order progress, delivery and receiving work, sales, procurement, and links between records.',
            'highlights' => [
                'Work across five report areas: schedules, sales, procurement, linked orders, and delivery or receiving.',
                'Use advanced filters for dates, date basis, order status, contacts, supply or fulfilment type, catalog items, project, and creator.',
                'Review metrics and detailed tables with in-page tabs and familiar, plain-language labels.',
                'Export individual report sections as formula-safe CSV files or download the selected page as PDF.',
                'Open report-help explanations and metric tooltips to understand what each number measures.',
                'Keep all reporting tenant-scoped and private; public pages never expose live order or business data.',
            ],
            'steps' => [
                'Choose the report area that matches the question.',
                'Open Advanced filters and apply only the dates, statuses, contacts, items, project, or team values needed.',
                'Review the tabbed summaries and select the metric or table section you need.',
                'Export one section as CSV or download a PDF of the current report and active filters.',
            ],
            'capabilities' => [
                ['title' => 'Five focused areas', 'description' => 'Separate schedule and backlog views, sales analysis, procurement analysis, cross-order connections, and physical movement.'],
                ['title' => 'Advanced filtering', 'description' => 'Filter by date and date basis, SO or PO status, contact, fulfilment or supply type, valve model, material, project, and creator.'],
                ['title' => 'Accessible report tabs', 'description' => 'Keyboard-friendly tabs keep related reports together and retain the selected view in the URL and browser session.'],
                ['title' => 'Metric explanations', 'description' => 'Metric help and report-help panels explain calculations in familiar words, including estimated margins and pending quantities.'],
                ['title' => 'Private exports', 'description' => 'CSV values are protected against spreadsheet formula injection; PDF exports use the current tenant and active filters.'],
                ['title' => 'Operational follow-up', 'description' => 'Reports highlight due work, draft delays, linked margins, uncovered purchasing, receiving, dispatch, and on-time performance.'],
            ],
            'guardrails' => [
                'No tenant order, contact, customer, supplier, or report data is included on this public page.',
                'Report totals and metrics respect the current tenant, role permissions, and selected report filters.',
                'Estimated margin and datasheet references may be indicative rather than exact one-to-one accounting attribution.',
                'Pre-feature delivery and receiving movements are not backfilled into new delivery reports.',
            ],
            'report_pages' => [
                ['title' => 'Overview & Schedule', 'description' => 'Review sales work in progress, due sales and purchases, and drafts awaiting approval.', 'slug' => 'overview-schedule'],
                ['title' => 'Sales Analytics', 'description' => 'Explore sales by order, customer, project, valve demand, tax, and team activity.', 'slug' => 'sales-analytics'],
                ['title' => 'Procurement Analytics', 'description' => 'Review purchasing spend, suppliers, supply types, material demand, tax, and team activity.', 'slug' => 'procurement-analytics'],
                ['title' => 'Cross-Order & Links', 'description' => 'Compare linked sales and purchase orders, partners, uncovered purchasing, and datasheet references.', 'slug' => 'cross-order-links'],
                ['title' => 'Delivery & Receiving', 'description' => 'Follow items still to send or receive, delivery performance, and dispatch or receipt records.', 'slug' => 'delivery-receiving'],
            ],
        ],
    ];

    private const REPORTS = [
        'overview-schedule' => [
            'title' => 'Overview & Schedule',
            'eyebrow' => 'Reports · Order progress',
            'description' => 'See order progress, promised dates, receiving schedules, and drafts that are waiting for approval.',
            'highlights' => [
                'Review the Sales Order execution pipeline and work waiting at each stage.',
                'Find sales items and approved purchases that are due or late.',
                'See how long draft orders have been waiting and which need attention soon.',
                'Spot dispatch readiness, hold aging, stage cycle times, and approval bottlenecks.',
            ],
            'steps' => [
                'Choose Execution pipeline, Due sales, Purchase receiving, or Draft aging.',
                'Apply date, contact, status, fulfilment, supply, item, project, or team filters.',
                'Review the relevant metric cards and table, then export CSV or PDF.',
            ],
            'capabilities' => [
                ['title' => 'Execution pipeline', 'description' => 'A3b tracks the count and value of orders in every operational stage, hold aging, dispatch readiness, and stage cycle time.'],
                ['title' => 'Due sales', 'description' => 'A1 highlights open sales items approaching or past their promised delivery date, including missing-date and fulfilment mix details.'],
                ['title' => 'Purchase receiving', 'description' => 'A2 shows approved purchase commitments and supplier deliveries that are scheduled or overdue.'],
                ['title' => 'Draft aging', 'description' => 'A3 identifies drafts waiting for approval, aging buckets, at-risk due dates, and average approval turnaround.'],
            ],
            'guardrails' => [
                'Missing delivery or purchase dates remain visible instead of being silently treated as current.',
                'Cancelled and draft orders are separated from confirmed backlog reporting according to the report definition.',
                'The overview supports current and eligible report filters, not unauthenticated tenant data.',
            ],
            'is_report' => true,
        ],
        'sales-analytics' => [
            'title' => 'Sales Analytics',
            'eyebrow' => 'Reports · Sales',
            'description' => 'Understand sales order value and activity across customers, projects, valve demand, taxes, and team members.',
            'highlights' => [
                'Review sales order count, line count, subtotal, discount, GST, grand total, growth, and average order value.',
                'Compare customer concentration, repeat customers, dormant contacts, project values, and customer PO references.',
                'Separate manufacturing, trading, outsourcing, and service work and compare monthly demand.',
                'Analyze valve model, size, pressure class, end connection, catalog, custom line share, and unit prices.',
                'Review discount thresholds, GST by tax percentage, customer GST details, and user order activity.',
            ],
            'steps' => [
                'Choose Order book, Customers & projects, Fulfilment & valve demand, or Tax & team.',
                'Filter by date, SO status, customer, project, fulfilment type, valve model, and creator.',
                'Read the tab-specific metrics and table, then export CSV or PDF.',
            ],
            'capabilities' => [
                ['title' => 'A4 · Sales order book', 'description' => 'Period totals, Draft-to-Confirmed conversion, fulfilment counts, average order value, and period growth.'],
                ['title' => 'A5 · Customer sales', 'description' => 'Customer totals, revenue share, repeat orders, average value, last order date, and dormant contacts.'],
                ['title' => 'A6 · Projects and customer POs', 'description' => 'Project and customer PO rollups, committed value, dates, order count, and fulfilment mix.'],
                ['title' => 'A7 · Fulfilment mix', 'description' => 'Manufacturing, trading, outsourcing, and service line counts, quantities, value share, and monthly trend.'],
                ['title' => 'A8 · Valve demand', 'description' => 'Valve category, type, model, size, pressure class, end connection, quantity, value, and custom-line share.'],
                ['title' => 'A9-A10 · Tax and team', 'description' => 'GST and discount registers plus Sales Order creation and approval activity by tenant team member.'],
            ],
            'guardrails' => [
                'Confirmed sales excludes Draft and Cancelled orders unless the report or filter explicitly changes that scope.',
                'Sales tables use stored order and line totals; reports do not silently recompute commercial values.',
                'Average and concentration figures reflect the active filters and selected date basis.',
            ],
            'is_report' => true,
        ],
        'procurement-analytics' => [
            'title' => 'Procurement Analytics',
            'eyebrow' => 'Reports · Procurement',
            'description' => 'Review purchase commitments across suppliers, supply types, materials, taxes, and procurement activity.',
            'highlights' => [
                'Track approved and draft Purchase Order totals, quantities, discounts, GST, and average PO value.',
                'Compare suppliers, promised lead time, spend concentration, supply types, and item categories.',
                'Review material and valve demand, weighted unit cost, latest prices, and supplier price variance.',
                'Review purchase discount and GST registers and procurement activity by team member.',
            ],
            'steps' => [
                'Choose Spend summary, Suppliers & supply, Material demand, or Tax & team.',
                'Filter by date, PO status, supplier, supply type, valve model, material, project, and creator.',
                'Compare supplier and item metrics, then export the required section or PDF.',
            ],
            'capabilities' => [
                ['title' => 'A11 · Spend summary', 'description' => 'Purchase totals over time for approved and Draft POs, subtotal, discount, GST, average PO value, and spend trend.'],
                ['title' => 'A12 · Supplier analysis', 'description' => 'Supplier PO count, spend share, last PO date, and minimum, average, and maximum promised lead time.'],
                ['title' => 'A13 · Supply and item mix', 'description' => 'Purchase, outsourcing, job work, and service spend by valve, material, or custom item category.'],
                ['title' => 'A14 · Demand and unit prices', 'description' => 'Ordered quantities, spend, weighted unit cost, and minimum, maximum, latest, and average supplier prices.'],
                ['title' => 'Purchase GST register', 'description' => 'Purchase tax and discount details grouped for accounting review.'],
                ['title' => 'Procurement team activity', 'description' => 'Purchase creation and approval activity and handled approved value by user.'],
            ],
            'guardrails' => [
                'Approved and Draft purchase commitments are represented separately where the report defines them.',
                'Supplier concentration and lead-time figures depend on approved purchase records and active filters.',
                'The report focuses on purchase commitments; it is not a warehouse stock or payment ledger.',
            ],
            'is_report' => true,
        ],
        'cross-order-links' => [
            'title' => 'Cross-Order & Links',
            'eyebrow' => 'Reports · Connected records',
            'description' => 'Bring related sales, purchasing, partner, and datasheet information together for follow-up.',
            'highlights' => [
                'Compare linked Sales Orders and Purchase Orders, including dates and estimated profit.',
                'Find external sales work that is still waiting for purchasing.',
                'Review partners used as both customers and suppliers, and datasheets matched to sales work.',
                'Identify delivery or receipt timing gaps and indicative schedule risks across linked orders.',
            ],
            'steps' => [
                'Choose Margin & schedule, Uncovered & partners, or Datasheet reference.',
                'Filter by date, SO or PO status, contact, project, fulfilment or supply type, and other report fields.',
                'Review linked values and gaps, then export the selected table or filtered PDF.',
            ],
            'capabilities' => [
                ['title' => 'A15 · Margin and schedule', 'description' => 'Compare linked SO and PO value, suppliers, requested and expected dates, estimated margin, and schedule mismatch.'],
                ['title' => 'A16 · Uncovered work', 'description' => 'Find open trading or outsourcing sales lines without a linked Purchase Order and flag held work separately.'],
                ['title' => 'A17 · Dual-role partners', 'description' => 'View Contacts used as both customers and suppliers, including Sales, Purchase, and net activity totals.'],
                ['title' => 'A18 · Datasheet reference', 'description' => 'Correlate datasheets with Sales Orders by project, client, and valve model while noting that attribution can be indicative.'],
            ],
            'guardrails' => [
                'Linked margin is indicative, especially when references are shared or quantities differ.',
                'A linked order may cover only part of a Sales Order line; the report does not add a line-allocation ledger.',
                'Datasheet matching is inferred from project, client, or model references unless exact attribution is added later.',
            ],
            'is_report' => true,
        ],
        'delivery-receiving' => [
            'title' => 'Delivery & Receiving',
            'eyebrow' => 'Reports · Order movement',
            'description' => 'Follow items still to send or receive, partial deliveries and receipts, and delivery performance.',
            'highlights' => [
                'Review Sales Order backlog with ordered, dispatched, and still-to-send quantities and values.',
                'Follow Purchase Order receiving with ordered, accepted, rejected, and still-to-receive quantities.',
                'Identify overdue work, partial movement, and on-time Customer and Supplier performance.',
                'Review chronological dispatch challan and goods-receipt activity.',
                'Record challan and GRN numbers, transport or supplier details, notes, and created-by audit information.',
            ],
            'steps' => [
                'Choose Still to send, Still to receive, On-time performance, or the delivery/receipt register.',
                'Filter to the order, contact, item, project, date range, or movement status.',
                'Review remaining quantities and overdue work, then export the section or full page.',
            ],
            'capabilities' => [
                ['title' => 'B1 · Still to send', 'description' => 'Pending Sales Order quantities, pending value, promised dates, partial movement, and overdue backlog aging.'],
                ['title' => 'B2 · Still to receive', 'description' => 'Pending Purchase Order quantities, accepted and rejected receipts, pending value, supplier, and overdue aging.'],
                ['title' => 'B3 · On-time performance', 'description' => 'Customer and supplier on-time percentages, actual lead time, promised lead time, and schedule slippage.'],
                ['title' => 'B4 · Movement register', 'description' => 'Chronological dispatch challan and goods receipt entries for Stores and operations reconciliation.'],
            ],
            'guardrails' => [
                'Rejected receipt quantity is separate and does not reduce still-to-receive quantity.',
                'Over-delivery and over-receiving are controlled by tenant company settings and an optional percentage limit.',
                'Short-closing a sales or purchase line is available as an explicit warehouse or operations follow-up action.',
                'Movements entered before this workflow was introduced are not backfilled automatically.',
            ],
            'is_report' => true,
        ],
    ];

    public function show(string $feature): View
    {
        return $this->renderPage(self::FEATURES, $feature);
    }

    public function report(string $report): View
    {
        return $this->renderPage(self::REPORTS, $report);
    }

    private function renderPage(array $pages, string $slug): View
    {
        abort_unless(isset($pages[$slug]), 404);

        $feature = $pages[$slug];
        $feature['slug'] = $slug;

        if ($pages === self::FEATURES) {
            return match ($slug) {
                'sales-orders' => view('features.sales-orders', ['feature' => $feature]),
                'purchase-orders' => view('features.purchase-orders', ['feature' => $feature]),
                'datasheets' => view('features.datasheets', ['feature' => $feature]),
                'reports' => view('features.reports', ['feature' => $feature]),
            };
        }

        return view('features.report', ['feature' => $feature]);
    }
}

# Phase 8 - Trading Contacts, Sales Orders, and Purchase Orders

## Status

Implemented on the tenant application. This phase adds the master Contact registry
and the first order-management workflows for trading, manufacturing, outsourcing,
job work, and service lines.

## Scope

### 1. Contacts

The UI calls this module **Contacts** because the same business partner can be
used as a customer on a Sales Order or a supplier on a Purchase Order. The
underlying table and model remain `customers` and `Customer`.

Contacts are tenant-scoped and contain:

- Required business name and an optional unique code
- Contact person, email, primary and alternate phone
- GSTIN, GST state (`state_code` and `state_name` selected from the central `states`
  master table with 2-digit GSTIN prefix auto-suggestion), and website
- Billing and shipping addresses
- Notes and active/inactive state
- Created/updated timestamps and soft deletion

Contacts intentionally do not contain:

- Party type
- Currency
- Payment terms
- Credit terms

Only the name is required. Active Contact names and non-empty codes must be unique.
Validation ignores soft-deleted records, allowing a historical contact to be
archived and its identity reused when required. The DataTables listing supports
server-side search, sorting, and pagination. The normal UI provides list, create,
view, and edit actions; soft deletion remains available at the backend resource
endpoint.

### 2. Sales Orders

Sales Orders represent customer commitments and support:

- Active Contact selection as the customer
- Customer PO number and project reference
- Order date and requested delivery date
- Notes
- Dynamic line items with quantity, unit, unit price, discount, tax, delivery date,
  and fulfilment type
- A combined Valve Model + Valve Dimension selector sourced from active tenant
  master data
- Custom service or trading descriptions when no valve configuration is selected

Order numbers use the format `SO-YYYY-0001`. Number allocation is transaction-safe
and uses a yearly sequence locked inside the tenant database transaction.

An order currently uses:

- **Draft** (`draft`) - editable and soft deletable
- **Approved** (`approved`) - read-only; update and delete requests return `403`

Planned Sales Order status extension (spec only; not yet implemented — see
[`docs/order-reports-and-metrics-spec.md`](../order-reports-and-metrics-spec.md) Phase A
for full transition rules and implementation instructions):

- **In Production** (`in_production`) - set after confirmation when the operator starts the manufacturing/assembly job
- **On Hold** (`on_hold`) - set when a job or order is temporarily stopped/paused
- **Production Completed** (`production_completed`) - shop-floor fabrication/assembly is finished
- **QC / Testing** (`under_inspection`) - pressure/seat-leakage testing (e.g., API 598) or TPI witness inspection in progress
- **Ready for Dispatch** (`ready_for_dispatch`) - testing/packing finished and staged for shipment
- **Partially Dispatched** (`partially_dispatched`) - part of the order has shipped; remaining balance pending
- **Dispatched** (`dispatched`) - full order shipped out to customer/transporter
- **Delivered / Completed** (`delivered`) - delivery confirmed or service completed
- **Cancelled** (`cancelled`) - permanently called off
- **Access & Locking:** All statuses beyond `draft` keep commercial fields read-only (`403` on edit/delete). No separate role/permission check is required at this stage beyond authenticated tenant access. Status transitions are recorded in `activity_logs`, while Sales Order PDFs continue omitting internal status.

Line totals and the order totals are recalculated on the server:

- `subtotal = sum(quantity * unit_price)`
- `discount_total = sum(discount_amount)`
- `tax_total = sum(tax_amount)`
- `grand_total = subtotal - discount_total + tax_total`

The customer name, code, addresses, contact details, and selected valve model and
dimension are snapshotted on save. Later master-data edits do not change historical
order details.

### 3. Purchase Orders

Purchase Orders represent supplier and outsourcing commitments and support:

- Active Contact selection as the supplier
- Order date and expected delivery date
- Notes
- Dynamic line items with quantity, unit, unit price, discount, tax, delivery
  date, and supply type
- Item selection from active Valve Model + Dimension combinations and active
  Materials
- Custom descriptions when no master item is selected

Purchase Orders deliberately do not include a linked Sales Order, Sales Order
item, supplier quotation, or delivery location.

Order numbers use the format `PO-YYYY-0001`. Purchase and Sales Order sequences
are independent, and allocation uses the same transaction and row-lock strategy.

Purchase Orders use the same Draft and Approved lifecycle. Supplier details and
selected Valve/Dimension or Material details are snapshotted at save time.
Approved orders are immutable through the edit and delete endpoints.

### 4. Order reports

Tenant users get read-only reporting over Contacts, Sales Orders, and Purchase
Orders under the **Reports** group in the sidebar. Full report and metric
definitions live in
[`docs/order-reports-and-metrics-spec.md`](../order-reports-and-metrics-spec.md)
(§5 describes the current UI); in brief:

- **Five pages:** Overview & Schedule, Sales Analytics, Procurement Analytics,
  Cross-Order & Links, and Delivery & Receiving, each with `routeIs()` active
  styling. There is no in-page tab navigation between these pages.
- **Overview tabs:** Execution pipeline, Due sales, Purchase receiving, and
  Draft aging (ARIA tablist with keyboard navigation, persisted via URL hash
  and `sessionStorage` key `order-reports-overview-tab`). The shared six-KPI
  strip is hidden on Overview and its KPIs are redistributed into the tab they
  belong to.
- **Sales tabs:** Order book (A4), Customers & projects (A5+A6), Fulfilment &
  valve demand (A7+A8), and Tax & team (A9+A10), with the same ARIA/keyboard/
  hash/`sessionStorage` (`sales-reports-tab`) behaviour. Each table has its own
  metrics grid directly above it — the four sales-relevant KPIs (Confirmed
  sales, Overdue SO lines, Uncovered external SOs, Draft pipeline) are
  redistributed into their tabs; the two purchase KPIs are not shown on this
  page. Each of the seven Sales tables shows its `<h2>` title above its
  metrics grid (descriptions are not shown).
- **Procurement tabs:** Spend summary (A11), Suppliers & supply (A12+A13),
  Material demand (A14), and Tax & team (Purchase discount & GST register +
  Procurement team activity), with the same ARIA/keyboard/hash/
  `sessionStorage` (`procurement-reports-tab`) behaviour. Each table has its
  own metrics grid directly above it — the three procurement-relevant KPIs
  (Approved purchases, Overdue PO lines, Draft pipeline) are redistributed
  into their tabs; the three sales KPIs are not shown on this page. Each of
  the six Procurement tables shows its `<h2>` title above its metrics grid
  (descriptions are not shown).
- **Cross-Order & Links tabs:** A15–A18 appear as three small tabs — Margin
  & schedule (default), Uncovered & partners, Datasheet reference. Only
  Uncovered external SOs (plus that table's Uncovered lines) is redistributed
  onto Uncovered & partners; the other shared-strip KPIs are not shown on
  this page. The shared strip therefore appears on none of the four report
  pages. Each of the four Cross-Order tables shows its `<h2>` title above its
  metrics grid (descriptions are not shown).
- **Advanced filters:** all filters (dates first, then date basis, SO/PO
  status, contact, fulfilment/supply type, valve model, material, project
  reference, created by) live inside a modal opened from the page header, with
  an `N active` badge for non-default values. No filter inputs are shown on the
  report page itself.
- **Metric help:** Overview, Sales, Procurement, and Cross-Order metric
  labels and table headers carry Lucide `circle-help` tooltips via
  `<x-metric-help>` (135 usages: 20 Overview, 49 Sales, 45 Procurement,
  21 Cross-Order), written in simple English from the `OrderReportService`
  metric definitions. All report labels, headings, filter names, PDF text,
  and CSV columns follow the same rule: simple, familiar words for Indian
  users (expand `SO`/`PO` and abbreviations such as `AOV`/`MoM`/`Qty`;
  avoid `uncovered`, `fulfilment`, `overdue`, `taxable`, `grand total`,
  `concentration`, `turnaround`, `lead time`); keep `GST`/`GSTIN`.
- **Exports:** The **Download PDF** button has been removed from the reports
  header UI (the `tenant.reports.orders.export.pdf` route is marked deprecated in
  `routes/web.php`). **Export CSV** is provided per report section across all 5
  report pages as a clean, background-free text link (`.report-export-link`)
  right-aligned in `.report-head-row` directly above each table. CSV is streamed
  with formula-injection escaping.
- **Guest feature pages:** Signed-out visitors can read public overviews for
  Sales Orders, Purchase Orders, Datasheets, Reports, and each of the five
  report areas. These pages contain no tenant data and link to sign-in; the
  operational pages remain behind authenticated tenant initialization.

## User interface

All three modules follow the shared semantic CSS design system (Tailwind CSS was
removed in favor of `tokens.css`, `layout.css`, `components.css`,
`marketing.css`, and `app.css`):

- Layered neutral canvas (`#f4f6f9` body, `#f8fafc` sidebar, `#f1f5f9` table
  headers) with crisp white bordered `.panel` cards (`--radius-lg`,
  `--shadow-sm`) across listings, forms, view pages, and reports
- Single-line responsive DataTables listing toolbars (`.panel-toolbar`) with
  TomSelect status filters on both **Sales orders** and **Purchase orders**
  (`draft` / `approved`), search, sorting, and pagination
- Keyboard shortcuts on listing pages: `/` focuses the search input, `Escape`
  clears the focused search input and refreshes results (or blurs if empty)
- Joined `input-group` controls (`.input-row` + `.btn-square-add`) for
  Customer/Supplier/Client TomSelect dropdowns paired with quick-create `+`
  buttons
- Reordered collapsible tenant sidebar with no section title labels
  (`nav-section-title` removed) and no `localStorage` persistence — only the
  active menu opens on page load/refresh
- Compact Blade forms wrapped in `.panel.panel-body` with consistent
  `app-main--padded` page padding (excluded on the full-screen datasheet editor)
- Dynamic add/remove line-item rows
- Live line and summary totals in the browser
- Server-side validation and server-calculated authoritative totals
- Draft and approval actions with distinct visual treatment
- Lucide view, PDF, and edit controls where applicable

Every operational query is tenant-scoped through the initialized `tenant`
database connection. Order references are validated against the active tenant's
Contacts, valve catalog, dimensions, and Materials.

## PDF output

Sales Order and Purchase Order PDFs are generated on demand with DOMPDF and
streamed inline to the browser. The application does not persist generated order
PDFs.

The A4 documents use a clean black-and-white commercial layout with:

- Tenant/company letterhead
- Customer or supplier details and addresses
- Order number and dates
- `Items` table
- Subtotal, discount, tax, and grand total
- Notes and signature areas

Sales Order PDFs intentionally omit status, commercial terms, and fulfilment
sections. Responses are private and non-cacheable.

## Tenant database objects

This phase adds these tenant tables:

- `customers`
- `sales_order_sequences`
- `sales_orders`
- `sales_order_items`
- `purchase_order_sequences`
- `purchase_orders`
- `purchase_order_items`

Sales and Purchase Orders retain foreign-key references to their Contact and
master-item records while also storing display snapshots for historical accuracy.

## Routes

The feature is exposed under authenticated tenant initialization:

| Module | Resource routes | Additional routes |
|---|---|---|
| Contacts | `/contacts` | `/contacts/data` |
| Sales Orders | `/sales-orders` | `/sales-orders/data`, `/sales-orders/{id}/pdf` |
| Purchase Orders | `/purchase-orders` | `/purchase-orders/data`, `/purchase-orders/{id}/pdf` |
| Order reports | `/reports/orders` (Overview), `/reports/orders/sales`, `/reports/orders/procurement`, `/reports/orders/cross-order` | `/reports/orders/export/csv`, `/reports/orders/export/pdf` |

## Verification

Focused coverage exists for:

- Contact create, update, uniqueness, inactive fields, search, and tenant isolation
- Sales Order create/update/delete, validation, snapshots, numbering, totals,
  approval locking, listing/detail, and inline PDF
- Purchase Order create/update/delete, master-item snapshots, totals, listing,
  and inline PDF
- Order reports render all four pages, respect filters, enforce tenant
  isolation, and export CSV (with formula-injection neutralization) and PDF
  (`tests/Feature/TenantOrderReportsTest.php`)

Run the focused feature set with:

```sh
php artisan test --compact tests/Feature/TenantContactTest.php tests/Feature/TenantSalesOrderCrudTest.php tests/Feature/TenantSalesOrderFormTest.php tests/Feature/TenantPurchaseOrderCrudTest.php tests/Feature/TenantPurchaseOrderFormTest.php tests/Feature/TenantOrderReportsTest.php
```

## Current boundaries

- Contacts can represent either customers or suppliers; there is no party-type
  classification.
- There is no Sales Order-to-Purchase Order quantity allocation or automatic
  outsourcing link.
- Delivery and goods-receiving records are available through the Phase B
  workflow. There is no invoice, payment, or stock ledger workflow in this phase.
- Approval is a status transition from a draft; no multi-level approval history is
  recorded yet.
- Dynamic GST Tax Configuration (`tax_groups` / `tax_group_components`, Phase 1),
  central `states` + Company/Contact state codes + Valve Model/Material `hsn_code`
  & `default_tax_group_id` (Phase 2), nested item-tax snapshot tables
  (`sales_order_item_taxes`, `purchase_order_item_taxes`) with zero-recalculation
  Show/PDF breakdowns (Phase 3), and GST component + HSN/SAC report summaries
  (Phase 4) are implemented as documented in
  [`docs/gst-tax-configuration-and-hsn-plan.md`](../gst-tax-configuration-and-hsn-plan.md).
- All extended Sales Order execution statuses beyond `draft` and `approved`
  (`in_production`, `on_hold`, `production_completed`, `under_inspection`,
  `ready_for_dispatch`, `partially_dispatched`, `dispatched`, `delivered`,
  `cancelled`) are specified in
  [`docs/order-reports-and-metrics-spec.md`](../order-reports-and-metrics-spec.md)
  and are not yet implemented in the application.
- On MySQL, the active-record uniqueness contract is enforced by Form Request
  validation because nullable `deleted_at` values in a composite unique index do
  not provide strict active-only uniqueness by themselves.


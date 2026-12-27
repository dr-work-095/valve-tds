# Sales Order & Purchase Order Reports and Metrics Specification

## 1. Overview & Purpose

This specification defines the reporting, analytics, and operational tracking capabilities for **Sales Orders**, **Purchase Orders**, and **Contacts** in the `valve-tds` tenant application.

It is split into two phases so the team can ship immediate reporting value from the existing schema while planning a clean, additive extension for **pending deliveries** and **goods receiving (GRN)**:

- **Phase A — Sales Order Execution Statuses + Immediate Reports & Metrics:** Defines the full Sales Order operational status lifecycle (11 statuses from `draft` to `delivered`/`cancelled`) and immediate reporting built on existing tenant tables (`sales_orders`, `sales_order_items`, `purchase_orders`, `purchase_order_items`, `customers`, `sales_order_purchase_order_references`, `purchase_order_sales_order_references`, `generated_datasheets`, `valve_models`, `valve_dimensions`, `materials`, and `activity_logs`).
- **Phase B — Delivery & Receiving Tracking + Backlog Reports:** Adds lightweight dispatch and receiving (GRN) tracking to enable true quantity-based **Pending Sales Deliveries**, **Pending Purchase Receiving**, **Partial Fulfilment**, and **On-Time Delivery (OTD)** metrics.

> **Implementation status (2026-12-27):** Both Phase A and Phase B report pages are implemented under the collapsible **Reports** sidebar submenu with 5 child links — **Overview & schedule**, **Sales analytics**, **Purchase analytics**, **Linked orders**, and **Delivery & receiving**. Section 5 reflects the current UI: shared semantic CSS (Tailwind removed), layered `#f4f6f9` neutral canvas with white cards, soft-blue **Advanced filters** modal, grey circular **Help** button (`.btn-round-icon`), enhanced `<x-metric-help>` tooltips, and plain background-free **Export CSV** links (`.report-export-link`) right-aligned above each table. The **Download PDF** header button has been removed and the `tenant.reports.orders.export.pdf` route is marked deprecated in `routes/web.php`.

---

## 2. Current Schema Baseline & Boundaries

Grounded in [`docs/plan/08-trading-contacts-and-orders.md`](plan/08-trading-contacts-and-orders.md) and the tenant migrations:

### 2.1 Existing Data Available

| Entity | Key Tables | Available Fields Relevant to Reporting |
|---|---|---|
| **Contacts** | `customers` | `id`, `name`, `code`, `gstin`, `is_active`, `deleted_at` (shared for both customers and suppliers; no party-type, currency, or payment/credit terms) |
| **Sales Orders** | `sales_orders`, `sales_order_items`, `sales_order_sequences` | `order_number` (`SO-YYYY-0001`), `customer_id`, `customer_name`, `customer_code`, `customer_snapshot`, `customer_po_number`, `project_reference`, `order_date`, `requested_delivery_date`, `status` (currently `draft`, `approved`; Phase A adds full operational lifecycle statuses), `subtotal`, `discount_total`, `tax_total`, `grand_total`, `created_by_user_id`, `updated_by_user_id`; line-level `valve_model_id`, `valve_dimension_id`, `valve_snapshot`, `description`, `quantity`, `unit`, `unit_price`, `discount_percentage`, `discount_amount`, `tax_percentage`, `tax_amount`, `line_total`, `delivery_date`, `fulfilment_type` (`manufacturing`, `trading`, `outsourcing`, `service`) |
| **Purchase Orders** | `purchase_orders`, `purchase_order_items`, `purchase_order_sequences` | `order_number` (`PO-YYYY-0001`), `supplier_id`, `supplier_name`, `supplier_code`, `supplier_snapshot`, `order_date`, `expected_delivery_date`, `status` (`draft`, `approved`), `subtotal`, `discount_total`, `tax_total`, `grand_total`, `created_by_user_id`, `updated_by_user_id`; line-level `item_type` (`valve`, `material`, or `null`), `item_id`, `valve_model_id`, `valve_dimension_id`, `material_id`, `item_snapshot`, `description`, `quantity`, `unit`, `unit_price`, `discount_percentage`, `discount_amount`, `tax_percentage`, `tax_amount`, `line_total`, `delivery_date`, `supply_type` (`purchase`, `outsourcing`, `job_work`, `service`) |
| **Order Links** | `sales_order_purchase_order_references`, `purchase_order_sales_order_references` | Order-level links created during SO↔PO conversion (`sales_order_id`, `purchase_order_id`, `created_by_user_id`, `created_at`) |
| **Catalog & TDS** | `valve_models`, `valve_dimensions`, `materials`, `valve_bom_templates`, `generated_datasheets` | Model category/type, size/pressure/connection matrix, standard/optional materials, BOM quantities per valve, TDS `project_reference` / `client_name` / `status` |
| **Audit Trail** | `activity_logs` | `user_id`, `module`, `module_ref_id`, `message`, `created_at` |

### 2.2 Current Boundaries

1. Order `status` in the live codebase currently uses `draft` and `approved` (Phase A below specifies the full 11-status Sales Order lifecycle prior to implementation). Purchase Orders currently use `draft` and `approved`.
2. There are no line-level dispatched/received quantity fields, delivery challans, Goods Receipt Notes (GRN), invoices, payments, or inventory ledgers yet (covered in Phase B).
3. SO↔PO links are order-level references without line-item quantity allocation.
4. Contacts do not store currency (all calculations use tenant base currency) or payment/credit terms.

---

## 3. Phase A — Sales Order Status Workflow & Immediate Reports

### 3.0 Phase A Implementation Instructions: Sales Order Status Lifecycle (Spec Only)

Before or alongside building the Phase A reports, extend **Sales Orders** to support the full order-to-delivery lifecycle below. *(Note: Specification only—do not implement until scheduled.)*

#### A. Canonical Sales Order Statuses (11 Statuses)

| # | Key | Display Label | Stage Group | Purpose / When Used |
|---|---|---|---|---|
| 1 | `draft` | **Draft** | Draft | Order created; editable and soft-deletable; not yet confirmed. |
| 2 | `approved` | **Approved** | Open Confirmed | Commercial terms locked; confirmed and queued to start procurement/production/fulfilment. |
| 3 | `in_production` | **In Production** | Open Confirmed | Operator has started manufacturing/assembly job for the SO. |
| 4 | `on_hold` | **On Hold** | Open Confirmed (Paused) | Job or order temporarily stopped or moved out; can resume to an active status. |
| 5 | `production_completed` | **Production Completed** | Open Confirmed | Shop-floor fabrication/assembly finished; awaiting testing/QC or dispatch staging. |
| 6 | `under_inspection` | **QC / Testing** | Open Confirmed | Pressure/seat-leakage testing (e.g., API 598) or TPI witness/hold inspection in progress. |
| 7 | `ready_for_dispatch` | **Ready for Dispatch** | Open Confirmed | Inspection/packing completed; valves/goods staged and ready to ship. |
| 8 | `partially_dispatched` | **Partially Dispatched** | Open Confirmed | Part of the ordered quantity/lines shipped; remaining balance still pending dispatch. |
| 9 | `dispatched` | **Dispatched** | Fulfilled | Full order shipped out / handed over to transporter. |
| 10 | `delivered` | **Delivered / Completed** | Fulfilled | Customer delivery confirmed (or service completed); order fully closed. |
| 11 | `cancelled` | **Cancelled** | Cancelled | Order permanently terminated/called off (excluded from active revenue and backlog). |

#### B. Allowed Status Transitions

- **`draft`** → `approved` (via existing Save & Approve), `cancelled`, or soft-delete
- **`approved`** → `in_production`, `ready_for_dispatch` *(e.g. trading items)*, `delivered` *(e.g. service items)*, `on_hold`, `cancelled`
- **`in_production`** → `production_completed`, `on_hold`, `cancelled`
- **`on_hold`** → resume to `approved`, `in_production`, `production_completed`, `under_inspection`, or `ready_for_dispatch`; or terminate as `cancelled`
- **`production_completed`** → `under_inspection`, `ready_for_dispatch`, `on_hold`, `cancelled`
- **`under_inspection`** → `ready_for_dispatch`, `in_production` *(rework)*, `on_hold`, `cancelled`
- **`ready_for_dispatch`** → `partially_dispatched`, `dispatched`, `on_hold`, `cancelled`
- **`partially_dispatched`** → `dispatched`, `on_hold`
- **`dispatched`** → `delivered`
- **Terminal statuses:** `delivered`, `cancelled` (no further operational transitions)

#### C. Technical Implementation Instructions for Phase A

1. **Database Schema:** `sales_orders.status` is already `VARCHAR(30)` (`string('status', 30)->default('draft')`), so no column-type change is needed to persist the 11 status keys. Add an index on `sales_orders (status, requested_delivery_date)` for report queries.
2. **Centralized Status Definition:** Create a dedicated enum or support class (e.g., `App\Support\SalesOrderStatus`) defining canonical status keys, display labels, badge colors, stage groups (`draft`, `open_confirmed`, `fulfilled`, `cancelled`), and allowed transition map so controllers, Form Requests, views, and reports share one source of truth.
3. **Permissions & Locking:**
   - **No extra permission or role checks are required at this stage**—any authenticated tenant user (`auth:web` + `tenant.initialize`) may transition Sales Order statuses.
   - Keep `SalesOrderController::ensureDraft()` (`403` on `edit`, `update`, `destroy`) enforced for **all** non-`draft` statuses (`approved` through `cancelled`).
   - Keep **Create Purchase Order** enabled for active pre-dispatch statuses (`approved`, `in_production`, `production_completed`, `under_inspection`, `ready_for_dispatch`, and optionally `on_hold` with a warning), and disabled on `draft`, `dispatched`, `delivered`, and `cancelled`.
4. **Status Update Endpoint & Validation:**
   - Add a dedicated route (e.g., `PATCH /sales-orders/{salesOrder}/status`) and Form Request validating `status` against the allowed transitions from `$salesOrder->status` plus an optional `status_note` (`nullable|string|max:500`).
   - Execute inside `DB::connection('tenant')->transaction(...)` with `lockForUpdate()` to avoid concurrent transition races.
5. **Audit Trail & Stage Timestamps:**
   - Log every status change in `activity_logs` (`module = 'sales_order'`, `module_ref_id = $salesOrder->id`, structured message containing `from_status -> to_status` and optional note) so Phase A reports can compute time-in-stage, queue time, and hold aging without requiring extra columns.
6. **UI & PDF Behavior:**
   - Add a status-transition control/modal on `tenant.sales-orders.show`, status badges in `SalesOrderDataTableController` and `tenant.sales-orders.index`, and a DataTable status filter.
   - Keep `tenant.sales-orders.pdf` omitting internal execution status per [`docs/plan/08-trading-contacts-and-orders.md`](plan/08-trading-contacts-and-orders.md).

#### D. Reporting Status Groups Used Across Phase A & Phase B

- **Open Confirmed (Pending Fulfilment/Dispatch):** `approved`, `in_production`, `on_hold`, `production_completed`, `under_inspection`, `ready_for_dispatch`, `partially_dispatched`
- **Fulfilled / Shipped:** `dispatched`, `delivered`
- **Confirmed Sales Orders (All Active + Fulfilled):** All statuses except `draft` and `cancelled`
- **Cancelled:** `cancelled` (excluded from revenue, demand, and overdue delivery schedules; reported separately as cancellation metrics)

### 3.1 Schedule, Due-Date & Approval Bottleneck Reports

#### Report A1: Due & Overdue Sales Delivery Schedule
- **Audience:** Sales, Production, Management
- **Purpose:** Track open confirmed Sales Orders (not yet fully `dispatched`, `delivered`, or `cancelled`) and line items approaching or past their promised delivery date.
- **Source:** `sales_orders` + `sales_order_items` (`status IN ('approved', 'in_production', 'on_hold', 'production_completed', 'under_inspection', 'ready_for_dispatch', 'partially_dispatched')`)
- **Effective Due Date Logic:** `COALESCE(sales_order_items.delivery_date, sales_orders.requested_delivery_date)`
- **Columns:** `SO Number`, `Order Date`, `Status`, `Customer`, `Customer PO #`, `Project Ref`, `Line #`, `Item / Valve Spec`, `Fulfilment Type`, `Qty & Unit`, `Line Total`, `Promised Delivery Date`, `Schedule Status`, `Days Overdue / Remaining`
- **Summary & Metrics:**
  - Single total count and value (`total_count`, `total_value = SUM(line_total)`), without multi-period bucket breakdown cards for now
  - Line-level `Overdue` / `Scheduled` / `No Date` status indicator and overdue totals (`SUM(line_total)`)
  - Breakdown of due value by `fulfilment_type` (`manufacturing`, `trading`, `outsourcing`, `service`)
  - Count/value of open confirmed SOs missing any delivery date

#### Report A2: Expected Purchase Receiving Schedule
- **Audience:** Procurement, Stores, Operations
- **Purpose:** Visibility into upcoming supplier deliveries and overdue POs based on promised dates.
- **Source:** `purchase_orders` + `purchase_order_items` (`status = 'approved'`)
- **Effective Due Date Logic:** `COALESCE(purchase_order_items.delivery_date, purchase_orders.expected_delivery_date)`
- **Columns:** `PO Number`, `Order Date`, `Supplier`, `Line #`, `Item Type`, `Item / Valve / Material Spec`, `Supply Type`, `Qty & Unit`, `Line Total`, `Expected Date`, `Schedule Status`, `Days Overdue / Remaining`
- **Summary & Metrics:**
  - Single total count and value (`total_count`, `total_value = SUM(line_total)`), without multi-period bucket breakdown cards for now
  - Line-level `Overdue` / `Scheduled` / `No Date` status indicator and overdue commitment value
  - Count/value of approved POs missing an expected delivery date

#### Report A3: Draft Aging & Approval Bottleneck Report
- **Audience:** Operations, Sales Lead, Procurement Lead
- **Purpose:** Identify unapproved `draft` Sales Orders and Purchase Orders that risk delaying fulfilment or procurement.
- **Source:** `sales_orders`, `purchase_orders` (`status = 'draft'`), optionally joined with `activity_logs`
- **Columns:** `Order Type (SO/PO)`, `Order Number`, `Partner`, `Order Date`, `Target Delivery Date`, `Grand Total`, `Created By`, `Days in Draft`, `Urgency Flag`
- **Key Metrics:**
  - Total count and value of pending drafts (SO vs. PO)
  - Draft aging buckets (`0–2 days`, `3–7 days`, `8–14 days`, `15+ days`)
  - **At-Risk Drafts:** Drafts whose `requested_delivery_date` / `expected_delivery_date` is already in the past or within 7 days
  - Average approval turnaround time (for confirmed orders: `approved_at - created_at` via `activity_logs` or `updated_at`)

#### Report A3b: Sales Order Execution Pipeline, Production & On-Hold Tracking
- **Audience:** Production, QC/Inspection, Dispatch, Operations, Sales
- **Purpose:** Monitor every Sales Order across all operational stages (`approved`, `in_production`, `on_hold`, `production_completed`, `under_inspection`, `ready_for_dispatch`, `partially_dispatched`, `dispatched`, `delivered`, `cancelled`).
- **Source:** `sales_orders` + `sales_order_items` + `activity_logs`
- **Columns:** `SO Number`, `Customer`, `Project Ref`, `Order Date`, `Requested Delivery Date`, `Current Status`, `Fulfilment Mix`, `Grand Total`, `Days in Current Status`, `Last Status Changed By`, `Hold / Status Note`
- **Key Metrics:**
  - **Stage Funnel Breakdown:** Count and `grand_total` per status across the full lifecycle (`approved` → `in_production` → `production_completed` → `under_inspection` → `ready_for_dispatch` → `partially_dispatched` → `dispatched` → `delivered`)
  - **On-Hold Aging & Value at Risk:** Orders stuck in `on_hold` aged by days (`0–2`, `3–7`, `8–14`, `15+` days) and `on_hold` orders whose `requested_delivery_date` is approaching or overdue
  - **Dispatch Readiness Queue:** Count and value sitting in `production_completed`, `under_inspection`, and `ready_for_dispatch` awaiting shipment
  - **Stage Cycle Times (via `activity_logs`):** Average days from `approved` → `in_production` (queue time), `in_production` → `production_completed` (shop-floor time), `production_completed` → `ready_for_dispatch` (QC/packing time), and `ready_for_dispatch` → `dispatched` (dispatch lag)
  - **Hold & Cancellation Rates:** % of confirmed SOs that entered `on_hold` and % moved to `cancelled` in the period

---

### 3.2 Sales Order Commercial & Engineering Demand Reports

#### Report A4: Sales Order Book & Revenue Summary
- **Audience:** Management, Finance, Sales
- **Purpose:** Period-over-period sales performance and pipeline visibility.
- **Source:** `sales_orders`
- **Grouping:** Day, Week, Month, Quarter, or Year by `order_date`
- **Key Metrics:**
  - Order count & line-item count (`draft` vs open confirmed vs fulfilled [`dispatched`/`delivered`] vs `cancelled`)
  - `SUM(subtotal)`, `SUM(discount_total)`, `SUM(tax_total)`, `SUM(grand_total)` for confirmed (non-draft, non-cancelled) SOs
  - Average Order Value (`AVG(grand_total)` for confirmed SOs)
  - Period-over-period growth % (MoM / QoQ / YoY)
  - Draft-to-Confirmed conversion rate (%) and Cancellation rate (%)

#### Report A5: Customer-Wise Sales & Concentration Report
- **Audience:** Sales, Management
- **Purpose:** Evaluate top customers, revenue concentration, and ordering frequency.
- **Source:** `sales_orders` + `customers`
- **Columns:** `Customer Name`, `Code`, `GSTIN`, `Active Status`, `Confirmed Order Count`, `Draft Count`, `Cancelled Count`, `Subtotal`, `Discount Total`, `Tax Total`, `Grand Total`, `% Share of Revenue`, `Avg Order Value`, `Last Order Date`
- **Key Metrics:**
  - Top N customers by confirmed `grand_total` (`status NOT IN ('draft', 'cancelled')`)
  - Revenue concentration (Top 5 / Top 10 customer % share)
  - Repeat vs. one-time customer count in period
  - Dormant customers (active contacts with past SOs but no orders in last 60/90 days)

#### Report A6: Project & Customer PO Tracking Report
- **Audience:** Project Management, Sales
- **Purpose:** Consolidate multiple SOs tied to the same industrial project or customer PO.
- **Source:** `sales_orders`
- **Grouping:** `project_reference` and/or `customer_id + customer_po_number`
- **Key Metrics:**
  - Number of SOs and line items per project
  - Total committed project value (`grand_total`)
  - Earliest `order_date` and latest `requested_delivery_date`
  - Fulfilment mix per project (`manufacturing` vs `trading` vs `outsourcing` vs `service`)

#### Report A7: Sales Fulfilment Mix Report
- **Audience:** Production, Operations, Management
- **Purpose:** Understand workload split across internal manufacturing, trading, outsourcing, and service.
- **Source:** `sales_order_items` joined with `sales_orders` (`status NOT IN ('draft', 'cancelled')`)
- **Grouping:** `fulfilment_type` (`manufacturing`, `trading`, `outsourcing`, `service`)
- **Key Metrics:**
  - Line count, total quantity (grouped by unit where meaningful), pre-tax net value (`line_total - tax_amount`), `line_total`, and % revenue share per `fulfilment_type`
  - Monthly trend of `manufacturing` vs `trading` vs `outsourcing` vs `service`

#### Report A8: Valve Model, Size, Pressure Class & End Connection Demand
- **Audience:** Engineering, Production Planning, Inventory
- **Purpose:** Identify fast-moving valve configurations from `valve_snapshot` and master catalog links.
- **Source:** `sales_order_items` (`valve_model_id IS NOT NULL` + custom lines grouped separately) joined with `valve_models` and `sales_orders`
- **Grouping Dimensions:** `valve_category`, `valve_type`, `model_name`, `size_inch` / `size_dn`, `pressure_class`, `end_connection`
- **Key Metrics:**
  - Total ordered quantity by model/dimension tuple
  - Number of distinct orders and customers buying each configuration
  - Total sales value and average selling unit price per configuration
  - Catalog vs. custom/non-catalog line share

#### Report A9: Commercial Discount & Tax (GST) Register
- **Audience:** Finance, Accounts, Sales Management
- **Purpose:** Audit discounting behavior and summarize GST/tax amounts for accounting reconciliation.
- **Source:** `sales_orders` + `sales_order_items` (and parallel view for `purchase_orders` + `purchase_order_items`)
- **Key Metrics:**
  - Weighted average discount % (`discount_total / subtotal * 100`)
  - Orders/lines exceeding a configurable discount threshold (e.g., > 10%)
  - Tax summary grouped by `tax_percentage`, customer/supplier `gstin`, and month

#### Report A10: Team / User Order Activity Report
- **Audience:** Tenant Admin, Sales/Procurement Managers
- **Purpose:** Track order creation and approval output per tenant user (`created_by_user_id`, `updated_by_user_id`).
- **Source:** `sales_orders`, `purchase_orders`, central `users`
- **Key Metrics:**
  - SOs and POs created vs. approved per user
  - Total approved order value handled per user

---

### 3.3 Purchase Order Spend & Supplier Reports

#### Report A11: Procurement Spend Summary
- **Audience:** Procurement, Finance, Management
- **Purpose:** Track total purchasing commitments over time.
- **Source:** `purchase_orders`
- **Grouping:** Day, Week, Month, Quarter, or Year by `order_date`
- **Key Metrics:**
  - Approved vs. Draft PO count and `grand_total`
  - `subtotal`, `discount_total`, `tax_total`, Average PO Value
  - Period-over-period spend trend

#### Report A12: Supplier-Wise Spend & Lead-Time Report
- **Audience:** Procurement, Management
- **Purpose:** Measure supplier concentration, spend volume, and quoted lead times.
- **Source:** `purchase_orders` + `customers`
- **Columns:** `Supplier Name`, `Code`, `GSTIN`, `PO Count (Approved/Draft)`, `Subtotal`, `Discount Total`, `Tax Total`, `Grand Total`, `% Share of Total Spend`, `Avg Promised Lead Time (Days)`, `Last PO Date`
- **Key Metrics:**
  - Top suppliers by spend
  - Promised lead time (`expected_delivery_date - order_date`) min / avg / max per supplier
  - Supplier concentration risk (% spend with top 3/5 suppliers)

#### Report A13: Supply Type & Item Category Spend Breakdown
- **Audience:** Procurement, Production, Accounts
- **Purpose:** Distinguish raw material purchasing from outsourcing, job work, and external services.
- **Source:** `purchase_order_items` joined with `purchase_orders` (`status = 'approved'`)
- **Grouping:** `supply_type` (`purchase`, `outsourcing`, `job_work`, `service`) × `item_type` (`valve`, `material`, `custom`)
- **Key Metrics:**
  - Spend, % of total spend, line count, and PO count per combination

#### Report A14: Material & Valve Procurement Demand + Unit Price Variance
- **Audience:** Procurement, Costing, Engineering
- **Purpose:** Analyze unit prices and quantities across suppliers for identical materials or valves.
- **Source:** `purchase_order_items` (`material_id` or `valve_model_id + valve_dimension_id`) joined with `purchase_orders`, `materials`, `valve_models`
- **Grouping:** `material_id` (code, name, category) or `(valve_model_id, valve_dimension_id)`
- **Key Metrics:**
  - Total quantity ordered per unit
  - Total spend and weighted average unit cost
  - **Price Variance:** Min, Max, Latest, and Average `unit_price` across suppliers for the same item/unit
  - Price trend over time (detecting supplier rate increases)

---

### 3.4 Cross-Order, Margin & Datasheet Integration Reports

#### Report A15: Linked SO ↔ PO Margin & Schedule Alignment Report
- **Audience:** Management, Operations, Sales, Procurement
- **Purpose:** Evaluate profitability and delivery risk on orders linked via `sales_order_purchase_order_references` and `purchase_order_sales_order_references`.
- **Source:** `sales_orders`, `purchase_orders`, and both reference tables
- **Columns:** `SO Number`, `Customer`, `SO Date`, `SO Requested Delivery`, `SO Subtotal`, `Linked PO Number(s)`, `Supplier(s)`, `PO Expected Delivery`, `Linked PO Subtotal`, `Estimated Gross Margin`, `Estimated Margin %`, `Schedule Alignment Status`
- **Key Metrics:**
  - `Estimated Gross Margin = SO subtotal - SUM(linked PO subtotal)` (note: flagged as *indicative* when multiple SOs/POs share references or partial quantities differ)
  - **Schedule Mismatch Flag:** Highlights pairs where `PO expected_delivery_date > SO requested_delivery_date` (or `PO expected_delivery_date` is within a narrow buffer, e.g., < 2 days before SO delivery)

#### Report A16: Uncovered Outsourcing / Trading Sales Orders
- **Audience:** Procurement, Operations
- **Purpose:** Prevent missed customer commitments by spotting open confirmed SOs (pre-dispatch) that require external procurement but lack a linked PO.
- **Source:** `sales_orders` + `sales_order_items` (`status IN ('approved', 'in_production', 'on_hold', 'production_completed', 'under_inspection', 'ready_for_dispatch', 'partially_dispatched')` and `fulfilment_type IN ('outsourcing', 'trading')`) left-joined to `sales_order_purchase_order_references`
- **Key Metrics:**
  - Count and value of open confirmed SOs with `outsourcing` / `trading` lines and zero linked POs (with `on_hold` orders flagged separately so procurement does not buy unnecessarily for stopped jobs)
  - Days since SO approval / days until `requested_delivery_date`

#### Report A17: Dual-Role Business Partner Summary
- **Audience:** Management, Finance
- **Purpose:** Because Contacts in `customers` act as both customers and suppliers, provide a consolidated partner view.
- **Source:** `customers` + `sales_orders` + `purchase_orders`
- **Columns:** `Contact Name`, `Code`, `SO Count`, `Total Sales (SO)`, `PO Count`, `Total Purchases (PO)`, `Net Balance (Sales - Purchases)`
- **Key Metrics:** Identify partners who are both buyers and vendors/subcontractors (common in valve job-work and trading networks).

#### Report A18: Datasheet-to-Sales-Order Reference Report
- **Audience:** Sales Engineering, Management
- **Purpose:** Correlate technical datasheet generation activity with commercial Sales Orders.
- **Source:** `generated_datasheets` + `sales_orders` (matched by normalized `project_reference`, `client_name`/`customer_name`, or `valve_model_id`)
- **Key Metrics:**
  - Datasheets generated (`status = 'generated'`) by `valve_model_id` / `project_reference` alongside matching confirmed SO count and value (`status NOT IN ('draft', 'cancelled')`)
  - Note: Exact 1:1 attribution is inferred unless an optional `generated_datasheet_id` reference is added to `sales_orders` or `sales_order_items`.

---

## 4. Phase B — Delivery & Receiving (GRN) Extension + Reports

This phase directly enables **"Pending Deliveries"**, **"Pending Receiving"**, **"Partial Shipments/Receipts"**, and **"On-Time Delivery (OTD)"** reports.

### 4.1 Proposed Additive Tenant Schema

To preserve immutability of approved commercial order pricing and snapshots while tracking physical movement:

1. **Order & Line Fulfilment Statuses** (complementing the Phase A Sales Order `status` lifecycle, or synchronizing `partially_dispatched` / `dispatched` / `delivered` automatically from delivery events):
   - Keep `sales_orders.status` aligned with the 11 Phase A statuses (`partially_dispatched`, `dispatched`, `delivered` updated automatically or validated against recorded deliveries) and add line-level `fulfilment_status` on `sales_order_items`: `pending`, `partially_delivered`, `delivered`, `closed`
   - Add `receiving_status` on `purchase_orders` and `purchase_order_items`: `pending`, `partially_received`, `received`, `closed`
   - Cache or compute `delivered_quantity` on `sales_order_items` and `received_quantity` on `purchase_order_items` (`DECIMAL(12,3)`).
2. **Delivery & Receipt Event Ledgers (Recommended for Audit & Aging/OTD):**
   - `sales_deliveries` (`id`, `sales_order_id`, `delivery_number`, `delivery_date`, `challan_number`, `transporter`, `notes`, `created_by_user_id`, timestamps)
   - `sales_delivery_items` (`id`, `sales_delivery_id`, `sales_order_item_id`, `quantity`, `notes`)
   - `purchase_receipts` (`id`, `purchase_order_id`, `receipt_number` / GRN #, `received_date`, `supplier_challan_number`, `notes`, `created_by_user_id`, timestamps)
   - `purchase_receipt_items` (`id`, `purchase_receipt_id`, `purchase_order_item_id`, `accepted_quantity`, `rejected_quantity`, `notes`)
3. **Validation Rules:**
   - Only confirmed Sales Orders (`status NOT IN ('draft', 'cancelled', 'delivered')`) can record deliveries, and only `approved` Purchase Orders can record receipts.
   - Total delivered/received quantity per line cannot exceed ordered `quantity` unless an explicit over-delivery tolerance is configured.
   - All transactions execute inside the `tenant` database connection.

### 4.2 Phase B Reports & Metrics

#### Report B1: Pending Sales Deliveries (Open Order Backlog)
- **Source:** `sales_orders` (`status NOT IN ('draft', 'cancelled', 'delivered')`), `sales_order_items`, `sales_delivery_items`
- **Core Formulas:**
  - `pending_qty = ordered_qty - delivered_qty`
  - `pending_ratio = pending_qty / ordered_qty`
  - `pending_value = line_total * (pending_qty / ordered_qty)`
- **Columns:** `SO Number`, `Customer`, `Customer PO #`, `Project Ref`, `Line #`, `Item / Valve Spec`, `Fulfilment Type`, `Ordered Qty`, `Delivered Qty`, `Pending Qty`, `Unit`, `Pending Value`, `Promised Delivery Date`, `Fulfilment Status`, `Overdue Days`
- **Metrics:**
  - Total Open Backlog Value & Total Pending Units
  - Split: `Unshipped (0% delivered)` vs. `Partially Delivered`
  - Backlog Aging (`On Track`, `1–7 days overdue`, `8–30 days overdue`, `31–60 days overdue`, `60+ days overdue`)

#### Report B2: Pending Purchase Receiving (Open PO / GRN Backlog)
- **Source:** `purchase_orders` (`status = 'approved'`), `purchase_order_items`, `purchase_receipt_items`
- **Core Formulas:**
  - `pending_receive_qty = ordered_qty - accepted_qty`
  - `pending_receive_value = line_total * (pending_receive_qty / ordered_qty)`
- **Columns:** `PO Number`, `Supplier`, `Line #`, `Item Type`, `Item / Material / Valve Spec`, `Supply Type`, `Ordered Qty`, `Received Qty`, `Rejected Qty`, `Pending Qty`, `Unit`, `Pending Value`, `Expected Date`, `Receiving Status`, `Overdue Days`
- **Metrics:**
  - Total Open PO Commitment Value
  - Partial Receipt Follow-up List (POs with `0 < received_qty < ordered_qty`)
  - Overdue Receiving Aging (`1–7`, `8–30`, `31+` days late)
  - Supplier Rejection Rate (`rejected_qty / (accepted_qty + rejected_qty)`)

#### Report B3: On-Time Delivery (OTD) & Lead-Time Performance
- **Customer OTD %:** `% of completed SO lines where final delivery_date <= promised delivery_date`
- **Supplier OTD %:** `% of completed PO lines where final received_date <= expected delivery_date`
- **Lead-Time Metrics:**
  - Actual Supplier Lead Time (`AVG(received_date - order_date)`) vs. Promised Lead Time (`AVG(expected_delivery_date - order_date)`)
  - Average Schedule Slippage (`AVG(actual_date - promised_date)` in days for late orders)

#### Report B4: Dispatch Challan & GRN Activity Register
- **Purpose:** Chronological operational log of every outgoing shipment (`sales_deliveries`) and incoming goods receipt (`purchase_receipts`) for stores reconciliation and monthly closing.
- **Metrics:** Daily/monthly units dispatched vs. received, value of goods dispatched vs. received.

#### Phase B implementation note (implemented 2026-12-12)
- **Page placement:** To keep pages simple, B1–B4 live on a dedicated 5th sidebar page **Delivery & Receiving** (`GET reports/orders/delivery-receiving`, route `tenant.reports.orders.delivery-receiving`) mirroring the existing report pages (shared header/filters, in-page tabs, metric-help icons, CSV per section, PDF section). No existing Phase A page/tab was changed except adding the shared **report help icon** in the header.
- **Report help icon / full-page modal:** The `?` button in the report header opens `partials/report-help-modal.blade.php` explaining every Phase B calculation in simple words (still to send/receive, rejected quantity, on-time %, register, no-backfill note). This satisfies the “one help icon per report page” requirement; the same modal is shown on all five report pages via `header-and-filters`. Per-metric `<x-metric-help>` tooltips remain for one-line explanations.
- **Decisions implemented:** (1) Auto status sync — recording a challan moves SO to Partly Dispatched / Sent when the existing transition allows it; Delivered stays manual. (2) Over-delivery configurable in **Company settings**: `allow_over_delivery` + `over_delivery_limit_percent` (0 = blocked). (3) Rejected quantity does **not** reduce still-to-receive. (4) Per-line short-close included for both sales and purchase lines. (5) B5 deferred. (6) No backfill for pre-feature movement (noted on the report page and in the help modal).
- **Entry points:** Challan form on sales-order detail, goods-receipt form on purchase-order detail (approved orders only; SO on-hold blocked). Numbers: `DC-YYYY-0001`, `GRN-YYYY-0001` via sequence tables.
- **CSV sections:** `pending-deliveries`, `pending-receipts`, `on-time-delivery`, `delivery-receipt-register` with simple labels (Still to send, Sent so far, Goods receipt no., Delivered on time %, etc.).
- **Tests:** `tests/Feature/TenantDeliveryReceivingTest.php` (delivery/receipt flow, over-delivery limit, report/CSV/PDF). Phase A test unchanged.

#### Report B5 (deferred): Manufacturing BOM Material Requirement Preview (Optional Planning Report)
- **Source:** Pending `manufacturing` SO lines (`pending_qty`) × `valve_bom_templates` (`quantity`, `standard_material_id`) vs. Open Material POs (`pending_receive_qty` per `material_id`).
- **Purpose:** Estimate material demand required by open manufacturing orders compared to incoming material POs (note: without a full stock ledger, this reflects *order-demand vs. incoming-PO* rather than warehouse stock on hand).

---

## 5. UX, Filtering, Export & Security Requirements

### 5.1 KPI Summary — Placement by Page and Tab

All KPIs respect the active filters (`OrderReportService::kpis()`). The six Phase A KPIs are **no longer shown as one strip on every page**:

- **Shared strip — no longer shown on any Phase A page:** Confirmed sales (value + SO count split open/fulfilled), Approved purchases (value + PO count), Overdue SO lines (count & value), Overdue PO lines (count & value), Draft pipeline (SO + PO counts), and Uncovered external SOs (count & value). This strip is rendered by `partials/header-and-filters.blade.php` only when `$activeTab` is not `overview`, `sales`, `procurement`, or `cross-order` (i.e. never on the four report pages).
- **Overview page:** the shared strip is hidden. The same six KPIs are redistributed into the Overview tab they belong to, above that tab's stats/table (see §5.3.2):
  - **Execution pipeline** — Confirmed sales, Uncovered external SOs
  - **Due sales** — Overdue SO lines (plus the tab's own Total)
  - **Purchase receiving** — Approved purchases, Overdue PO lines (plus the tab's own Total)
  - **Draft aging** — Draft pipeline
- **Sales Analytics page:** the shared strip is hidden. The four sales-relevant KPIs are redistributed into the Sales tabs they belong to (see §5.3.2): Confirmed sales and Overdue SO lines (Order book), Uncovered external SOs (Fulfilment & valve demand), and Draft pipeline (Tax & team). The two purchase KPIs (Approved purchases, Overdue PO lines) are not shown on this page.
- **Procurement Analytics page:** the shared strip is hidden. The three procurement-relevant KPIs are redistributed into the Procurement tabs they belong to (see §5.3.2): Approved purchases and Overdue PO lines (Spend summary), and Draft pipeline (Tax & team). The three sales KPIs (Confirmed sales, Overdue SO lines, Uncovered external SOs) are not shown on this page.
- **Cross-Order & Links page:** the shared strip is hidden. Only Uncovered external SOs is redistributed into the Cross-Order tabs it belongs to (see §5.3.2): Uncovered & partners (plus Uncovered lines from its table). The other five KPIs are not shown on this page.
- **Phase B additions (not yet implemented):** Open Sales Backlog Value (Pending Delivery), Open Purchase Receiving Value (Pending GRN), Supplier OTD % & Customer OTD %.

### 5.2 Standard Filter Controls — Advanced Filters Modal

All order reports share one consistent server-side (GET) filter set. **No filter input is shown directly on the report page.** All fields live inside an **Advanced filters** modal:

- **Trigger:** the soft-blue **Advanced filters** button (`.btn-soft-blue`) beside the grey circular help button (`.btn-round-icon`) in the page header. When any non-default filter is set, the button shows an `N active` badge. Defaults are not counted (`date_basis = order_date`, `so_status = confirmed`, `po_status = approved`).
- **Modal:** a native `<dialog id="advanced-filters-modal">` rendered **inside** the GET form, fixed-centered, `max-w-6xl`, scrollable (`max-h-[calc(100vh-2rem)] overflow-y-auto`), with a dimmed backdrop. Keeping the dialog inside the form means its inputs submit together with the form.
- **Field order inside the modal:** `date_from` and `date_to` first, followed by:
  - **Date Basis** (`order_date` vs. `delivery_date` / Promised-Expected Delivery)
  - **SO status:** quick groups (`confirmed` [all non-draft, non-cancelled; default], `open_confirmed`, `fulfilled`, `all`) plus individual statuses (`draft`, `approved`, `in_production`, `on_hold`, `production_completed`, `under_inspection`, `ready_for_dispatch`, `partially_dispatched`, `dispatched`, `delivered`, `cancelled`)
  - **PO status:** `approved` (default), `draft`, `all`
  - **Contact** (`customer_id`, customer/supplier selector)
  - **SO fulfilment type** (`manufacturing`, `trading`, `outsourcing`, `service`)
  - **PO supply type** (`purchase`, `outsourcing`, `job_work`, `service`)
  - **Valve model** (`valve_model_id`) / **Material** (`material_id`)
  - **Project reference** (text input with a `<datalist>` of existing references)
  - **Created by** (`created_by_user_id`)
- **Footer:** only **Apply filters** submits the form (a GET request to the current report page). **Close** dismisses the modal without applying. There is no Apply button on the report page itself.
- **Phase B (not yet implemented):** Fulfilment / Receiving Status filters (`pending`, `partially_*`, `completed`).

### 5.3 UI, Export & Performance Standards
Consistent with [`docs/plan/README.md`](plan/README.md) and [`docs/plan/08-trading-contacts-and-orders.md`](plan/08-trading-contacts-and-orders.md):

#### 5.3.1 Navigation — Reports Sidebar

The five report pages are reached from the collapsible **Reports** submenu item (`data-nav-sub-toggle="sub-reports"`) in the tenant sidebar (`resources/views/components/layouts/dashboard.blade.php`). Section title labels (`nav-section-title`) were removed from the sidebar, and submenu open/close state is not persisted in `localStorage` — only the menu matching the active route opens on page load/refresh. Each link uses `routeIs()` active styling with `aria-current="page"` on the current page. There is no in-page tab navigation between these pages (the former in-page tab bar was removed); `$activeTab`/`$tabAction` are still used internally to target the filter form and active report view.

| Page (sidebar label) | Route name | URL | Reports shown |
|---|---|---|---|
| Overview & schedule | `tenant.reports.orders.index` | `GET reports/orders` | A1, A2, A3, A3b (as Overview tabs, §5.3.2) |
| Sales analytics | `tenant.reports.orders.sales` | `GET reports/orders/sales` | A4–A10 (as Sales tabs, §5.3.2) |
| Purchase analytics | `tenant.reports.orders.procurement` | `GET reports/orders/procurement` | A11–A14 (as Procurement tabs, §5.3.2) |
| Linked orders | `tenant.reports.orders.cross-order` | `GET reports/orders/cross-order` | A15–A18 (as Cross-Order tabs, §5.3.2) |
| Delivery & receiving | `tenant.reports.orders.delivery-receiving` | `GET reports/orders/delivery-receiving` | Pending deliveries, pending receipts, OTD %, DC/GRN register |

#### 5.3.2 Overview Tabs

The Overview page (`tenant/reports/orders/overview.blade.php`) groups A1/A2/A3/A3b under four small (`text-sm`) tabs. There are no per-tab `<h2>` titles or description paragraphs; each tab's KPIs/stats sit directly above its table.

| Tab | Report | KPIs at top of tab |
|---|---|---|
| Execution pipeline (default) | A3b — Sales Order Execution Pipeline | Confirmed sales, Uncovered external SOs (+ dispatch queue, hold/cancel rates, stage cycle times) |
| Due sales | A1 — Due & Overdue Sales Delivery Schedule | Total, Overdue SO lines |
| Purchase receiving | A2 — Expected Purchase Receiving Schedule | Total, Approved purchases, Overdue PO lines |
| Draft aging | A3 — Draft Aging & Approval Bottleneck | Draft pipeline (+ aging buckets `0–2` / `3–7` / `8–14` / `15+` days, at-risk drafts, avg approval turnaround as a stats row) |

Accessibility and persistence: ARIA `tablist`/`tab`/`tabpanel` roles with `aria-selected`/`aria-controls`, keyboard navigation (ArrowLeft/ArrowRight/Home/End), URL-hash persistence (`#execution-pipeline`, `#due-sales`, `#due-purchases`, `#draft-aging`), and `sessionStorage` key `order-reports-overview-tab`. Resolution order is hash → session storage → default `execution-pipeline`.

The Sales Analytics page (`tenant/reports/orders/sales.blade.php`) uses the same pattern for Reports A4–A10, grouped under four small (`text-sm`) tabs. Each of the seven tables has a visible `<h2>` title above its own metrics grid (A4 “Sales order book & revenue summary”, A5 “Customer-wise sales & concentration”, A6 “Project & customer PO tracking”, A7 “Sales fulfilment mix”, A8 “Valve model, size & pressure class demand”, A9 “Sales discount & GST register”, A10 “Sales team order activity”); the former description paragraphs are not shown. Tabs carrying two tables get one title + metrics grid per table, with a dedicated Export CSV in each. Tab buttons also carry `title` attributes with the full report names.

| Tab | Report(s) | Metrics grid above each table |
|---|---|---|
| Order book (default) | A4 — Sales Order Book & Revenue Summary | Confirmed sales, Overdue SO lines (+ Export CSV `sales-summary`) |
| Customers & projects | A5 — Customer-Wise Sales & Concentration; A6 — Project & Customer PO Tracking | Top 5 concentration %, Repeat customers, Dormant customers (60d) (+ `customers`); Projects/POs, Total project value (+ `projects`) |
| Fulfilment & valve demand | A7 — Sales Fulfilment Mix; A8 — Valve Model, Size, Pressure Class & End Connection Demand | Uncovered external SOs, Total line value (+ `fulfilment-mix`); Catalog orders vs Custom/service orders (+ `valve-demand`) |
| Tax & team | A9 — Commercial Discount & GST Register; A10 — Team/User Order Activity | Draft pipeline, Taxable value, Total tax (+ `sales-tax-register`); Team members, Team confirmed value (+ `sales-team`) |

A5's concentration sentence and A9's high-discount order list are converted into the grids/notes above their tables. Accessibility and persistence mirror Overview: `data-sales-tab`/`data-sales-panel` attributes, ArrowLeft/ArrowRight/Home/End keyboard navigation, URL-hash persistence (`#order-book`, `#customers-projects`, `#fulfilment-demand`, `#tax-team`), and `sessionStorage` key `sales-reports-tab`. Resolution order is hash → session storage → default `order-book`.

The Procurement Analytics page (`tenant/reports/orders/procurement.blade.php`) uses the same pattern for Reports A11–A14 plus the purchase tax register and procurement team activity, grouped under four small (`text-sm`) tabs. Each of the six tables has a visible `<h2>` title above its own metrics grid (A11 “Procurement spend summary”, A12 “Supplier-wise spend & promised lead time”, A13 “Supply type & item category spend breakdown”, A14 “Material & valve demand + unit price variance”, “Purchase discount & GST register”, “Procurement team activity”); the former description paragraphs are not shown. Tab buttons also carry `title` attributes with the full report names.

| Tab | Report(s) | Metrics grid above each table |
|---|---|---|
| Spend summary (default) | A11 — Procurement Spend Summary | Approved purchases, Overdue PO lines (+ Export CSV `procurement-summary`) |
| Suppliers & supply | A12 — Supplier-Wise Spend & Lead-Time; A13 — Supply Type & Item Category Spend Breakdown | Top 3 concentration %, Suppliers (+ `suppliers`); Supply groups, Total line spend (+ `supply-mix`) |
| Material demand | A14 — Material & Valve Procurement Demand + Unit Price Variance | Items tracked, Total spend (+ `material-demand`) |
| Tax & team | Purchase Discount & GST Register; Procurement Team Activity | Draft pipeline, Taxable value, Total tax (+ `purchase-tax-register`); Team members, Team approved spend (+ `procurement-team`) |

A12's top-3 concentration sentence is converted into the Suppliers & supply metrics grid. Accessibility and persistence mirror Overview/Sales: `data-procurement-tab`/`data-procurement-panel` attributes, ArrowLeft/ArrowRight/Home/End keyboard navigation, URL-hash persistence (`#spend`, `#suppliers-supply`, `#material-demand`, `#tax-team`), and `sessionStorage` key `procurement-reports-tab`. Resolution order is hash → session storage → default `spend`.

The Cross-Order & Links page (`tenant/reports/orders/cross-order.blade.php`) uses the same pattern for Reports A15–A18, grouped under three small (`text-sm`) tabs. Each of the four tables has a visible `<h2>` title above its own metrics grid (A15 “Linked SO ↔ PO margin & schedule alignment”, A16 “Uncovered outsourcing / trading sales orders”, A17 “Dual-role business partner summary”, A18 “Datasheet-to-sales-order reference”); the former description paragraphs are not shown. Tab buttons also carry `title` attributes with the full report names.

| Tab | Report(s) | Metrics grid above each table |
|---|---|---|
| Margin & schedule (default) | A15 — Linked SO ↔ PO Margin & Schedule Alignment | Linked orders, Late risk (+ Export CSV `so-po-margin`) |
| Uncovered & partners | A16 — Uncovered Outsourcing / Trading Sales Orders; A17 — Dual-Role Business Partner Summary | Uncovered external SOs, Uncovered lines (+ `uncovered-so`); Partners, Dual-role partners (+ `partner-ledger`) |
| Datasheet reference | A18 — Datasheet-to-Sales-Order Reference Correlation | Datasheets, Matched SO value (+ `datasheet-conversion`) |

Accessibility and persistence mirror Overview/Sales/Procurement: `data-cross-order-tab`/`data-cross-order-panel` attributes, ArrowLeft/ArrowRight/Home/End keyboard navigation, URL-hash persistence (`#margin`, `#uncovered-partners`, `#datasheet`), and `sessionStorage` key `cross-order-reports-tab`. Resolution order is hash → session storage → default `margin`.

#### 5.3.3 Metric Help Tooltips

Overview, Sales, Procurement, and Cross-Order metric labels and table headers carry a help icon via the anonymous Blade component `<x-metric-help text="..." />` (`resources/views/components/metric-help.blade.php`); there are currently **135 usages: 20 on the Overview page, 49 on the Sales Analytics page, 45 on the Procurement Analytics page, and 21 on the Cross-Order & Links page**.

- **Icon:** Lucide `circle-help`, rendered as `<i data-lucide="circle-help">`. The canonical `CircleHelp` icon must stay in the `createIcons()` whitelist in `resources/js/app.js` (the app uses the npm `lucide` package, not a Blade icon package).
- **Tooltip:** a custom styled span with `role="tooltip"`, shown on hover and keyboard focus (`:hover`, `:focus`, and `:focus-within`) with `cursor: help`, a bottom pointer arrow (`::after`), `white-space: normal`, `z-index: 50`, and smooth fade + lift transition. It deliberately has **no native `title` attribute**, to avoid a duplicate browser tooltip. The wrapper is `tabindex="0"` with `aria-label` carrying the same text, so the explanation is reachable by keyboard and screen readers.
- **Wording:** short, simple easy-English explanations written from the metric definitions in `OrderReportService::kpis()` / `buildExecutionPipeline()` (e.g. what counts, what is excluded, what a dash means).
- **Simple labels rule:** every label, table header, filter name, button, PDF heading, and CSV column shown to users must use simple, familiar words for Indian users. Expand abbreviations (`Sales order no.` not `SO #`, `Quantity` not `Qty`, `Average per order` not `AOV`, `Change vs last month %` not `MoM %`, `Estimated profit` not `Est. margin`); avoid jargon (`Orders waiting for purchase` not `Uncovered external SOs`, `How item is made` not `Fulfilment type`, `Late sales items` not `Overdue SO lines`, `Before tax` not `Taxable`, `Final total` not `Grand total`, `Top 5 customers' share` not `Top 5 concentration`, `Average approval time` not `Avg approval turnaround`, `Average delivery time` not `Avg lead time`, `Draft orders waiting` not `Draft pipeline`, `Both customer and supplier` not `Dual-role partners`). Keep `GST`/`GSTIN` (every Indian business knows them). Order numbers themselves (e.g. `SO-2026-0001`) stay unchanged — they are data, not labels.
- **Cross-Order & Links** carries icons on every visible metrics-grid label and table header (Late delivery risk, Estimated profit, Dates match?, Both customer and supplier, Matching sales orders, etc., explained in simple language).

#### 5.3.4 Exports

- **Download PDF (removed / deprecated):** The **Download PDF** button has been removed from the reports header UI for now. The `tenant.reports.orders.export.pdf` route in `routes/web.php` is kept with a `// Deprecated: UI button removed for now` comment.
- **Export CSV:** Provided per report section across all 5 report pages (`overview`, `sales`, `procurement`, `cross-order`, and `delivery-receiving`), respecting the active filters.
  - Styled as a clean, background-free text link (`.report-export-link`, green text with hover underline).
  - Placed right-aligned in a `.report-head-row` directly above each section's KPI cards / table — KPI grids no longer reserve an empty trailing slot for Export CSV.
- **Card surfaces:** Report KPI cards (`.report-kpi-grid > div`), cycle strips (`.report-cycle-strip`), and table wrappers (`.report-table-wrap` / `.report-table-wrap--clip`) all render as crisp white bordered cards with `--radius-lg` and `--shadow-sm` over the `#f4f6f9` canvas.
- **Formats:** CSV is a streamed response (UTF-8, safe formula-injection escaping on text fields).
- **Listings:** Server-side **DataTables** (`serverSide: true`, `processing: true`) with allow-listed sort columns, pagination, and responsive horizontal scrolling.
- **Database Indexing Recommendations (Phase A/B):**
  - Add indexes as report usage grows on:
    - `sales_orders (status, requested_delivery_date)` and `sales_orders (project_reference)`
    - `sales_order_items (delivery_date, fulfilment_type)` and `sales_order_items (valve_model_id, valve_dimension_id)`
    - `purchase_orders (status, expected_delivery_date)` and `purchase_orders (supplier_id, order_date)`
    - `purchase_order_items (delivery_date, supply_type)` and `purchase_order_items (material_id)`

### 5.4 Security & Multi-Tenancy Constraints
- Every report page, DataTables AJAX endpoint, and CSV/PDF export route must run inside authenticated tenant initialization (`InitializeUserTenant`) and query exclusively on the `tenant` connection.
- Never accept `tenant_id` or `tenant_uid` from request parameters.
- Enforce strict Form Request validation and allow-listed sort/filter parameters to prevent SQL injection.
- Add feature tests covering tenant isolation, filter accuracy, server-side calculation parity, empty/edge states (orders with `null` delivery dates, custom items without catalog links), and export headers.

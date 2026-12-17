# Dynamic GST Tax Configuration & HSN/SAC Implementation Plan

> **Implementation status (2026-12-18):**
> - **Phase 1 (Tax Configuration Module):** **Implemented** — `tax_groups`, `tax_group_components`, `TaxComponentScope`, `TenantTaxGroupSeeder`, `tenants:seed-tax-defaults`, admin CRUD/DataTables (`/tax-groups`), dynamic component builder UI, and `TenantTaxGroupTest` (6 passed, 57 assertions).
> - **Phase 2 (Central States & Master HSN/Tax Group):** **Implemented** — central `states` migration/seeder/`State` model, `IndianGstHelper`, Company Settings & Contacts `state_code`/`state_name`, Valve Model & Material `hsn_code`/`default_tax_group_id`, and `TenantGstMasterFieldsTest` + `TenantTaxGroupTest` + `TenantContactTest` + `TenantCatalogTest` (38 passed, 281 assertions).
> - **Phase 3 (Sales Orders & Purchase Orders Nested Tax Tables, Calculator & PDFs):** **Implemented** — `sales_order_item_taxes` & `purchase_order_item_taxes` tables + legacy backfill, `GstTaxCalculator`, SO/PO auto-fill & live component breakdown, `OrderConversionService`, zero-recalculation Show/PDF views, and `GstTaxCalculatorTest` + `TenantOrderGstSnapshotTest` + SO/PO/Delivery/Report suites (21 passed, 236 assertions).
> - **Phase 4 (Order Reports GST Breakdown & HSN Summary):** **Implemented** — `OrderReportService` `CGST`/`SGST`/`IGST` registers & HSN/SAC summaries, Sales/Procurement/PDF report views, `sales-hsn-summary` / `purchase-hsn-summary` CSV exports, and `TenantOrderReportsTest` (3 passed, 62 assertions).

## 1. Overview & Objectives

`valve-tds` is primarily built for Indian industrial valve manufacturers, traders, and job-work/outsourcing businesses. While the application already stores GSTIN fields (`company_settings.tax_id_gst`, `customers.gstin`) and flat `tax_percentage` / `tax_amount` columns on orders, it lacks:

1. A **dynamic Tax Configuration module** where tenant admins can define tax slabs and their underlying tax components (for example, `GST 18%` with `CGST 9%`, `SGST 9%`, and `IGST 18%`, or custom components).
2. **HSN / SAC code** master support on Valve Models and Materials, and line-level HSN/SAC persistence on orders.
3. **Place of Supply / Supply Scope** (`Intra-State` vs `Inter-State`) handling based on company and contact states.
4. **Immutable item-level nested tax tables and order-level tax summaries** on **Sales Orders** and **Purchase Orders** so viewing an order, generating its PDF, or running GST SQL reports **never recalculates taxes or depends on live tax configuration**.

This document defines the architecture, nested-table schema, and a **4-phase implementation plan** across the tenant application.

---

## 2. Current Codebase Baseline & Gaps

Based on the existing tenant schema and implementation (`docs/plan/08-trading-contacts-and-orders.md`):

| Area | Current State | Gap to Address |
|---|---|---|
| **Company Settings** (`company_settings`) | Stores `company_name`, `address`, `tax_id_gst` (GSTIN). | No `state_code` or `state_name` to identify the tenant's home state for Intra/Inter-state GST detection. |
| **States Master** (`states` — central DB) | Does not exist. | Needs a central shared `states` master table (all Indian States & UTs with 2-digit GST codes) so tenants select states from a consistent dropdown. |
| **Contacts** (`customers`) | Stores `gstin`, `billing_address`, `shipping_address`. | No `state_code` or `state_name` on Contacts (nor in `customer_snapshot` / `supplier_snapshot`). |
| **Valve Models** (`valve_models`) | Stores technical specs, standards, schematic, `custom_attributes`. | No `hsn_code` or `default_tax_group_id`. |
| **Materials** (`materials`) | Stores `code`, `name`, `category`, `unit`, `is_active`. | No `hsn_code` or `default_tax_group_id`. |
| **Tax Configuration** | Does not exist. Forms hardcode `value="18"` in a numeric `tax_percentage` input. | Needs dynamic `tax_groups` and `tax_group_components` CRUD restricted to tenant admins. |
| **Sales Orders & Items** (`sales_orders`, `sales_order_items`) | `sales_orders` stores `subtotal`, `discount_total`, `tax_total`, `grand_total`. `sales_order_items` stores flat `tax_percentage`, `tax_amount`, `line_total`. | Missing `tax_supply_type`, `place_of_supply`, `taxable_total`, `tax_summary` on order; missing `hsn_code`, `tax_group_id`, `tax_group_name`, `taxable_amount` on items; missing nested `sales_order_item_taxes` table. |
| **Purchase Orders & Items** (`purchase_orders`, `purchase_order_items`) | Same flat `tax_percentage` and `tax_amount` structure as Sales Orders. | Same missing fields; missing nested `purchase_order_item_taxes` table. |
| **Order Conversion** (`OrderConversionService`) | Copies `tax_percentage` during SO ↔ PO conversion. | Must preserve `hsn_code`, `tax_group_id`, and generate fresh nested component tax rows for the target party/order. |
| **Order Reports** (`OrderReportService`) | Groups `salesTaxRegister` & `purchaseTaxRegister` by `tax_percentage` and derives taxable value via `line_total - tax_amount`. | Can use persisted `taxable_amount` and portable SQL `SUM()`/`GROUP BY` over `sales_order_item_taxes` / `purchase_order_item_taxes` for `CGST`, `SGST`, `IGST`, and HSN summaries. |

---

## 3. Core Architecture Decisions

### 3.1 Dynamic Tax Group + Scoped Component Model

To support Indian GST dynamically (while also allowing custom or non-GST tax structures), a tax slab is modeled as a **Tax Group** containing N **Tax Components**, where each component specifies a **Supply Scope**:

- **`intra_state`** — Applies when supplier and customer/place of supply are in the **same state** (e.g., `CGST 9%`, `SGST 9%`).
- **`inter_state`** — Applies when supplier and customer/place of supply are in **different states** (e.g., `IGST 18%`).
- **`all`** — Applies regardless of intra-state or inter-state supply (e.g., an additional `Cess`, surcharge, or flat non-GST tax component).

**Example: `GST 18%` Tax Group**

| Component Name | Code | Rate (%) | Scope | Sort Order |
|---|---|---:|---|---|
| CGST | `CGST` | `9.00` | `intra_state` | 1 |
| SGST | `SGST` | `9.00` | `intra_state` | 2 |
| IGST | `IGST` | `18.00` | `inter_state` | 3 |

When used on an order:
- If the order is **Intra-State**, only `intra_state` + `all` components apply → `CGST 9%` + `SGST 9%` (`18%` total).
- If the order is **Inter-State**, only `inter_state` + `all` components apply → `IGST 18%` (`18%` total).
- If the order is **Export / Zero-Rated / Tax Exempt**, `0%` tax applies (zero nested tax rows saved for that item).

This directly satisfies the requirement that users can manually create any tax group (e.g., `GST 18%`) and define its `SGST 9%`, `CGST 9%`, and `IGST 18%` components without double-charging `9 + 9 + 18 = 36%`.

### 3.2 Nested Item-Tax Tables + Order Header Summary (Zero Recalculation)

To guarantee historical accuracy, **avoid any recalculation or live `tax_groups` lookup** when viewing an order or generating its PDF, **and** keep GST reporting fast and SQL-portable across MySQL (production) and SQLite (tests):

1. **Item-level columns** (`sales_order_items` and `purchase_order_items`):
   - `hsn_code` (snapshotted string, editable per line)
   - `tax_group_id` (nullable FK with `nullOnDelete` for traceability)
   - `tax_group_name` (snapshotted label, e.g., `"GST 18%"`)
   - `taxable_amount` (`decimal(14, 2)` — persisted `(quantity * unit_price) - discount_amount`)
   - `tax_percentage` (`decimal(5, 2)` — effective sum of applied component rates, e.g., `18.00`)
   - `tax_amount` (`decimal(14, 2)` — exact sum of the item's nested tax component rows)

2. **Nested item-tax child tables** (`sales_order_item_taxes` and `purchase_order_item_taxes`):
   Each applied tax component for a line item is stored as an immutable row linked to the order item (`cascadeOnDelete()`):
   - `tax_group_component_id` (nullable FK with `nullOnDelete` — for reference only)
   - `component_name` (snapshotted, e.g., `"CGST"`, `"SGST"`, `"IGST"`)
   - `component_code` (snapshotted, e.g., `"CGST"`, `"SGST"`, `"IGST"`)
   - `scope` (`"intra_state"`, `"inter_state"`, `"all"`)
   - `rate` (`decimal(6, 2)`, e.g., `9.00`)
   - `taxable_amount` (`decimal(14, 2)`, e.g., `10000.00`)
   - `tax_amount` (`decimal(14, 2)`, e.g., `900.00`)
   - `sort_order` (`unsignedSmallInteger`)

3. **Order-level header fields & summary** (`sales_orders` and `purchase_orders`):
   - `tax_supply_type` (`intra_state`, `inter_state`, `export`)
   - `place_of_supply` (e.g., `"24 - Gujarat"`)
   - `taxable_total` (`decimal(14, 2)` — `sum(items.taxable_amount)`)
   - `tax_summary` (JSON array pre-aggregated on save from the nested item-tax rows, grouped by `component_name` / `component_code` + `rate`, so order headers and PDF summary boxes require zero aggregation on read):

```json
[
  {
    "name": "CGST",
    "code": "CGST",
    "rate": 9.00,
    "taxable_amount": 25000.00,
    "tax_amount": 2250.00
  },
  {
    "name": "SGST",
    "code": "SGST",
    "rate": 9.00,
    "taxable_amount": 25000.00,
    "tax_amount": 2250.00
  }
]
```

**Why Nested Tables (`*_item_taxes`) + Header `tax_summary` JSON?**
- **Zero recalculation on View & PDF:** Controllers eager-load `SalesOrder::with('items.taxes')` / `PurchaseOrder::with('items.taxes')` (one extra `WHERE IN` query) and read snapshotted columns directly—never touching `tax_groups` or `tax_group_components`.
- **Portable SQL GST Reporting:** Unlike `JSON_TABLE` (MySQL 8+) vs `json_each` (SQLite), nested tables allow standard Laravel `SUM(tax_amount)` and `GROUP BY component_code, rate` queries that run identically in MySQL (production) and SQLite (`phpunit.xml`).
- **Exact `DECIMAL(14, 2)` precision** on every component amount.
- **Clean lifecycle:** Draft updates already run inside a tenant DB transaction and delete/recreate items; `cascadeOnDelete()` on `sales_order_item_taxes` / `purchase_order_item_taxes` removes old component rows automatically when replacing draft items.

### 3.3 Exact Per-Component Rounding Rule

In Indian GST, `round(taxable * 0.09, 2) + round(taxable * 0.09, 2)` can differ by `₹0.01` from `round(taxable * 0.18, 2)` (e.g., on `₹100.05`, `9%` is `9.00 + 9.00 = 18.00`, while `18%` is `18.01`).

Therefore, **component amounts are authoritative**:
1. Compute `gross = round(quantity * unit_price, 2)`.
2. Compute `discount_amount = round(gross * discount_percentage / 100, 2)`.
3. Compute `taxable_amount = round(gross - discount_amount, 2)`.
4. For each applicable component: `component.tax_amount = round(taxable_amount * component.rate / 100, 2)`.
5. Set `item.tax_amount = round(sum(component.tax_amount), 2)`.
6. Set `item.line_total = round(taxable_amount + item.tax_amount, 2)`.
7. Set `order.tax_total = round(sum(items.tax_amount), 2)` and `order.tax_summary` by summing the saved component rows.

This guarantees `sum(item.taxes) === item.tax_amount === sum(order.tax_summary) === order.tax_total` with zero 1-paisa discrepancies on view screens, PDFs, or GST reports.

---

## 4. Database Schema (Central & Tenant)

### 4.0 Central Database: `states` Master Table (Phase 2)

Because Indian GST State/UT codes are universal across all tenants, `states` lives in the **central database** (`database/migrations/..._create_states_table.php` + `App\Models\State` with `$connection = 'central'`).

#### `states` (Central DB)
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigIncrements` | Primary key |
| `code` | `string(10)` | Unique 2-digit GST state code (`01`–`38`, `97` Other Territory, `96` Foreign / Outside India) |
| `name` | `string(100)` | Required (e.g., `Gujarat`, `Maharashtra`, `Tamil Nadu`) |
| `type` | `string(20)` | `state`, `ut`, `other` |
| `is_active` | `boolean` | Default `true` |
| `sort_order` | `unsignedSmallInteger` | Default `0` |
| `created_at` / `updated_at` | `timestamps` | |

**Cross-Database Tenancy Rules:**
- **No cross-DB SQL foreign keys:** Tenant tables (`company_settings`, `customers`) live in isolated `valvedesk_tenant_*` databases, so they store `state_code` (`string(10)`) and `state_name` (`string(100)`) directly rather than a SQL foreign key to `central.states`.
- **Server-side validation:** Form Requests validate `state_code` with `Rule::exists('central.states', 'code')->where('is_active', true)` and copy the authoritative `name` from `State` on save—meaning tenant queries, snapshots, and PDFs never need cross-DB joins.
- **Migration-backed seeding:** Populate the canonical Indian States & UTs inside the migration (or an idempotent `StateSeeder` invoked from both the migration and `DatabaseSeeder`) so both production and Pest `RefreshDatabase` tests always have `states` available automatically.

---

### 4.1 Tenant Tax Configuration Tables (Phase 1)

All tenant migrations live under `database/migrations/tenant/` and execute on the `tenant` database connection via `tenants:migrate` and `ProvisionTenantDatabase`.

#### `tax_groups`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigIncrements` | Primary key |
| `name` | `string(100)` | Required (e.g., `GST 18%`, `GST 5%`, `Exempt 0%`) |
| `code` | `string(50)` | Nullable, unique among active records (validated via Form Request) |
| `description` | `string(255)` | Nullable |
| `total_rate` | `decimal(6, 2)` | Default `0.00` (reference headline rate) |
| `is_default` | `boolean` | Default `false` |
| `is_active` | `boolean` | Default `true` |
| `sort_order` | `unsignedSmallInteger` | Default `0` |
| `created_at` / `updated_at` | `timestamps` | |
| `deleted_at` | `softDeletes` | Allows archiving without breaking historical `tax_group_id` references |

Indexes: `index(['is_active', 'sort_order'])`, `index('is_default')`.

#### `tax_group_components`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigIncrements` | Primary key |
| `tax_group_id` | `foreignId` | Constrained to `tax_groups.id`, `cascadeOnDelete()` |
| `name` | `string(50)` | Required (e.g., `CGST`, `SGST`, `IGST`, `UTGST`, `Cess`) |
| `code` | `string(30)` | Nullable (e.g., `CGST`, `SGST`, `IGST`) |
| `rate` | `decimal(6, 2)` | Required (`>= 0`, `<= 100`) |
| `scope` | `string(20)` | Required: `intra_state`, `inter_state`, `all` |
| `sort_order` | `unsignedSmallInteger` | Default `0` |
| `created_at` / `updated_at` | `timestamps` | |

Indexes: `index(['tax_group_id', 'scope', 'sort_order'])`.

### 4.2 State & Catalog Master Columns (Phase 2)

| Table | New Columns | Notes |
|---|---|---|
| `company_settings` | `state_code` (`string(10)`, nullable)<br>`state_name` (`string(100)`, nullable) | Identifies tenant's home GST state. |
| `customers` | `state_code` (`string(10)`, nullable)<br>`state_name` (`string(100)`, nullable) | Identifies contact's GST state (used for both customers & suppliers). |
| `valve_models` | `hsn_code` (`string(20)`, nullable)<br>`default_tax_group_id` (`foreignId`, nullable, `nullOnDelete()`) | Default HSN (e.g., `8481`) & default GST slab for valves. |
| `materials` | `hsn_code` (`string(20)`, nullable)<br>`default_tax_group_id` (`foreignId`, nullable, `nullOnDelete()`) | Default HSN & GST slab for raw materials / components. |

### 4.3 Order & Nested Item-Tax Tables (Phase 3)

| Table | New Columns | Notes |
|---|---|---|
| `sales_orders` | `tax_supply_type` (`string(20)`, default `'intra_state'`)<br>`place_of_supply` (`string(100)`, nullable)<br>`taxable_total` (`decimal(14, 2)`, default `0`)<br>`tax_summary` (`json`, nullable) | Order-level GST context & pre-aggregated component totals. |
| `sales_order_items` | `hsn_code` (`string(20)`, nullable)<br>`tax_group_id` (`foreignId`, nullable, `nullOnDelete()`)<br>`tax_group_name` (`string(100)`, nullable)<br>`taxable_amount` (`decimal(14, 2)`, default `0`) | Line-level HSN, tax slab snapshot, and persisted taxable base. |
| `purchase_orders` | `tax_supply_type` (`string(20)`, default `'intra_state'`)<br>`place_of_supply` (`string(100)`, nullable)<br>`taxable_total` (`decimal(14, 2)`, default `0`)<br>`tax_summary` (`json`, nullable) | Mirrors Sales Orders symmetrically. |
| `purchase_order_items` | `hsn_code` (`string(20)`, nullable)<br>`tax_group_id` (`foreignId`, nullable, `nullOnDelete()`)<br>`tax_group_name` (`string(100)`, nullable)<br>`taxable_amount` (`decimal(14, 2)`, default `0`) | Mirrors Sales Order Items symmetrically. |

#### `sales_order_item_taxes`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigIncrements` | Primary key |
| `sales_order_item_id` | `foreignId` | Constrained to `sales_order_items.id`, `cascadeOnDelete()` |
| `tax_group_component_id` | `foreignId` | Nullable, constrained to `tax_group_components.id`, `nullOnDelete()` |
| `component_name` | `string(50)` | Snapshotted component name (e.g., `CGST`, `SGST`, `IGST`) |
| `component_code` | `string(30)` | Nullable snapshotted code (e.g., `CGST`, `SGST`, `IGST`) |
| `scope` | `string(20)` | `intra_state`, `inter_state`, `all` |
| `rate` | `decimal(6, 2)` | Component percentage applied |
| `taxable_amount` | `decimal(14, 2)` | Line taxable base at time of save |
| `tax_amount` | `decimal(14, 2)` | Rounded component tax amount |
| `sort_order` | `unsignedSmallInteger` | Default `0` |
| `created_at` / `updated_at` | `timestamps` | |

Indexes: `index(['sales_order_item_id', 'sort_order'])`, `index(['component_code', 'rate'])`.

#### `purchase_order_item_taxes`
Identical structure to `sales_order_item_taxes`, with `purchase_order_item_id` constrained to `purchase_order_items.id` (`cascadeOnDelete()`), plus `index(['purchase_order_item_id', 'sort_order'])` and `index(['component_code', 'rate'])`.

### 4.4 Migration Backfill for Existing Tenant Records

During the Phase 3 migration:
- Backfill `taxable_amount = ROUND((quantity * unit_price) - discount_amount, 2)` on existing `sales_order_items` and `purchase_order_items`.
- Backfill `taxable_total = ROUND(subtotal - discount_total, 2)` on existing `sales_orders` and `purchase_orders`.
- Pre-existing orders will have `0` rows in `*_item_taxes` and `tax_summary = NULL`; `show.blade.php` and `pdf.blade.php` automatically render the legacy fallback (`Tax (XX.XX%)` / `tax_amount` / `tax_total`).

---

## 5. Phased Implementation Plan

Work is split into **4 independently deployable and testable phases**.

---

### Phase 1 — Tax Configuration Module (Backend, CRUD UI & Seeding)

**Goal:** Allow tenant admins to create, edit, deactivate, and manage dynamic Tax Groups and their scoped Components (`CGST`, `SGST`, `IGST`, etc.) without affecting existing orders yet.

#### Changes
1. **Migrations & Models**
   - `database/migrations/tenant/..._create_tax_groups_tables.php` (`tax_groups`, `tax_group_components`).
   - `app/Enums/TaxComponentScope.php` (`IntraState = 'intra_state'`, `InterState = 'inter_state'`, `All = 'all'`).
   - `app/Models/TaxGroup.php` (`$connection = 'tenant'`, `SoftDeletes`, `hasMany(TaxGroupComponent::class)->orderBy('sort_order')`).
   - `app/Models/TaxGroupComponent.php` (`$connection = 'tenant'`, `belongsTo(TaxGroup::class)`).
2. **Default Seeding**
   - Update `database/seeders/TenantDatabaseSeeder.php` to seed standard Indian GST slabs idempotently (`GST 0%`, `GST 5%`, `GST 12%`, `GST 18%` as default, `GST 28%`, each with `CGST`, `SGST`, `IGST` components) if `tax_groups` is empty.
   - Add an idempotent Artisan command `tenants:seed-tax-defaults` (or admin button on empty index) for already-provisioned tenants.
3. **Routes, Controllers & Form Requests**
   - Under `tenant.admin` middleware in `routes/web.php`:
     - `GET /tax-groups/data` → `TaxGroupDataTableController` (`tenant.tax-groups.data`)
     - `Route::resource('tax-groups', TaxGroupController::class)->except(['show'])` (`tenant.tax-groups.*`)
   - `app/Http/Requests/Tenant/StoreTaxGroupRequest.php` & `UpdateTaxGroupRequest.php`:
     - Validate `name` (unique ignoring soft-deleted), `code` (nullable, unique ignoring soft-deleted), `description`, `is_default`, `is_active`, `sort_order`.
     - Validate `components` array (`min:1`): `name`, `code`, `rate` (`0..100`), `scope` (`intra_state|inter_state|all`).
     - `after()` validation: compute `intraRate = sum(intra_state) + sum(all)` and `interRate = sum(inter_state) + sum(all)`. If both `intra_state` and `inter_state` components exist, enforce `round($intraRate, 2) === round($interRate, 2)` so slabs like `CGST 9% + SGST 9%` always match `IGST 18%`.
   - `TaxGroupController` saves `tax_group` + replaces `components` inside `DB::connection('tenant')->transaction(...)`, clears `is_default` on other groups when `is_default = true`, and logs activity via `UserActivityService`.
4. **UI & Navigation**
   - Sidebar link **Tax configuration** under **Settings** in `resources/views/components/layouts/dashboard.blade.php` (visible when `$user->role === 'admin'`).
   - Views: `resources/views/tenant/tax-groups/{index,create,edit,form}.blade.php` with DataTables listing and a dynamic JS component repeater (with `<datalist>` suggestions: `CGST`, `SGST`, `IGST`, `UTGST`, `Cess`) showing live Intra-State % and Inter-State % totals.

#### Phase 1 Exit Criteria & Tests
- `tests/Feature/TenantTaxGroupTest.php`:
  - Admin CRUD, DataTable search/sort/pagination, `is_default` exclusivity, component sum validation, `403` for non-admin tenant users, and cross-tenant isolation.

---

### Phase 2 — Central States Master, Contact/Company State & Catalog HSN/SAC Masters

**Goal:** Store Indian GST States/UTs in a central `states` master table, capture GST state codes on Company Settings and Contacts, and manage default `hsn_code` and `default_tax_group_id` on Valve Models and Materials so Sales/Purchase Orders auto-fill them.

#### Changes
1. **Central `states` Table, Model & Helper**
   - `database/migrations/..._create_states_table.php` (central connection): creates `states` and seeds all Indian States & UTs (`01`–`38`, `97` Other Territory, `96` Foreign / Outside India) idempotently.
   - `app/Models/State.php` (`$connection = 'central'`, read-only scope `activeOrdered()`).
   - `app/Support/IndianGstHelper.php`:
     - `inferStateCodeFromGstin(?string $gstin): ?string` (reads first 2 digits of a valid 15-char GSTIN and checks against active `State` codes).
     - `resolveSupplyType(?string $companyStateCode, ?string $partyStateCode): string` (`intra_state` | `inter_state` | `export`).
2. **Tenant Migration**
   - `database/migrations/tenant/..._add_state_and_hsn_fields.php`:
     - `company_settings`: `state_code` (`string(10)`, nullable), `state_name` (`string(100)`, nullable)
     - `customers`: `state_code` (`string(10)`, nullable), `state_name` (`string(100)`, nullable)
     - `valve_models`: `hsn_code` (`string(20)`, nullable), `default_tax_group_id` (`nullOnDelete()`)
     - `materials`: `hsn_code` (`string(20)`, nullable), `default_tax_group_id` (`nullOnDelete()`)
3. **Company Settings & Contacts**
   - Update `CompanySettingsController`, `UpdateCompanySettingsRequest` (validate `state_code` against `central.states`), and `resources/views/tenant/settings/edit.blade.php` with `State` dropdown populated from `State::activeOrdered()` and JS auto-select from `tax_id_gst` prefix when blank.
   - Update `Customer` model, `CustomerController`, `StoreCustomerRequest`, `UpdateCustomerRequest` (validate `state_code` against `central.states`, copy `state_name` from `State`), `resources/views/tenant/contacts/form.blade.php`, and `show.blade.php` with `State` dropdown and JS auto-select from `gstin` prefix when blank.
4. **Valve Models & Materials (Master HSN + Default Tax Group)**
   - Update `ValveModel`, `ValveModelController`, `StoreValveModelRequest`, `UpdateValveModelRequest`, `resources/views/tenant/valve-models/{form,show}.blade.php` with `hsn_code` (e.g., `8481` / `84818030`) and `default_tax_group_id`.
   - Update `Material`, `MaterialController`, `StoreMaterialRequest`, `UpdateMaterialRequest`, `resources/views/tenant/materials/form.blade.php` (and optionally DataTable column) with `hsn_code` and `default_tax_group_id`.

#### Phase 2 Exit Criteria & Tests
- Feature test updates in `TenantCompanySettingsTest`, `TenantContactTest`, `TenantValveModelTest`, `TenantMaterialTest` verifying central `states` dropdown rendering, validation against `central.states`, `state_code`/`state_name` persistence, GSTIN-to-state inference helper, and HSN / default tax group saving & validation.

---

### Phase 3 — Sales Orders & Purchase Orders: Nested Tax Tables, Calculator, UI & PDFs

**Goal:** Switch Sales Orders and Purchase Orders from flat `tax_percentage` to dynamic Tax Groups + HSN/SAC, save nested item-tax snapshots, and render View & PDF pages with zero recalculation.

#### Changes
1. **Migration & Models**
   - `database/migrations/tenant/..._add_gst_and_nested_item_taxes_to_orders.php`:
     - Add `tax_supply_type`, `place_of_supply`, `taxable_total`, `tax_summary` to `sales_orders` and `purchase_orders`.
     - Add `hsn_code`, `tax_group_id`, `tax_group_name`, `taxable_amount` to `sales_order_items` and `purchase_order_items`.
     - Create `sales_order_item_taxes` and `purchase_order_item_taxes`.
     - Run backfill for existing items' `taxable_amount` and orders' `taxable_total`.
   - Create `app/Models/SalesOrderItemTax.php` and `app/Models/PurchaseOrderItemTax.php`.
   - Update `SalesOrder`, `SalesOrderItem` (`taxes(): HasMany`), `PurchaseOrder`, `PurchaseOrderItem` (`taxes(): HasMany`) fillable & casts.
2. **Calculation Service (`app/Support/GstTaxCalculator.php`)**
   - `calculateLine(array $input, ?TaxGroup $taxGroup, string $supplyType): array` returning:
     - `taxable_amount`, `tax_percentage`, `tax_amount`, `line_total`, and `tax_rows` (array ready for `createMany()` on `*_item_taxes`).
   - `summarizeOrder(Collection $items): array` returning `subtotal`, `discount_total`, `taxable_total`, `tax_total`, `grand_total`, `tax_summary`.
   - `buildHsnSummary(iterable $items): array` grouping already-saved items & their loaded `taxes` relation by `hsn_code` (zero recalculation).
3. **Order Managers & Conversion**
   - Update `SalesOrderManager` & `PurchaseOrderManager`:
     - Snapshot `state_code` and `state_name` inside `customer_snapshot` / `supplier_snapshot`.
     - Persist `tax_supply_type` and `place_of_supply`.
     - Eager-load `TaxGroup::with('components')` once per `create()` / `update()`.
     - Create `sales_order_items` / `purchase_order_items` and insert nested rows via `$orderItem->taxes()->createMany($calc['tax_rows'])`.
     - Persist `taxable_total` and `tax_summary` on the order header.
   - Update `OrderConversionService`:
     - Resolve target order `tax_supply_type` & `place_of_supply` from target party state vs company state.
     - Carry `hsn_code` and `tax_group_id` across items so converted drafts generate fresh nested `*_item_taxes` rows.
4. **Form Requests & Create/Edit Forms**
   - Update `StoreSalesOrderRequest`, `UpdateSalesOrderRequest`, `StorePurchaseOrderRequest`, `UpdatePurchaseOrderRequest`:
     - Validate `tax_supply_type` (`intra_state|inter_state|export`), `place_of_supply`, `items.*.hsn_code`, `items.*.tax_group_id` (active groups, or existing group on the draft being edited).
   - Update `SalesOrderController::formData()` & `PurchaseOrderController::formData()` to pass `companyStateCode`, party `state_code`/`state_name`/`gstin`, catalog `hsn_code`/`default_tax_group_id`, `taxGroups` (with components), `defaultTaxGroupId`, and `states` (`State::activeOrdered()`).
   - Update `resources/views/tenant/sales-orders/create.blade.php` and `purchase-orders/create.blade.php` (used by both create & edit):
     - Header: `GST supply type` select + `Place of supply` field (auto-updated on Contact change unless manually overridden).
     - Line item **auto-fill + manual override**:
       - Selecting a Valve Model (SO/PO) or Material (PO) **auto-fills** `hsn_code` (from `valve_models.hsn_code` / `materials.hsn_code`) and `tax_group_id` (from `default_tax_group_id`, falling back to the tenant's default `TaxGroup`), matching the existing `description` auto-fill pattern (`dataset.autoFilled`) so manual edits by the user are not overwritten.
       - Both `hsn_code` and `tax_group_id` remain **editable per line** (for custom trading items, services/SAC codes, or overrides) and display live component breakdown tags (e.g., `CGST 9%: 900.00 + SGST 9%: 900.00`).
     - Summary panel: `Subtotal`, `Discount`, `Taxable value`, live per-component rows (`CGST`, `SGST`, `IGST`, etc.), `Total tax`, `Order total`.
5. **Show Views & PDF Templates (Zero Recalculation)**
   - Controllers (`show()` and `pdf()`) eager-load `with(['items.taxes'])`.
   - `sales-orders/show.blade.php` & `purchase-orders/show.blade.php`:
     - Display `Place of supply`, `GST supply type`, per-line `HSN/SAC`, `Taxable`, and component tags from `$item->taxes` (falling back to `$item->tax_percentage%` if `$item->taxes->isEmpty()`).
     - Summary box renders `$order->taxable_total` and `$order->tax_summary` rows directly.
   - `sales-orders/pdf.blade.php` & `purchase-orders/pdf.blade.php`:
     - Show Company `GSTIN` + `State`, Party `GSTIN` + `State`, `Place of supply`.
     - Add `HSN/SAC` column and component-wise tax details from `$item->taxes` (with legacy fallback).
     - Render component rows from `$order->tax_summary` in the totals table and an optional compact **HSN / SAC Summary** block using `GstTaxCalculator::buildHsnSummary($order->items)`.

#### Phase 3 Exit Criteria & Tests
- `tests/Unit/GstTaxCalculatorTest.php`: intra-state vs inter-state vs export, `all`-scope components, and odd-paise component rounding parity (`100.05` at `9% + 9%`).
- `tests/Feature/TenantSalesOrderCrudTest.php`, `TenantSalesOrderFormTest.php`, `TenantPurchaseOrderCrudTest.php`, `TenantPurchaseOrderFormTest.php`, `TenantOrderConversionTest.php`:
  - Nested rows written in `sales_order_item_taxes` / `purchase_order_item_taxes` and `tax_summary` written on orders.
  - **Immutability check:** Modifying or deleting a `TaxGroup` / `TaxGroupComponent` after order creation does **not** change `show` or `pdf` output.
  - **Legacy check:** Pre-existing orders with empty `*_item_taxes` and `tax_summary = null` render `show` and `pdf` without errors.

---

### Phase 4 — Order Reports GST Breakdown & HSN Summary (`OrderReportService`)

**Goal:** Leverage the nested `sales_order_item_taxes` and `purchase_order_item_taxes` tables for accurate, SQL-portable GST and HSN reporting.

#### Changes
1. **Service (`app/Support/OrderReportService.php`)**
   - Update `salesTaxRegister` (A9) and `purchaseTaxRegister`:
     - Use persisted `taxable_amount` (with legacy fallback `line_total - tax_amount` when `0`).
     - Query/aggregate `sales_order_item_taxes` and `purchase_order_item_taxes` grouped by slab/rate and component (`CGST`, `SGST`, `IGST`, `Other`) using portable Laravel Query Builder / Eloquent sums (`SUM(tax_amount)`).
   - Add an **HSN / SAC Summary** dataset for Sales and Procurement (`hsn_code`, `line_count`, `total_quantity`, `taxable_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `other_tax_amount`, `tax_amount`, `line_total`) for GST return preparation.
2. **Report Views & Exports**
   - Update `resources/views/tenant/reports/orders/sales.blade.php`, `procurement.blade.php`, and `pdf.blade.php` to display `CGST`, `SGST`, `IGST` columns on the GST Tax Registers and the HSN Summary table (with `<x-metric-help>` tooltips following existing simple-English guidelines).
   - Update CSV exports (`sales-gst-register.csv`, `purchase-gst-register.csv`, and new HSN summary CSVs) with formula-injection escaping intact.

#### Phase 4 Exit Criteria & Tests
- `tests/Feature/TenantOrderReportsTest.php`:
  - Verifies `CGST`, `SGST`, `IGST`, and HSN summary totals match persisted `sales_order_item_taxes` / `purchase_order_item_taxes` across intra-state and inter-state orders, CSV downloads, PDF exports, and tenant isolation.

---

## 6. Summary of Key Files to Create / Modify

| Phase | New Files | Modified Files |
|---|---|---|
| **Phase 1** | `create_tax_groups_tables` migration, `TaxComponentScope` enum, `TaxGroup`, `TaxGroupComponent`, `TaxGroupController`, `TaxGroupDataTableController`, `Store/UpdateTaxGroupRequest`, `tenant/tax-groups/*` views, `TenantTaxGroupTest` | `routes/web.php`, `resources/views/components/layouts/dashboard.blade.php`, `database/seeders/TenantDatabaseSeeder.php` |
| **Phase 2** | Central `states` migration, `State` model, `IndianGstHelper`, `add_state_and_hsn_fields` migration | `CompanySettingsController`, `UpdateCompanySettingsRequest`, `Customer`, `CustomerController`, `Store/UpdateCustomerRequest`, `ValveModel`, `ValveModelController`, `Material`, `MaterialController`, Settings/Contacts/ValveModel/Material Blade forms |
| **Phase 3** | `add_gst_and_nested_item_taxes_to_orders` migration, `SalesOrderItemTax`, `PurchaseOrderItemTax`, `GstTaxCalculator`, `GstTaxCalculatorTest` | `SalesOrder`, `SalesOrderItem`, `PurchaseOrder`, `PurchaseOrderItem`, `SalesOrderManager`, `PurchaseOrderManager`, `OrderConversionService`, Order Controllers & Form Requests, `sales-orders/{create,show,pdf}.blade.php`, `purchase-orders/{create,show,pdf}.blade.php`, Order Feature Tests |
| **Phase 4** | — | `OrderReportService`, `OrderReportController`, `tenant/reports/orders/{sales,procurement,pdf}.blade.php`, `TenantOrderReportsTest` |

# Feature Review and Test Status

Baseline audit date: 2026-12-01

Trading workflow documentation updated: 2026-12-08

Order reports UI documentation updated: 2026-12-11 (sidebar pages, Advanced
filters modal, Overview and Sales tabs with per-tab KPIs, `<x-metric-help>`
tooltips, per-tab Export CSV; `TenantOrderReportsTest` PASS)

GST Tax Configuration & HSN/State Master documentation updated: 2026-12-17
(Phases 1–2 implemented: `tax_groups`, `tax_group_components`, central `states`
master, Company/Contact state fields, Valve Model/Material `hsn_code` and
`default_tax_group_id`; `TenantTaxGroupTest` and `TenantGstMasterFieldsTest` PASS)

## Summary

| Area | Status | Evidence |
|---|---|---|
| Authentication and inactive accounts | PASS | Login, inactive-account, and guard tests |
| Admin and tenant authorization | PASS | Policy, role, route-middleware, and billing tests |
| Tenant isolation | PASS | Tenant-database, datasheet, media, and cross-tenant tests |
| Tenant administration | PASS | Tenant, billing, plan, metrics, and provisioning tests |
| Catalog and configuration | PASS | Material, valve model, dimension, BOM, limit, HSN, and default tax group tests |
| Tax configuration | PASS | Dynamic `TaxGroup` & `TaxGroupComponent` CRUD, seeding, parity validation, admin-only access, and isolation (`TenantTaxGroupTest`: 6 passed, 57 assertions) |
| GST master fields & central states | PASS | Central `states` seeding, `IndianGstHelper`, Company/Contact state selection, Valve/Material HSN & tax group (`TenantGstMasterFieldsTest` + `TenantTaxGroupTest` + `TenantContactTest` + `TenantCatalogTest`: 38 passed, 281 assertions) |
| Datasheet flow | PASS | Setup, preview, editor, snapshot, revision, PDF, and quota tests |
| Trading workflow | PASS | Contact, Sales Order, and Purchase Order CRUD, calculations, lifecycle, and PDF tests |
| Order reports UI | PASS | `TenantOrderReportsTest` passes (2 tests, 37 assertions) covering Overview + Sales tabs, exports, filters, and tenant isolation. Blade views compile (`view:cache`); `npm run build` passes |
| Media and file handling | PASS | Private tenant storage, MIME, cache, traversal, and cross-tenant tests |
| Flow gaps | PASS WITH NOTES | One stale dashboard assertion was corrected; no application-flow defect was reproduced |
| Dependency security | OPEN | Composer audit reports five advisories affecting three Symfony packages |

## Test Execution

- Full-suite baseline before the trading modules: `php artisan test --compact`
- Baseline result: 92 tests passed, 876 assertions
- Existing suite status: PASS
- Targeted setup and tenant-management run: 33 tests passed, 219 assertions
- Targeted trading workflow run: 18 tests passed, 101 assertions
- PHPUnit reported one risky marker, but there were no failures or errors
- Formatting: `vendor/bin/pint --dirty --format agent`

## Security and Authorization

| Check | Status | Result |
|---|---|---|
| SQL and query input safety | PASS | Existing requests and tests use validation, bindings, Eloquent, and allow-listed sort fields |
| Mass assignment | PASS | Tenant and tenant-database models use fillable or guarded-safe patterns |
| Password and secret exposure | PASS | Password fields are hashed and hidden where applicable |
| Admin role boundaries | PASS | Sales users cannot access Super Admin-only plan, account, and billing controls |
| Tenant-admin boundaries | PASS | Tenant settings and catalog routes require the tenant-admin role |
| Cross-tenant tenant data | PASS | Requests initialize only the authenticated user's tenant database |
| Cross-tenant datasheets | PASS | Other-tenants' datasheets are not preloaded or exposed |
| Cross-tenant media | PASS | Media paths are prefixed with the initialized tenant UID |
| Draft and editor isolation | PASS | Draft selection is session-scoped and cross-model/dimension references are rejected |
| Upload handling | PASS | Image/MIME/size validation and private tenant storage are in use |

## Feature Test Coverage

| Feature area | Test file | Status |
|---|---|---|
| Core tenancy and authentication | `tests/Feature/CoreSetupTest.php` | PASS |
| Tenant provisioning and limits | `tests/Feature/TenantProvisioningTest.php` | PASS |
| Tenant ownership policies | `tests/Feature/TenantPolicyTest.php` | PASS |
| Tenant CRUD and billing | `tests/Feature/TenantManagementTest.php` | PASS |
| Catalog, materials, BOM, dimensions | `tests/Feature/TenantCatalogTest.php` | PASS |
| Datasheet setup and PDF flow | `tests/Feature/TenantConfiguratorTest.php` | PASS |
| Datasheet generation job | `tests/Feature/TenantPdfTest.php` | PASS |
| Tenant private media | `tests/Feature/TenantMediaTest.php` | PASS |
| Admin plan management | `tests/Feature/AdminPlanManagementTest.php` | PASS |
| Admin account management | `tests/Feature/AdminUserManagementTest.php` | PASS |
| Contacts | `tests/Feature/TenantContactTest.php` | PASS |
| Tax configuration | `tests/Feature/TenantTaxGroupTest.php` | PASS |
| GST master fields & states | `tests/Feature/TenantGstMasterFieldsTest.php` | PASS |
| Sales Orders | `tests/Feature/TenantSalesOrderCrudTest.php` | PASS |
| Sales Order form | `tests/Feature/TenantSalesOrderFormTest.php` | PASS |
| Purchase Orders | `tests/Feature/TenantPurchaseOrderCrudTest.php` | PASS |
| Order reports | `tests/Feature/TenantOrderReportsTest.php` | PASS |
| Purchase Order form | `tests/Feature/TenantPurchaseOrderFormTest.php` | PASS |

## Audit Findings

### Bugs found and corrected

1. `test_tenant_dashboard_uses_only_the_authenticated_users_tenant_and_resets_context` expected outdated dashboard copy. The assertion was updated to verify the current tenant database connection status.

### Authorization coverage added

1. The Sales-role tenant-management test now verifies that a direct billing-status update is forbidden and that the subscription remains active.

### Flow gaps

No application flow gap was reproduced by the review or existing suite. Covered flows include tenant setup, provisioning, subscription changes, catalog configuration, datasheet creation/revision/download, private media, and tenant/admin context reset.

### Dependency security

`composer audit` found five advisories affecting:

- `symfony/http-kernel` 7.4.23
- `symfony/mailer` 7.4.22
- `symfony/routing` 7.4.23

The advisories cover untrusted forwarded-header URL behavior, mail TLS/reply handling, and URL host placeholder behavior. The package versions need patch-level updates to the fixed Symfony 7.4 releases. No application source exploit was reproduced.

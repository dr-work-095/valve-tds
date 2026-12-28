# Codebase Audit Report

Review date: 2026-12-28

Scope: Laravel application source, routes, tenant boundaries, request handling, models, jobs, policies, Blade and JavaScript surfaces, dependency lockfile, and targeted Pest tests.

Fix status: Bug Findings 1 and 2 were fixed on 2026-12-28. Security Findings 1 and 2 remain open pending environment/dependency remediation.

## Security Findings

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟠 HIGH | [`.env`](D:/DhruvWork/valve-tds/.env) | 2-4 | Debug mode and local environment are enabled. Laravel Debugbar also exposes internal data and routes without route middleware in [`config/debugbar.php`](D:/DhruvWork/valve-tds/config/debugbar.php). | 10/10 |
| 2 | 🟡 MEDIUM | [`composer.lock`](D:/DhruvWork/valve-tds/composer.lock) | 4785 | 54 advisories affect 11 packages, including Laravel, Guzzle, Symfony, Debugbar, Carbon, and CommonMark. | 8/10 |

### Finding 1: Debug mode and Debugbar exposure

**Problem**

The environment enables `APP_ENV=local` and `APP_DEBUG=true`. The Debugbar route prefix is `_debugbar`, and `route_middleware` is empty. SQL, request, message, model, job, and HTTP-client collectors are enabled.

**Evidence**

- [`.env`](D:/DhruvWork/valve-tds/.env): `APP_ENV=local`
- [`.env`](D:/DhruvWork/valve-tds/.env): `APP_DEBUG=true`
- [`config/app.php`](D:/DhruvWork/valve-tds/config/app.php): detailed exception rendering is derived from `APP_DEBUG`
- [`config/debugbar.php`](D:/DhruvWork/valve-tds/config/debugbar.php): `_debugbar` route prefix
- [`config/debugbar.php`](D:/DhruvWork/valve-tds/config/debugbar.php): empty route middleware
- [`config/debugbar.php`](D:/DhruvWork/valve-tds/config/debugbar.php): internal collectors are enabled

**Trigger**

Deploy or run the application with the current environment and send an error-producing request or request a Debugbar route.

**Impact**

Attackers may obtain stack traces, SQL text and bindings, request details, view data, session information, internal routes, and tenant-related values.

**Required fix**

Set `APP_ENV=production` and `APP_DEBUG=false` in production. Set `DEBUGBAR_ENABLED=false`, remove Laravel Debugbar from production dependencies, restrict `_debugbar` behind strong administrative authentication if it must exist, and rebuild the cached configuration.

### Finding 2: Dependency advisories

**Problem**

The Composer lockfile currently contains 54 security vulnerability advisories affecting 11 packages:

- `fruitcake/laravel-debugbar`
- `guzzlehttp/guzzle`
- `laravel/framework`
- `league/commonmark`
- `nesbot/carbon`
- `symfony/error-handler`
- `symfony/http-foundation`
- `symfony/http-kernel`
- `symfony/mailer`
- `symfony/mime`
- `symfony/routing`

**Evidence**

`composer audit --locked --no-interaction` reports 54 advisories. The lockfile pins, among others, Symfony HTTP Foundation 7.4.23 and Laravel Debugbar 4.4.5. Symfony HTTP Foundation includes advisories concerning crafted multipart requests and malformed forwarded headers.

**Impact**

Affected components may permit information exposure, request-header manipulation, malformed-request resource exhaustion, or multipart parsing attacks, depending on deployment exposure and package usage.

**Required fix**

Update dependencies through an approved dependency change, starting with the framework and all Symfony packages. Upgrade Laravel Debugbar and remove it from production dependencies. Rerun `composer audit --locked` until remaining advisories are resolved or explicitly mitigated.

## Bug and Optimization Findings

| # | Severity | Confidence | File | Lines | Bug | Required fix |
|---|----------|------------|------|-------|-----|--------------|
| 1 | 🟠 HIGH | High | [`CustomerController.php`](D:/DhruvWork/valve-tds/app/Http/Controllers/Tenant/CustomerController.php) | 100, 115-116 | Lookup returns address fields that the query did not select. | **Fixed:** selected `billing_address` and `shipping_address` in the lookup query. |
| 2 | 🟠 HIGH | High | [`SalesOrderManager.php`](D:/DhruvWork/valve-tds/app/Support/SalesOrderManager.php), [`PurchaseOrderManager.php`](D:/DhruvWork/valve-tds/app/Support/PurchaseOrderManager.php) | Sales 51-53; Purchase 48-50 | Draft status is checked before a transaction; updates do not lock or recheck the order. | **Fixed:** updates and deletes now lock the order and recheck draft status inside the transaction. |
| 3 | 🟠 HIGH | High | [`SalesDeliveryService.php`](D:/DhruvWork/valve-tds/app/Support/SalesDeliveryService.php), [`SalesOrderStatus.php`](D:/DhruvWork/valve-tds/app/Enums/SalesOrderStatus.php) | Service 62-87; Enum 70-77, 102-112 | Fully delivered items can trigger an invalid direct transition to Dispatched. | **Fixed:** delivery now advances through Ready for Dispatch and rejects In Production deliveries. |
| 4 | 🟡 MEDIUM | High | [`ValveModelDataTableController.php`](D:/DhruvWork/valve-tds/app/Http/Controllers/Tenant/ValveModelDataTableController.php), [`ValveModelReadiness.php`](D:/DhruvWork/valve-tds/app/Support/ValveModelReadiness.php) | Table 63; Readiness 22-25 | Every valve-model row performs two separate existence queries. | **Fixed:** the data table now uses `withExists()` and readiness consumes the eager-loaded flags. |
| 5 | 🟡 MEDIUM | High | [`DatasheetController.php`](D:/DhruvWork/valve-tds/app/Http/Controllers/Tenant/DatasheetController.php) | 339-346 | Datasheet numbering uses check-then-create logic and may collide concurrently. | **Fixed:** datasheet creates and revisions retry unique document/revision collisions with savepoints. |
| 6 | 🟡 MEDIUM | High | [`Tenant.php`](D:/DhruvWork/valve-tds/app/Models/Tenant.php), [`PlanController.php`](D:/DhruvWork/valve-tds/app/Http/Controllers/Admin/PlanController.php) | Tenant 108-119; Plan 70-77 | Tenant UID and plan-code generation use racy existence checks. | **Fixed:** tenant UID and plan code creation now retry narrow unique collisions. |

### Unlimited plan record policy

Valve models and datasheets are intentionally unlimited for every plan. Existing quota fields or checks do not indicate a restriction, and active-valve and monthly-datasheet limits should not be treated as active findings.

### Intentional repeated-line behavior

The original audit classified repeated order-line IDs as duplicate data. This is not treated as a defect:

- A Sales or Purchase order may contain multiple lines for the same product or valve when each line is a distinct order item with its own line number and delivery date.
- `SalesOrderItem` and `PurchaseOrderItem` are separate records, so repeated product selection is represented by separate IDs.
- A delivery or receipt may occur on a different date; it should create a separate delivery/receipt record tied to the relevant order-line IDs.
- The delivery and receipt services should validate quantities against the specific order line, not reject repeated item selections across the order.

### Finding 1: Contact address data omitted

**Status:** Fixed on 2026-12-28.

**Problem**

The contact lookup query selects `id`, `name`, `code`, `gstin`, `state_code`, and `state_name`, while its response mapping accesses `billing_address` and `shipping_address`. Those attributes are therefore null.

**Trigger**

Use contact lookup from Sales, Purchase, or Datasheet forms.

**Impact**

Party addresses can be missing from returned form data and PDFs.

**Required fix**

Include both address columns in the lookup `get([...])` call.

### Finding 2: Draft order update and deletion races

**Status:** Fixed on 2026-12-28.

**Problem**

The controllers validate draft status outside the update transaction. The managers then update the order and delete/recreate item rows without locking or rechecking status.

**Trigger**

A status transition occurs concurrently with edit, update, or deletion.

**Impact**

An approved order can be changed back to draft, stale items can replace current items, or a draft can be deleted after concurrent approval.

**Required fix**

Reload and lock the order in `lockForUpdate()` within the transaction, recheck draft status, and abort with the existing draft-only validation if it changed.

### Finding 3: Invalid or stuck sales-order status

**Status:** Fixed on 2026-12-28.

**Problem**

Delivery can be recorded for Approved and In Production orders. When all lines are complete, the service attempts to transition directly to Dispatched. The status enum does not allow those direct transitions.

**Trigger**

Record complete deliveries for an Approved or In Production order.

**Impact**

Every line can show Delivered while the order header remains Approved or In Production.

**Required fix**

Choose an explicit status progression. For example, use valid transitions through Ready for Dispatch and Dispatched, or reject delivery while a header status would produce an invalid transition.

### Finding 4: Valve readiness N+1 queries

**Status:** Fixed on 2026-12-28.

**Problem**

`ValveModelReadiness::missingRequirements()` calls `dimensions()->exists()` and `bomTemplates()->exists()` for every model in the data table.

**Trigger**

Load the valve-model data table with many rows.

**Impact**

Approximately two additional database queries occur per returned model.

**Required fix**

Use eager-loaded existence subqueries or `withExists(['dimensions', 'bomTemplates'])`, and consume the resulting existence flags in readiness logic.

### Finding 5: Datasheet numbering collision

**Status:** Fixed on 2026-12-28.

**Problem**

The controller generates a document number, loops over `exists()` checks, and then inserts without locking a sequence or using a database-enforced sequence mechanism.

**Trigger**

Create two datasheets for the same document number and revision concurrently.

**Impact**

Concurrent requests can select the same pair or one request can produce a unique-constraint exception.

**Required fix**

The datasheet create and revision paths now catch only document/revision unique violations, retry in a nested transaction/savepoint, and use a deterministic suffix or next revision number.

### Finding 6: Tenant UID and plan-code collisions

**Status:** Fixed on 2026-12-28.

**Problem**

Tenant UID and plan code generation use check-then-create loops. Concurrent requests can observe the same unused value.

**Trigger**

Create tenants or plans with identical names concurrently.

**Impact**

Duplicate candidates can cause database unique-constraint failures and 500 responses.

**Required fix**

Tenant UID and plan code creation now retry only `tenant_uid`/code unique violations inside a transaction and use a deterministic numeric or hyphenated suffix.


## Verification

- Targeted Sales and Purchase order tests: 13 passed, 119 assertions passed.
- Contact and Sales/Purchase CRUD tests after Fixes 1 and 2: 22 passed, 134 assertions passed.
- Valve-model readiness test after Finding 4 fix: 1 passed, 9 assertions passed.
- Datasheet collision test after Finding 5 fix: 1 passed, 112 assertions passed.
- Plan duplicate-code test after Finding 6 fix: 1 passed, 4 assertions passed.
- Tenant UID collision test after Finding 6 fix: 1 passed, 1 assertion passed.
- Delivery status fixes: 3 tests passed, 29 assertions passed.
- Full Pest suite: attempted; it exceeded six minutes without output and was stopped.
- Dependency audit: 54 advisories affecting 11 packages.
- Worktree: no modified or untracked files were reported before this document was created.

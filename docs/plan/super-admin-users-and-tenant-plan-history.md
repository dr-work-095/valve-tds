# Super Admin Accounts and Tenant Subscription Plans

## Goal

Manage central Admin and Sales accounts, create tenants through the existing
provisioning workflow, and administer subscriptions from a catalog of manually
configured plans. Preserve historical tenant plan and price records without
inventing data that was not recorded.

## Roles and access

The central `admins` table has an `admin`/`sales` role enum. Existing accounts
remain Admins after migration. Admin account deletion is soft deletion; deleting,
deactivating, or demoting the signed-in account is rejected. The existing active
account check applies to both roles.

| Action | Admin | Sales |
|---|---:|---:|
| Manage Admin and Sales accounts | Yes | No |
| Manage the plan catalog | Yes | No |
| View all tenants and subscription history | Yes | No |
| Create a tenant and its initial Company Admin | Yes | Yes |
| Assign, change, or manually renew a tenant subscription | Any tenant | Created tenants only |
| Change tenant settings, limits, and access status | Yes | No |
| Retry tenant database provisioning | Yes | No |

Authorization is enforced on server-side routes and policies. Existing tenants
without creator metadata remain Admin-only.

## Plan catalog

An Admin creates and maintains plans in one `plans` table. Each plan represents
one price and one interval; there is no separate pricing table. Catalog entries
are not seeded, so an Admin must create and activate plans before assigning them.

The catalog stores:

- A unique code, name, optional description, and sort order.
- One price amount and currency (INR).
- An interval unit (`day`, `week`, `month`, or `year`) and interval count.
- A Trial flag and configurable user, valve-model, and monthly datasheet limits.
- Whether the plan is active for new assignments.

Trial is a separate plan created manually by an Admin. A Trial plan must cost INR
0.00 and use a day-based interval. Plan changes apply only to future assignments
and renewals; existing subscriptions retain their saved price, interval, and
limit snapshots.

## Current subscription and history

`tenant_subscriptions` stores one current subscription per tenant. It snapshots
the selected plan code/name, price, currency, interval, limits, status, period
dates, trial end date, and acting Admin/Sales name. The catalog remains the source
for future assignments; editing a catalog plan does not silently rewrite an
existing subscription.

`tenant_plan_histories` is retained as the append-only assignment and renewal
ledger. It records plan and price snapshots, service-period and effective dates,
action, and actor attribution. Plan assignment, renewal, and history updates are
written in a central database transaction.

The old `tenants.plan`, `tenants.status`, and `tenants.subscription_ends_at`
columns are removed after the current subscription and history data are migrated.
Tenant-specific limit overrides remain available; blank override fields inherit
the subscription's saved plan limits.

## Manual subscription lifecycle

- Admin or the owning Sales user assigns an active catalog plan. The saved plan
  terms determine the price and subscription period; a plan change starts
  immediately and does not prorate the previous period.
- Renewal is a manual Admin/Sales action. An early renewal carries unused time
  forward; a renewal after expiry starts a new period on the renewal date.
- Active and Trial subscriptions expire automatically at the calculated period
  end. Expired and suspended subscriptions cannot access the tenant application.
- Expiry does not automatically convert a Trial to a paid plan. An Admin or the
  owning Sales user must assign or renew a plan manually.
- There is no payment gateway, invoice, tax, proration, or automatic billing
  integration in this scope.

## Tenant management sections

Tenant administration is separated into focused pages:

- **Basic information** displays the tenant identity, creator/Sales owner,
  creation date, and database provisioning state. Admins can update the company
  name and retry failed provisioning here; Sales users can view only their own
  tenants.
- **Billing** shows the current subscription and plan history, and provides
  plan assignment and manual renewal. Admins can also update billing notes,
  tenant-specific limit overrides, and subscription access status. Sales users
  can assign or renew plans only for tenants they created.
- **Metrics** is read-only and reports central tenant-user counts plus
  tenant-database datasheet and catalog counts. Tenant-database metrics remain
  unavailable until provisioning is ready; Sales users can view metrics only
  for their own tenants.

The pages use separate route actions and controllers for billing and metrics.
Metrics access always ends the tenant database context after querying so the
central Admin portal continues using the central database.

### Page title and layout

The shared tenant navigation uses the same underline-tab pattern as the
Valve-model CRUD sections. Tenant information, billing, and metrics use
divider-separated sections, simple form fields, and tables rather than
decorative card panels; retain boxed styling only for alerts where it improves
visibility. The Basic information page title is
`Tenant Information / {tenant_uid}`. The company name remains the body heading,
and the tenant UID is not repeated in the page body.

## Legacy data

The migration keeps the existing plan-history ledger and copies available prices,
dates, actions, and actor snapshots. It creates a legacy baseline when there is no
open history row and transfers current subscription state to
`tenant_subscriptions`. Missing legacy prices and intervals remain unknown;
neither is inferred from old plan names or codes. A legacy subscription with no
interval cannot be renewed until an Admin or its owning Sales user assigns a
catalog plan.

The legacy conversion is intentionally forward-only: its rollback refuses to
discard subscription snapshots and history. Back up and review the central
database before deploying these migrations; use a forward migration to correct
production data or schema after rollout.

## Verification

Feature tests cover role-gated plan management, Trial validation, tenant
ownership, provisioning, assignment snapshots, manual renewal, expiry blocking,
and plan-history attribution. The normal Laravel feature-test setup uses SQLite;
it does not apply migrations to the configured central MySQL database.

Before production rollout, verify the migration against a backup or staging copy
of the central database, especially the legacy history rows and tenant statuses.
Deploy schema changes before enabling the new subscription UI.

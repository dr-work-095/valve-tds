# Super Admin Follow-up — Admin/Sales Users and Tenant Plan History

## Goal

Extend the existing central Super Admin portal with manageable `Admin` and `Sales`
accounts. Sales users can create tenants and change tenant plans. Every initial plan
assignment and later plan change is recorded with its effective dates, price, and
the person who made the change.

This is a follow-up to [Phase 2 — Super Admin Portal and Tenant Provisioning](02-super-admin-and-provisioning.md);
it does not replace the existing tenant provisioning workflow.

## Existing application context

- Super Admin accounts use the central `admins` table, `Admin` model, and `admin`
  authentication guard. The table currently has `is_active`, but no role column.
- Tenant accounts use a separate central `users` table and already have their own
  `admin`/`sales` roles. Those tenant roles must remain separate from Super Admin
  portal roles.
- Existing tenants may still have the legacy plans (`starter`, `growth`, or `pro`)
  and a subscription end date. New tenant plan assignments use Monthly, Six-month,
  Annual, or Trial. Existing tenants keep their legacy plan until explicitly changed.
- There is no current plan price or plan-history ledger, and no automated billing
  integration.

## Scope and access

### Super Admin account roles

Add a database enum column to the central `admins` table with the values `admin` and
`sales`, displayed as **Admin** and **Sales**. Add a PHP backed enum for application
logic and validate submitted role values against it. Backfill existing Super Admin
accounts as `admin` so their access is preserved.

| Action | Admin | Sales |
|---|---:|---:|
| List, create, edit, and delete/deactivate Super Admin accounts | Yes | No |
| View tenants and their plan history | All tenants | Tenants they created |
| Create a tenant using the existing provisioning flow | Yes | Yes |
| Change a tenant plan and its recorded price | All tenants | Tenants they created |
| Change tenant status, subscription end date, quotas, or admin notes | Yes | No |
| Retry tenant database provisioning | Yes | No |

Enforce these permissions on the server with role-aware authorization; hiding a
navigation link is not sufficient. The existing active-account check must continue
to apply to both roles.

For account deletion, prefer soft deletion/deactivation so historical actions remain
attributable. Prevent an operation that would leave the system without an active
Admin. Preserve the existing unique-email constraint when defining behavior for
deleted accounts.

### Sales tenant access

Allow Sales users to create tenants while retaining the current central transaction,
initial Company Admin creation, and after-commit provisioning behavior. Record the
creating Admin/Sales account on each tenant. Sales can view and change plans only for
tenants they created; existing tenants without creator metadata remain Admin-only.
Give Sales a dedicated plan-change action rather than access to the broad tenant
update action; this keeps status, subscription, quota, notes, and provisioning
controls Admin-only.

## Plan history and price

Create a central `tenant_plan_histories` ledger. Each row represents one tenant plan
period and records:

- The tenant and the plan code for that period.
- The manually entered price amount in INR.
- `effective_from` and nullable `effective_to` timestamps.
- The action (`assigned`, `changed`, or `legacy_import`).
- The acting Super Admin ID and a name snapshot for durable attribution.

Keep the ledger append-only: when a plan or price changes, close the current period
and add a new row instead of rewriting past plan or price values. A transaction
should lock the tenant, close the active history row, insert the new row, and update
`tenants.plan` atomically. Do not cascade-delete history if a tenant is later removed.
Avoid duplicate open periods and reject a plan change that makes no plan or price
change.

For new tenants, write the initial plan period in the same central transaction that
creates the tenant and its initial Company Admin. Record the acting Admin or Sales
user. Dispatch provisioning only after that transaction commits, as today.

For existing tenants, backfill one `legacy_import` row for each tenant's current plan.
Use the best available existing date, and leave the historical price and actor
unknown rather than inventing values. Earlier plan changes cannot be reconstructed
from current tenant data; show this limitation in the history UI.

Treat the amount as a manually entered, per-tenant INR price snapshot, not an
automatically calculated price. The plan choices already encode the interval, so do
not add a separate billing-interval field. Do not add payment, invoice, or tax
processing to this scope. A plan change takes effect immediately and must not silently
renew or extend `subscription_ends_at`.

## Work breakdown

### 1. Role schema, account management, and authorization

1. Add the `admins.role` enum column with a backward-compatible `admin` default and
   add a backed `AdminRole` enum.
2. Update the Admin model, validation, account forms, and admin portal navigation to
   use the role.
3. Add an Admin-only account listing and CRUD workflow, including account activation
   and safe deletion/deactivation behavior.
4. Add role-aware policies or middleware for admin-user management and tenant
   actions. Confirm that both roles can authenticate while Sales is denied Admin-only
   actions, including when routes are called directly.
5. Protect against removing, deactivating, or demoting the last active Admin.

### 2. Sales access to tenant operations

1. Permit Sales users to use the existing tenant creation form and workflow, and
   associate each new tenant with its creating portal account.
2. Limit Sales tenant visibility to tenants they created.
3. Separate plan changes from the broad tenant update action and authorize the
   dedicated action for Admin and the tenant's creating Sales account.
4. Keep subscription status/end date, quota, notes, and provisioning retry controls
   Admin-only.
5. Show the plan history on the tenant detail/edit page to authorized Admin and
   Sales users.

### 3. Plan ledger and transactional updates

1. Add the history table and tenant/admin relationships on the central connection.
2. Backfill legacy tenants with their current plan and explicitly unknown historical
   price/actor values.
3. Record initial plan assignments during tenant creation.
4. Record every plan or price change atomically with the tenant's current plan.
5. Validate the selected plan and non-negative INR price; use the effective timestamp
   policy and currency consistently.
6. Display history newest-first with plan, price, effective dates, action, and actor.

### 4. Verification and rollout

1. Test migrations and backfill against the supported production database as well
   as the SQLite feature-test setup.
2. Verify role gates, tenant provisioning, and plan history together in staging.
3. Deploy the additive schema migration before enabling Sales access.
4. Confirm existing Super Admin accounts retain Admin permissions after migration.

## Acceptance criteria

- Existing Super Admin accounts remain able to sign in as Admin after migration.
- New Admin accounts can manage accounts; Sales accounts cannot access account CRUD.
- Both roles can authenticate, subject to the existing active-account check.
- Sales can create a tenant and change its plan only for tenants they created, but
  cannot view other Sales-owned tenants, change Admin-only tenant fields, or retry
  provisioning through direct requests.
- Initial tenant creation records the selected plan, price, effective date, and actor
  without breaking provisioning or creating partial central records.
- Every later plan/price change creates a new history period, closes the prior one,
  updates the current tenant plan, and records the acting user.
- A failed plan-history write rolls back the tenant plan update; concurrent changes
  cannot leave overlapping active periods.
- History is readable but past plan, price, date, and actor values cannot be edited
  through the application.
- Existing tenants receive a legacy baseline entry without fabricated prices or
  actors.
- Admin-user removal cannot leave the system without an active Admin.

## Focused test coverage

- Admin role default/backfill, enum validation, login, and active-account behavior.
- Admin CRUD authorization and protection of the last active Admin.
- Sales allowed/denied actions for tenant creation, plan changes, tenant edits, and
  provisioning retries.
- Initial and subsequent plan-history entries, including actor, dates, INR price,
  and legacy unknown values.
- Transaction rollback, no-op changes, and concurrent plan-change boundaries.
- Tenant creation still commits before dispatching provisioning and preserves the
  existing retry/failure behavior.

## Confirmed decisions

- Currency is INR.
- Plans available for new assignments and changes are Monthly, Six-month, Annual,
  and Trial. These choices replace the legacy Starter/Growth/Pro choices for future
  changes; legacy tenant records remain unchanged until explicitly moved.
- Sales can access only tenants they created.
- Plan changes take effect immediately and do not extend the subscription end date.
- Admin-user deletion is soft deletion to retain audit attribution and preserve the
  unique-email constraint.

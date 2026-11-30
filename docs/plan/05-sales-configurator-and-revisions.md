# Phase 5 — Sales Configurator, Immutable Snapshots, and Revisions

## Goal

Allow Sales users to configure a datasheet from ready valve models, freeze the
resolved engineering/company data in an immutable snapshot, and create locked
revision history.

## Prerequisites

- Complete [Phase 4](04-dimensions-and-bom.md).
- Confirm tenant tables exist for `generated_datasheets` and that the required foreign
  keys/indexes are in place.
- Define a concurrency-safe document-number allocation strategy and revision-number
  transaction/locking strategy before implementation.

## Work breakdown

### 1. Datasheet registry and listing

1. Add tenant-scoped `generated_datasheets` persistence with queued/generated/failed
   states, private PDF path, creator, parent revision, and JSON snapshot.
2. Add a server-side DataTable showing document number, revision, client, model,
   selected size/class, creator, status, creation date, and actions.
3. Include safe search and filters; scope every query to the authenticated tenant.
4. Show status-specific actions: queued is generating, generated can be downloaded,
   and failed can be retried after Phase 6 provides the retry workflow.

### 2. Configurator UI and lookup endpoints

1. Keep the first create step compact: collect client name, project reference,
   document number, valve model, and dimension. After Next, show the engineering
   datasheet layout with compact editable inputs for the selected catalog values,
   BOM, and project-specific identification, operating, performance, actuation,
   compliance, notes, and revision sign-off data.
2. Provide suggestions for returning client names and searchable model/material
   selection using the source plan's autocomplete patterns.
3. When a ready model is selected, return its available dimension combinations and
   BOM using authenticated tenant-scoped endpoints.
4. When a dimension tuple is selected, display the matching recorded measurements.
5. Show default notes and allow sales users to edit notes for this document.
6. Validate all endpoint IDs and fields on the server; ignore or reject forged
   dimensions/BOM values not belonging to the selected model and tenant.
7. Keep project-specific line size, operating conditions, sizing, actuation,
   compliance, and sign-off on the datasheet. Prefill reusable mechanical
   construction, flow characteristic, and default seat-leakage class from Valve
   Model; prefill selected size values from Valve Dimensions and BOM values from
   Valve BOM. Allow edits to these prefills in the datasheet snapshot without
   modifying the reusable catalog records.
8. When the same model and dimension have a prior generated datasheet, preload its
   engineering values and applicable custom rows into the editor; keep project and
   document-identifying fields blank and show the source document/revision as context.

### 3. Quota and snapshot creation

1. Count datasheets created in the current calendar month and apply the tenant's
   Super Admin-configured monthly datasheet limit; reject creation when that limit
   is reached. A blank limit means unlimited.
2. Perform quota checking and creation with an approach that avoids concurrent
   submissions exceeding the limit.
3. Resolve selected material IDs server-side into stable display strings (code and
   name); store values, not just live catalog references. Snapshot BOM component
   group, part name, quantity, unit, and notes with each material.
4. Freeze company settings, model metadata, selected dimension values, ordered BOM
   component details/materials, notes, client/project data, document number, and
   revision data in `selected_specs`.
5. Store project-specific values in the same immutable JSON snapshot; do not add
   per-field database columns. Control performance fields apply to modulating models.
6. Validate snapshot shape before persistence and use a database transaction for the
   datasheet record and related state changes.
7. Ensure future edits/deactivation of source records do not modify an existing
   snapshot.

### 4. Revision workflow

1. Add a create-revision action that clones the source datasheet snapshot as the basis
   for a new revision.
2. Link the new row to the prior revision/original using `parent_datasheet_id`.
3. Determine the next revision number for the same document under a transaction or
   lock so simultaneous requests cannot allocate duplicates.
4. Store revisions as immutable records; do not overwrite previous revisions or their
   PDFs.
5. Define and test how revision creation handles a failed/queued original and whether
   the user can edit the cloned configuration before submission; preserve existing
   source behavior unless a product decision changes it.

## Acceptance criteria

- Sales users can create records only for ready models and valid tenant-owned
  dimensions/materials.
- The dynamic tenant quota blocks creation at the configured monthly limit and is
  tested at boundary and concurrent conditions.
- Snapshot contains all display-critical company/model/dimension/BOM/note values and
  remains unchanged after source catalog edits.
- Revisions increment monotonically, link to their parent, and do not alter any prior
  revision or snapshot.
- Document number/revision uniqueness is enforced by database constraints and
  conflict-safe application logic.
- Feature tests cover valid and invalid configurator payloads, tenant boundaries,
  snapshot immutability, quota, and revision concurrency.

## Exit deliverables

- Datasheet listing and configurator UI/endpoints.
- Immutable snapshot creation and monthly quota enforcement.
- Conflict-safe revision creation and history display.

## Implementation status

The Phase 5 datasheet implementation is complete for the current MVP surface:

- Added tenant-scoped `generated_datasheets` persistence with unique document/revision
  constraints, immutable JSON snapshots, private PDF fields, and parent revision links.
- Added Sales-accessible datasheet listing, configurator, tenant-scoped lookup
  endpoints, and ready-model filtering.
- Datasheet creation uses a compact setup step followed by an editable,
  PDF-template-style datasheet editor. The Next action only prepares the editor;
  final submission creates the immutable snapshot and queues PDF generation.
- The Preview toggle submits current editor values asynchronously and renders the
  shared PDF Blade layout in a sandboxed iframe in the editor's Preview section.
  This replaces the former simplified in-editor preview; it does not create a
  datasheet or queue a PDF job. Validation errors appear in the section, blank client
  and revision metadata remain previewable, and Edit returns to the form.
- Prefilled model, dimension, and BOM values can be edited per datasheet and are
  saved only in its snapshot, leaving reusable catalog records unchanged.
- The nominal-size cell uses one combined text override for body and line sizing;
  selected catalog dimension values remain preserved separately in the snapshot.
- Datasheet snapshots freeze company data, model metadata and reusable construction
  defaults, selected dimensions, ordered BOM component details and resolved material
  display values, notes, client/project data, and optional engineering conditions
  captured from the datasheet form.
- Quality and project-planning requirements (ITP/TPI status, witness/hold points,
  required quality documents, and target dates) are validated and saved in each
  datasheet snapshot rather than reusable model or dimension records.
- Added datasheet-only repeatable rows to Sections B–H. Their fields are allowlisted
  and validated, saved in the immutable snapshot, and never written to reusable valve
  models; each section is capped at 20 added rows. Additional control cases are only
  accepted for Control / Modulating models.
- Refined repeatable editor rows to match their datasheet fields: Section C uses
  specification and value (with units included in the value), BOM rows use one
  combined material-details input, and additional Section H planning rows contain
  only an item and requirement/notes (no extra date field).
- Catalog BOM rows can be removed from the current draft with the same Lucide minus
  icon used by additional rows. The last catalog BOM item remains required; removal
  can be undone and only affects the new snapshot/PDF, never the reusable catalog.
- The editor preloads values from the latest generated datasheet matching the
  authenticated tenant, model, and dimension. Queued/failed and non-matching
  records are ignored; project/document identifiers, status/date/revision details,
  sign-off names, quality planning, and project/vendor notes stay blank.
- End Connections is one editable, datasheet-specific value combining the selected
  dimension connection and model standard by default; custom BOM, mechanical, and
  connection edits do not change reusable catalog records.
- Repeatable-row remove controls use a circular pale-red Lucide minus icon. The
  revision sign-off table has no outer border in editor mode while retaining its
  internal row divider.
- The PDF follows the industrial datasheet template with identification, operating
  conditions, mechanical construction, BOM, control performance, actuation,
  testing/compliance, quality/project planning, and revision sign-off sections.
  Added rows can flow onto further pages, with dynamic page numbering.
- Cross-model dimensions and forged/inactive/ineligible BOM material selections are
  rejected server-side.
- Revisions clone the source snapshot, allocate monotonic revision numbers, and link
  to the original datasheet without overwriting prior records.
- Super Admin controls dynamic per-tenant limits for active users, active valve
  models, and monthly datasheets. Blank limit values mean unlimited.
- Creation and revision quota checks use tenant-specific values and database
  transactions/locks for the configured boundaries.

The focused configurator feature file passes with 19 tests and 440 assertions,
covering dynamic quota boundaries, snapshot immutability, row removal, matching
preload selection, tenant isolation, cross-model validation, revisions, and editor
and PDF-template rendering. Browser interaction checks confirmed add/remove
behavior and unique indexes across Sections B–H, and that reaching 20 rows disables
Add until a row is removed. Client-side catalog-row undo and sequence renumbering
remain on the manual browser QA checklist. A manual PDF render with the maximum
custom rows produced five pages with dynamic page numbering.

### QA checklist

- Confirm Super Admin can set or clear active-user, active-model, and monthly
  datasheet limits for each tenant.
- Create datasheets at the configured monthly limit, then confirm the next creation
  is rejected and concurrent submissions cannot exceed the limit.
- Confirm changing a tenant limit takes effect without code deployment or restart.
- Select a ready model and verify its dimensions and BOM values prefill the editor.
- Confirm the first step contains only client/project/document and valve/dimension
  selection, and that Next creates neither a datasheet record nor a PDF job.
- Confirm the second step presents compact editable fields in the datasheet layout,
  prefilled values can be changed, Back preserves the setup values, and edits affect
  only the new datasheet snapshot rather than catalog records.
- Click Preview after editing values; confirm the editor section displays the shared
  PDF layout with current values, validation feedback appears when needed, Edit
  returns to the form, and previewing creates neither a datasheet record nor a PDF job.
- Confirm datasheets source model construction and BOM component details from the
  catalog, while line size and operating/actuation values remain project-specific.
- Enter values for ITP, TPI, witness/hold points, required quality documents, and
  planning dates; confirm invalid statuses/dates are rejected, valid values are
  frozen in the datasheet snapshot, and each parameter renders on its own PDF row.
  Confirm additional Section H planning rows have only item and requirement/notes,
  while the section's dedicated date fields remain available.
- Add and remove rows in each Section B–H group; confirm remaining field names stay
  unique after deletion, the 20-row limit disables Add, and removing a row enables it
  again. Confirm the server rejects excess rows and unrecognized fields.
- Remove a catalog BOM row; confirm the row uses the same minus icon, Undo restores
  its values and position, sequence numbers update, and the final catalog row cannot
  be removed. Create the datasheet and confirm the removed row is absent from its
  snapshot and PDF while the source template, material, model, and dimension remain
  unchanged.
- Create datasheets for the same tenant/model/dimension and confirm the latest
  generated snapshot supplies engineering defaults. Confirm queued/failed,
  different-dimension/model, and other-tenant records are ignored; identifying and
  project-specific fields stay blank; edits affect only the new snapshot.
- Submit added rows in Sections B–H and confirm they persist in the datasheet snapshot
  without changing the reusable valve model. Confirm extra control cases are rejected
  for non-modulating models.
- Confirm Section C additional rows have only specification and value, BOM rows have
  one material-details field, and End Connections has one editable combined field.
  Verify existing values are preserved when fields are combined and generated PDFs
  show the same values.
- In editor mode, confirm the revision sign-off table has no outer border while its
  internal row divider remains; confirm remove controls use circular pale-red minus
  icons.
- Add enough rows to exceed the original two-page layout; confirm all rows render
  without clipping or splitting and the PDF footer shows the correct page/total.
- Confirm control-performance inputs and PDF section are only shown for
  Control / Modulating models; leave non-applicable fields blank.
- Submit a forged dimension or material from another model/tenant and confirm
  validation rejects it.
- Edit source company, model, dimension, or material records after creation and
  confirm the existing snapshot remains unchanged.
- Confirm snapshots preserve model construction defaults and BOM component group,
  quantity, unit, notes, and resolved material labels.
- Create revisions only from generated datasheets and confirm each revision number
  is monotonic and linked to the original.
- Confirm document number/revision uniqueness is enforced by the database.
- Run focused coverage with:

```sh
php artisan test --compact tests/Feature/TenantConfiguratorTest.php tests/Feature/TenantPdfTest.php tests/Feature/TenantManagementTest.php
```

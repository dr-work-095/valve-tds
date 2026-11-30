# Datasheet Editor Improvement Proposals

## Status

Sections 1 and 2 are implemented. Section 3 remains future work. Catalog BOM rows
can be removed from a draft (while retaining at least one catalog BOM item), and
the editor preloads engineering values from the latest generated datasheet for the
same tenant, model, and dimension.

## 1. Remove existing rows from a datasheet

Allow users to remove rows that were preloaded from reusable valve data, especially
existing BOM items, in addition to the current add/remove controls for custom rows.

### Proposed behavior

- Show a remove control on eligible existing data rows in the editor.
- Removing a row affects only the current datasheet draft and its eventual snapshot
  and PDF. It must not delete, deactivate, or update the source Valve Model, Valve
  Dimension, BOM template, or material.
- Keep section headings and required document fields fixed. Allow row removal only
  for optional data rows, including catalog-sourced BOM rows.
- Provide a way to undo a removal before creating the datasheet, or restore the row
  from the selected model's catalog data.
- Preserve the row order and renumber any displayed sequence numbers after removal.
- Define whether the final BOM may be empty before implementation. Prefer retaining
  at least one BOM item unless the product explicitly supports datasheets with no BOM.

### Acceptance and QA

- Remove an existing BOM item and confirm it is absent from the draft, saved
  snapshot, and generated PDF.
- Confirm the source BOM template, material, model, and dimension remain unchanged.
- Undo or restore a removed row and confirm its original values and order return.
- Verify sequence numbers update after removing a row.
- Submit an invalid or forged row-removal reference and confirm it cannot remove data
  outside the selected model or tenant.
- Confirm required fields and section headings cannot be removed.

## 2. Preload engineering values from the latest matching datasheet

When a user configures the same valve model and dimension again, use the most recent
generated datasheet for that exact model/dimension pair as a starting point for
engineering values.

### Proposed behavior

- Resolve the prior datasheet within the authenticated tenant, matching both the
  selected `valve_model_id` and `dimension_id`. Never use a datasheet from another
  tenant, model, or dimension.
- Use the latest successfully generated matching datasheet as the source. Ignore
  queued or failed records; if there is no match, keep using current catalog defaults.
- Copy values into the new editor draft as defaults only. The new datasheet remains
  independent, and the previous datasheet snapshot and PDF remain immutable.
- Preload engineering values, datasheet-level model/dimension overrides, BOM
  material selections and edits, and applicable custom rows.
- Leave client and document details blank, including client name, project reference,
  document number, revision/date, and document status. Also clear project-identifying
  fields such as equipment tag, P&ID, and piping line number, plus revision sign-off
  names and project/vendor notes, to avoid carrying information into a different
  project unintentionally.
- Indicate that values came from a prior datasheet, identifying its document number
  and revision for context without copying those details into the new document fields.
- Let the user edit or remove any preloaded values before submission; never write
  preloaded edits back to reusable catalog records.

### Acceptance and QA

- For two generated datasheets with the same tenant, model, and dimension, confirm
  the newest generated snapshot supplies the editor defaults.
- Confirm queued/failed, other-dimension, other-model, and other-tenant datasheets
  are not used as the source.
- Confirm client, project reference, document number, revision/date/status,
  project-identifying fields, sign-off names, and notes start blank.
- Confirm the editor identifies the source document and revision without filling the
  new document's identifying fields.
- Edit or remove preloaded values and confirm the new snapshot reflects those edits
  while the source snapshot, PDF, and reusable catalog records remain unchanged.
- Confirm the editor falls back to current catalog defaults when no matching
  generated datasheet exists.

## 3. Additional UX improvements to consider

- Add a per-section **Reset to catalog defaults** action for model/dimension/BOM
  values, with confirmation before replacing user edits.
- Show which fields were inherited from the catalog versus copied from the prior
  datasheet, and highlight changes before final submission.
- Add a final review step summarizing removed rows, inherited values, blank document
  details, and validation errors before the PDF is queued.

## Implementation notes

- Keep all copied and removed values within the existing tenant-scoped datasheet
  snapshot/draft workflow; do not mutate reusable catalog records.
- Catalog BOM removal keeps the existing server-side requirement for at least one
  selected catalog item. The editor reuses the minus icon from additional rows and
  supports undo before submission.
- Preload model and dimension overrides, catalog BOM material selections and edits,
  engineering sections, service-fluid name, and applicable custom engineering rows.
  Leave client/document details, project identifiers, revision sign-offs, quality
  planning, and project/vendor notes blank.
- Coverage verifies removal, source selection, blank-field reset, tenant isolation,
  snapshot immutability, and PDF rendering.

# UX Review & Recommendations

**Purpose**
A review of the existing documentation and codebase for all user-facing modules, identifying practical UX improvements for general Indian business users.

**Scope**
Modules reviewed: Contacts (Customers), Sales Orders, Purchase Orders, Datasheets, Tax configuration (GST), Materials, Valve Models, Company Settings, and Reports.

**Audience and constraints**
- Target users are Indian business users; GST, state-wise taxation, and related local practices are central to the workflow.
- This is a review and recommendation document only. No code or documentation files were modified.

## Module: Contacts (Customers)

### R1: Auto-derive state from GSTIN
- **Current behaviour:** The contact form has separate `GSTIN` and state fields; the state is chosen manually from a dropdown even though a GSTIN can identify the state.
- **Suggested improvement:** When a GSTIN is entered, automatically suggest the state (via GST prefix lookup); mark the derived state as auto-filled and let the user confirm on save.
- **Expected user experience benefit:** Less typing and fewer wrong-state selections; contact data stays consistent with GST registration details.

### R2: Add a `+` button next to the Customer/Supplier dropdown (quick-create contact)
- **Current behaviour:** The Customer/Supplier dropdowns on order forms only list existing contacts; a new contact must be created in the Contacts module first.
- **Suggested improvement:** Add a `+` button next to the Customer/Supplier dropdown that opens a quick-create modal (name, GSTIN with state auto-suggestion); after saving, the new contact is added to the dropdown and can be selected immediately on the same screen.
- **Expected user experience benefit:** A first-time customer/supplier can be created while creating an order, without navigating away from the current screen.

## Module: Sales Orders

### R3: Remove the manual GST supply type select and Place of supply input
- **Current behaviour:** The Sales Orders form contains manual `GST supply type` (intra/inter/export) and `Place of supply` inputs, even though existing JavaScript already auto-fills these from the selected customer's state.
- **Suggested improvement:** Remove the manual fields from the form and rely on auto-derivation from the selected customer's state; show the derived GST type and place of supply as read-only hints. Optionally keep an "Override GST details" checkbox for special cases (e.g., reverse charge).
- **Expected user experience benefit:** Simpler form; GST and place-of-supply data is always consistent with the selected customer's record, reducing mismatches and manual re-entry.

### R4: Make auto-filled HSN/SAC and tax slab on order lines discoverable
- **Current behaviour:** Line items can pre-fill HSN/SAC and the tax slab from the selected valve model, but the source is not indicated.
- **Suggested improvement:** Show a small hint (e.g., "Auto from valve model") next to auto-filled HSN/SAC and tax slab fields, while keeping manual override possible.
- **Expected user experience benefit:** Users understand where the data comes from and can override if a special case applies.

## Module: Purchase Orders

### R5: Preserve the supplier/contact snapshot on save
- **Current behaviour:** Supplier name, code, addresses and state are snapshotted when an order is saved.
- **Suggested improvement:** Keep snapshotting, and display the saved values as read-only on edit; document that order documents reflect the snapshot at save time.
- **Expected user experience benefit:** Order documents remain accurate even if the contact record changes later.

## Module: Datasheets

### R6: Use a contact dropdown for the datasheet client
- **Current behaviour:** The datasheet create form has a free-text "Client name" field; existing contact (customer) master data is not reused.
- **Suggested improvement:** Replace the free-text field with a searchable dropdown of existing contacts; selecting a contact auto-fills the client name, GSTIN, state and address from the contact record. Keep a "Add new contact" option for clients not yet in the system.
- **Expected user experience benefit:** No duplicate client data; GSTIN/state are consistent; creating a datasheet for a known client requires one selection instead of re-entering details.

### R7: Show contact details read-only in the datasheet editor
- **Current behaviour:** The datasheet editor does not display GSTIN/state from the linked contact.
- **Suggested improvement:** When a contact is selected, show its GSTIN, state and address as read-only information in the editor header/details.
- **Expected user experience benefit:** Users can verify the client details without editing them.

## Module: Tax Groups (GST configuration)

### R8: Pre-select the tenant default tax group on new order line items
- **Current behaviour:** Tax groups are configured in Admin Settings, but new order line items require manually picking a tax group each time.
- **Suggested improvement:** Default the tax group on new line items to the tenant's configured default tax group; show a "Default" tag; keep manual override.
- **Expected user experience benefit:** Fewer clicks for the common case; consistent tax treatment.

### R9: Add a compact total summary to the tax group form
- **Current behaviour:** The tax group form lists components (e.g., CGST, SGST) with computed totals, but the overall rate summary may require scrolling.
- **Suggested improvement:** Add a one-line summary (e.g., "Total: 18% — CGST 9% + SGST 9%") at the top of the tax group form.
- **Expected user experience benefit:** Quick understanding of the effective GST rate without scanning all components.

## Module: Materials

### R10: Auto-fill HSN/SAC and default tax group from the linked valve model
- **Current behaviour:** Material form requires manual HSN/SAC and default tax group entries; the valve model already carries its own HSN/SAC and tax group defaults.
- **Suggested improvement:** When a material is created from (or linked to) a valve model, pre-fill its HSN/SAC and default tax group from the valve model.
- **Expected user experience benefit:** Reuses master data; no duplicate entry of the same HSN/tax mapping.

## Module: Valve Models

### R11: Indicate auto-filled HSN/SAC and tax group on order lines
- **Current behaviour:** On order line items, HSN/SAC and tax slab can be auto-filled from the selected valve model (via dataset auto-fill logic), without the user being told.
- **Suggested improvement:** Add a visible hint/tooltip (e.g., "Auto from valve model") on auto-filled fields, with manual override still available.
- **Expected user experience benefit:** Users see where the values come from and can override for special cases.

## Module: Company Settings

### R12: Clarify the state/GSTIN derivation
- **Current behaviour:** The company settings form derives state from the GSTIN via JavaScript.
- **Suggested improvement:** Show an inline hint when state is auto-derived from the GSTIN, and keep the state editable for correction.
- **Expected user experience benefit:** Users understand the state is inferred; less confusion about manual edits.

## Module: Reports

### R13: Replace the numeric customer_id filter with a contact dropdown
- **Current behaviour:** The advanced filters modal of the report pages uses a numeric `customer_id` filter.
- **Suggested improvement:** Use a searchable dropdown of contacts (name + code) for the customer/supplier filters across all report pages.
- **Expected user experience benefit:** Filtering by contact is faster and matches user expectations.

### R14: Unify the advanced filter UI across report pages
- **Current behaviour:** Each report page has its own advanced filters modal with slightly different fields.
- **Suggested improvement:** Extract a shared filter component/behavior so all report pages offer the same filter set (date range, contact, status, order type, fulfilment/supply type, etc.).
- **Expected user experience benefit:** Consistent UX across modules; less learning effort.

## Cross-cutting recommendations

| # | Area | Recommendation |
|---|------|----------------|
| 1 | Contacts | Quick-create `+` buttons next to Customer/Supplier dropdowns in Sales Orders and Purchase Orders. |
| 2 | Orders | Remove manual GST supply type and Place of supply fields; auto-derive from the selected customer's/supplier's state. |
| 3 | Datasheets | Select client from contact dropdown instead of free-text entry. |
| 4 | Orders lines | Auto-filled HSN/SAC/tax slab should be hinted and still manually overridable. |
| 5 | Materials/Valve Models | Pre-fill HSN/SAC and default tax group from linked valve model where applicable. |
| 6 | Tax Groups | Pre-select tenant default tax group on new order lines; add compact total summary to tax group form. |
| 7 | Reports | Contact dropdown instead of numeric customer_id; unified filter UI. |
| 8 | All forms | Consistent quick-create modal pattern (contact, valve model, material) with pre-fill and auto-selection. |

---

# Order Reports - Calculation Validation Checklist

- Tenant: `tenant_paypulsetechnologies` (ID 1, PayPulse Technologies)
- Run date: 2026-12-11 19:41:38 (relative dates anchored to 2026-12-11)
- Method: dummy data seeded (see inventory below), every displayed number recomputed with independent raw SQL over the full tenant DB (pre-existing rows included), then compared with `OrderReportService`, rendered Blade HTML, and CSV payloads.
- Result: **326/326 checks passed, 0 failed.**

## Summary by area

| Area | Checks | Passed |
|---|---|---|
| Shared KPIs | 20 | 20 |
| Shared KPIs / stage funnel | 14 | 14 |
| Overview A1 due sales | 2 | 2 |
| Overview A2 due purchases | 2 | 2 |
| Overview A3 draft ageing | 5 | 5 |
| Overview A3b pipeline | 4 | 4 |
| Sales A4 monthly | 51 | 51 |
| Sales A5 customers | 18 | 18 |
| Sales A6 projects | 13 | 13 |
| Sales A7 mix | 16 | 16 |
| Sales A8 valve demand | 2 | 2 |
| Sales A9 tax | 13 | 13 |
| Sales A10 team | 2 | 2 |
| Procurement A11 monthly | 12 | 12 |
| Procurement A12 suppliers | 21 | 21 |
| Procurement A13 supply mix | 9 | 9 |
| Procurement A14 material/valve | 10 | 10 |
| Procurement tax register | 4 | 4 |
| Procurement team | 2 | 2 |
| Cross-order A15 linked margins | 7 | 7 |
| Cross-order A16 uncovered | 5 | 5 |
| Cross-order A17 partners | 25 | 25 |
| Cross-order A18 datasheets | 4 | 4 |
| Filters so_status=open_confirmed | 1 | 1 |
| Filters customer=CHK-DUAL | 2 | 2 |
| Filters project=CHK-PROJ-1 | 2 | 2 |
| Filters fulfilment=trading | 2 | 2 |
| Filters date_from=-10d | 1 | 1 |
| Filters date_basis=delivery_date | 1 | 1 |
| Filters po_status=all | 1 | 1 |
| Filters supply=purchase | 1 | 1 |
| Filters valve_model=2 | 2 | 2 |
| CSV exports | 43 | 43 |
| Rendered pages | 9 | 9 |
| **Total** | **326** | **326** |

## Dummy data inventory (marked CHK-*, removable)

| Type | Rows |
|---|---|
| Customers | CHK Dual Traders (CHK-DUAL, both roles), CHK Seller Only, CHK Buyer Only, CHK Dormant Co, CHK Inactive Dual (inactive) |
| Sales orders | CHK-SO-01 in_production (late+on-time lines, linked), CHK-SO-02 approved (no dates, uncovered outsourcing, 28% GST, high discount), CHK-SO-03 on_hold (uncovered trading), CHK-SO-04 delivered (5% GST), CHK-SO-05 cancelled, CHK-SO-06 draft 1d at-risk, CHK-SO-07 draft 20d, CHK-SO-08 delivered long-ago (dormant customer), CHK-SO-09 ready_for_dispatch (linked), CHK-SO-10 approved (inactive customer) |
| Purchase orders | CHK-PO-01 approved material (linked), CHK-PO-02 approved material+job_work valve (linked, late risk), CHK-PO-03 approved outsourcing service (linked), CHK-PO-04 draft, CHK-PO-05 approved no-date 5% |
| Links/logs/datasheets | 3 SO-PO links, 12 activity logs (status path + notes), 4 datasheets (3 generated, 1 draft) |

Cleanup: dummy data was deleted after validation (orders, items, links, logs, datasheets, customers); tenant counts verified back to baseline (sales orders 4, purchase orders 1, datasheets 18, activity logs 400). Temporary seed/validator scripts used for this run were removed.

## Hand-verified spot checks

| Check | Expected (hand-computed) | Actual | Result |
|---|---|---|---|
| CHK-SO-01 linked margin | SO subtotal 2,500 - PO subtotals (1,000+1,500) = 0, 0.0% | 0, 0.0 | Pass |
| CHK-SO-01 schedule | Latest PO date (-1d) after customer date (-3d) => Late risk | Late risk (purchase after customer date) | Pass |
| CHK-SO-09 linked margin | 3,000 - 2,000 = 1,000, 33.3% | 1,000, 33.3 | Pass |
| CHK-SO-09 schedule | PO +5d after SO date +4d => Late risk (gt rule first) | Late risk | Pass |
| CHK-SO-02 uncovered | 1 outsourcing line = 614.40 (service line excluded by design) | 1 line, 614.40 | Pass |
| CHK-SO-03 uncovered/on-hold | 1 trading line = 1,180, on hold | 1 line, 1,180, on hold | Pass |
| Pipeline days CHK-SO-01/03/09 | 2 / 12 / 0 with notes | 2 / 12 / 0 with notes | Pass |
| Cycle approved->in_production | 38.0 days (CHK-SO-01 only) | 38 | Pass |
| Draft ageing CHK-SO-06/PO-04/SO-07 | 1d 0-2 at-risk / 5d 3-7 at-risk / 20d 15+ not at-risk | matches | Pass |
| Avg approval turnaround | 2.0 days (CHK-SO-02 draft->approved) | 2 | Pass |
| Dormant customers | CHK Dormant Co only | CHK Dormant Co | Pass |
| High-discount (>10%) orders | CHK-SO-02 only (13.3%) | CHK-SO-02 | Pass |
| Datasheet model 1 matched SOs | 3 (model match + client match, drafts excluded) | 3 | Pass |

## Definition notes (verified against code, not bugs)

1. Uncovered counts only `trading` + `outsourcing` lines; `service` fulfilment lines are excluded (no purchase needed).
2. Linked schedule: if latest PO date is after customer date => Late risk (even by 1 day); Very little time gap only when PO date <= customer date and within 2 days.
3. `avg_approval_days` uses Draft->Approved activity logs; `cycle_times` use first-seen stage timestamps from logs.
4. Monthly/team tables ignore the status filter by design; customer/project/mix tables follow it.
5. Money sums use stored header/line totals as entered (reports do not recompute qty x price).

## Detailed checks

| ID | Area | Check | Expected (SQL) | Service/displayed | Result |
|---|---|---|---|---|---|
| KPI-CONFIRMED_SALES_VALUE | Shared KPIs | confirmed_sales_value | 20641.18 | 20641.18 | Pass |
| KPI-CONFIRMED_SALES_COUNT | Shared KPIs | confirmed_sales_count | 10 | 10 | Pass |
| KPI-OPEN_CONFIRMED_VALUE | Shared KPIs | open_confirmed_value | 9550 | 9550 | Pass |
| KPI-OPEN_CONFIRMED_COUNT | Shared KPIs | open_confirmed_count | 7 | 7 | Pass |
| KPI-FULFILLED_SALES_VALUE | Shared KPIs | fulfilled_sales_value | 11091.18 | 11091.18 | Pass |
| KPI-FULFILLED_SALES_COUNT | Shared KPIs | fulfilled_sales_count | 3 | 3 | Pass |
| KPI-DRAFT_SALES_VALUE | Shared KPIs | draft_sales_value | 2242 | 2242 | Pass |
| KPI-DRAFT_SALES_COUNT | Shared KPIs | draft_sales_count | 3 | 3 | Pass |
| KPI-CANCELLED_SALES_VALUE | Shared KPIs | cancelled_sales_value | 944 | 944 | Pass |
| KPI-CANCELLED_SALES_COUNT | Shared KPIs | cancelled_sales_count | 1 | 1 | Pass |
| KPI-APPROVED_PURCHASE_VALUE | Shared KPIs | approved_purchase_value | 8436.6 | 8436.6 | Pass |
| KPI-APPROVED_PURCHASE_COUNT | Shared KPIs | approved_purchase_count | 5 | 5 | Pass |
| KPI-DRAFT_PURCHASE_VALUE | Shared KPIs | draft_purchase_value | 1180 | 1180 | Pass |
| KPI-DRAFT_PURCHASE_COUNT | Shared KPIs | draft_purchase_count | 1 | 1 | Pass |
| KPI-OVERDUE_SALES_COUNT | Shared KPIs | overdue_sales_count | 5 | 5 | Pass |
| KPI-OVERDUE_SALES_VALUE | Shared KPIs | overdue_sales_value | 3799.6 | 3799.6 | Pass |
| KPI-OVERDUE_PURCHASE_COUNT | Shared KPIs | overdue_purchase_count | 2 | 2 | Pass |
| KPI-OVERDUE_PURCHASE_VALUE | Shared KPIs | overdue_purchase_value | 1852.6 | 1852.6 | Pass |
| KPI-UNCOVERED_SO_COUNT | Shared KPIs | uncovered_so_count | 2 | 2 | Pass |
| KPI-UNCOVERED_SO_VALUE | Shared KPIs | uncovered_so_value | 1794.4 | 1794.4 | Pass |
| KPI-STAGE-approved | Shared KPIs / stage funnel | count approved | 4 | 4 | Pass |
| KPI-STAGEV-approved | Shared KPIs / stage funnel | value approved | 1966 | 1966 | Pass |
| KPI-STAGE-cancelled | Shared KPIs / stage funnel | count cancelled | 1 | 1 | Pass |
| KPI-STAGEV-cancelled | Shared KPIs / stage funnel | value cancelled | 944 | 944 | Pass |
| KPI-STAGE-delivered | Shared KPIs / stage funnel | count delivered | 3 | 3 | Pass |
| KPI-STAGEV-delivered | Shared KPIs / stage funnel | value delivered | 11091.18 | 11091.18 | Pass |
| KPI-STAGE-draft | Shared KPIs / stage funnel | count draft | 3 | 3 | Pass |
| KPI-STAGEV-draft | Shared KPIs / stage funnel | value draft | 2242 | 2242 | Pass |
| KPI-STAGE-in_production | Shared KPIs / stage funnel | count in_production | 1 | 1 | Pass |
| KPI-STAGEV-in_production | Shared KPIs / stage funnel | value in_production | 2864 | 2864 | Pass |
| KPI-STAGE-on_hold | Shared KPIs / stage funnel | count on_hold | 1 | 1 | Pass |
| KPI-STAGEV-on_hold | Shared KPIs / stage funnel | value on_hold | 1180 | 1180 | Pass |
| KPI-STAGE-ready_for_dispatch | Shared KPIs / stage funnel | count ready_for_dispatch | 1 | 1 | Pass |
| KPI-STAGEV-ready_for_dispatch | Shared KPIs / stage funnel | value ready_for_dispatch | 3540 | 3540 | Pass |
| OV-DUESALES-C | Overview A1 due sales | total_count | 10 | 10 | Pass |
| OV-DUESALES-V | Overview A1 due sales | total_value | 9550 | 9550 | Pass |
| OV-DUEPO-C | Overview A2 due purchases | total_count | 6 | 6 | Pass |
| OV-DUEPO-V | Overview A2 due purchases | total_value | 8436.6 | 8436.6 | Pass |
| OV-DRAFT-02 | Overview A3 draft ageing | bucket 0-2 days | 1 | 1 | Pass |
| OV-DRAFT-37 | Overview A3 draft ageing | bucket 3-7 days | 2 | 2 | Pass |
| OV-DRAFT-814 | Overview A3 draft ageing | bucket 8-14 days | 0 | 0 | Pass |
| OV-DRAFT-15 | Overview A3 draft ageing | bucket 15+ days | 1 | 1 | Pass |
| OV-DRAFT-TOTAL | Overview A3 draft ageing | orders rows | 4 | 4 | Pass |
| OV-PIPE-ROWS | Overview A3b pipeline | orders count (confirmed filter) | 10 | 10 | Pass |
| OV-HOLD-02 | Overview A3b pipeline | hold 0-2 | 0 | 0 | Pass |
| OV-HOLD-37 | Overview A3b pipeline | hold 3-7 | 0 | 0 | Pass |
| OV-QUEUE-C | Overview A3b pipeline | dispatch queue count | 1 | 1 | Pass |
| SA-MON-2026-09-CONF | Sales A4 monthly | confirmed 2026-09 | 1 | 1 | Pass |
| SA-MON-2026-09-DRAFT | Sales A4 monthly | draft 2026-09 | 0 | 0 | Pass |
| SA-MON-2026-09-OPEN | Sales A4 monthly | open 2026-09 | 0 | 0 | Pass |
| SA-MON-2026-09-FULF | Sales A4 monthly | fulfilled 2026-09 | 1 | 1 | Pass |
| SA-MON-2026-09-CANC | Sales A4 monthly | cancelled 2026-09 | 0 | 0 | Pass |
| SA-MON-2026-09-GT | Sales A4 monthly | grand_total 2026-09 | 590 | 590 | Pass |
| SA-MON-2026-09-SUB | Sales A4 monthly | subtotal 2026-09 | 500 | 500 | Pass |
| SA-MON-2026-09-TAX | Sales A4 monthly | tax 2026-09 | 90 | 90 | Pass |
| SA-MON-2026-09-LINES | Sales A4 monthly | lines 2026-09 | 1 | 1 | Pass |
| SA-MON-2026-09-AVG | Sales A4 monthly | avg 2026-09 | 590 | 590 | Pass |
| SA-MON-2026-09-CONV | Sales A4 monthly | conversion 2026-09 | 100 | 100 | Pass |
| SA-MON-2026-09-CANCR | Sales A4 monthly | cancel rate 2026-09 | 0 | 0 | Pass |
| SA-MON-2026-10-CONF | Sales A4 monthly | confirmed 2026-10 | 2 | 2 | Pass |
| SA-MON-2026-10-DRAFT | Sales A4 monthly | draft 2026-10 | 0 | 0 | Pass |
| SA-MON-2026-10-OPEN | Sales A4 monthly | open 2026-10 | 1 | 1 | Pass |
| SA-MON-2026-10-FULF | Sales A4 monthly | fulfilled 2026-10 | 1 | 1 | Pass |
| SA-MON-2026-10-CANC | Sales A4 monthly | cancelled 2026-10 | 0 | 0 | Pass |
| SA-MON-2026-10-GT | Sales A4 monthly | grand_total 2026-10 | 11498.4 | 11498.4 | Pass |
| SA-MON-2026-10-SUB | Sales A4 monthly | subtotal 2026-10 | 10900 | 10900 | Pass |
| SA-MON-2026-10-TAX | Sales A4 monthly | tax 2026-10 | 718.4 | 718.4 | Pass |
| SA-MON-2026-10-LINES | Sales A4 monthly | lines 2026-10 | 3 | 3 | Pass |
| SA-MON-2026-10-AVG | Sales A4 monthly | avg 2026-10 | 5749.2 | 5749.2 | Pass |
| SA-MON-2026-10-CONV | Sales A4 monthly | conversion 2026-10 | 100 | 100 | Pass |
| SA-MON-2026-10-CANCR | Sales A4 monthly | cancel rate 2026-10 | 0 | 0 | Pass |
| SA-MON-2026-11-CONF | Sales A4 monthly | confirmed 2026-11 | 2 | 2 | Pass |
| SA-MON-2026-11-DRAFT | Sales A4 monthly | draft 2026-11 | 1 | 1 | Pass |
| SA-MON-2026-11-OPEN | Sales A4 monthly | open 2026-11 | 2 | 2 | Pass |
| SA-MON-2026-11-FULF | Sales A4 monthly | fulfilled 2026-11 | 0 | 0 | Pass |
| SA-MON-2026-11-CANC | Sales A4 monthly | cancelled 2026-11 | 0 | 0 | Pass |
| SA-MON-2026-11-GT | Sales A4 monthly | grand_total 2026-11 | 4044 | 4044 | Pass |
| SA-MON-2026-11-SUB | Sales A4 monthly | subtotal 2026-11 | 3500 | 3500 | Pass |
| SA-MON-2026-11-TAX | Sales A4 monthly | tax 2026-11 | 594 | 594 | Pass |
| SA-MON-2026-11-LINES | Sales A4 monthly | lines 2026-11 | 3 | 3 | Pass |
| SA-MON-2026-11-AVG | Sales A4 monthly | avg 2026-11 | 2022 | 2022 | Pass |
| SA-MON-2026-11-CONV | Sales A4 monthly | conversion 2026-11 | 66.7 | 66.7 | Pass |
| SA-MON-2026-11-CANCR | Sales A4 monthly | cancel rate 2026-11 | 0 | 0 | Pass |
| SA-MON-2026-12-CONF | Sales A4 monthly | confirmed 2026-12 | 5 | 5 | Pass |
| SA-MON-2026-12-DRAFT | Sales A4 monthly | draft 2026-12 | 2 | 2 | Pass |
| SA-MON-2026-12-OPEN | Sales A4 monthly | open 2026-12 | 4 | 4 | Pass |
| SA-MON-2026-12-FULF | Sales A4 monthly | fulfilled 2026-12 | 1 | 1 | Pass |
| SA-MON-2026-12-CANC | Sales A4 monthly | cancelled 2026-12 | 1 | 1 | Pass |
| SA-MON-2026-12-GT | Sales A4 monthly | grand_total 2026-12 | 4508.78 | 4508.78 | Pass |
| SA-MON-2026-12-SUB | Sales A4 monthly | subtotal 2026-12 | 3821 | 3821 | Pass |
| SA-MON-2026-12-TAX | Sales A4 monthly | tax 2026-12 | 687.78 | 687.78 | Pass |
| SA-MON-2026-12-LINES | Sales A4 monthly | lines 2026-12 | 6 | 6 | Pass |
| SA-MON-2026-12-AVG | Sales A4 monthly | avg 2026-12 | 901.76 | 901.76 | Pass |
| SA-MON-2026-12-CONV | Sales A4 monthly | conversion 2026-12 | 62.5 | 62.5 | Pass |
| SA-MON-2026-12-CANCR | Sales A4 monthly | cancel rate 2026-12 | 16.7 | 16.7 | Pass |
| SA-MOM-2026-10 | Sales A4 monthly | mom 2026-10 | 1848.9 | 1848.9 | Pass |
| SA-MOM-2026-11 | Sales A4 monthly | mom 2026-11 | -64.8 | -64.8 | Pass |
| SA-MOM-2026-12 | Sales A4 monthly | mom 2026-12 | 11.5 | 11.5 | Pass |
| SA-CUST-1-C | Sales A5 customers | orders cust 1 | 3 | 3 | Pass |
| SA-CUST-1-GT | Sales A5 customers | grand cust 1 | 260.78 | 260.78 | Pass |
| SA-CUST-1-SH | Sales A5 customers | share cust 1 | 1.3 | 1.3 | Pass |
| SA-CUST-8-C | Sales A5 customers | orders cust 8 | 3 | 3 | Pass |
| SA-CUST-8-GT | Sales A5 customers | grand cust 8 | 7584 | 7584 | Pass |
| SA-CUST-8-SH | Sales A5 customers | share cust 8 | 36.7 | 36.7 | Pass |
| SA-CUST-9-C | Sales A5 customers | orders cust 9 | 2 | 2 | Pass |
| SA-CUST-9-GT | Sales A5 customers | grand cust 9 | 11498.4 | 11498.4 | Pass |
| SA-CUST-9-SH | Sales A5 customers | share cust 9 | 55.7 | 55.7 | Pass |
| SA-CUST-11-C | Sales A5 customers | orders cust 11 | 1 | 1 | Pass |
| SA-CUST-11-GT | Sales A5 customers | grand cust 11 | 590 | 590 | Pass |
| SA-CUST-11-SH | Sales A5 customers | share cust 11 | 2.9 | 2.9 | Pass |
| SA-CUST-12-C | Sales A5 customers | orders cust 12 | 1 | 1 | Pass |
| SA-CUST-12-GT | Sales A5 customers | grand cust 12 | 708 | 708 | Pass |
| SA-CUST-12-SH | Sales A5 customers | share cust 12 | 3.4 | 3.4 | Pass |
| SA-TOP5 | Sales A5 customers | top5_share | 100 | 100 | Pass |
| SA-REPEAT | Sales A5 customers | repeat | 3 | 3 | Pass |
| SA-DORMANT | Sales A5 customers | dormant count | 1 | 1 | Pass |
| SA-PROJ-ROWS | Sales A6 projects | rows | 6 | 6 | Pass |
| SA-PROJ-d4dfe0d38ada1ffdd72cdaa569078a61 | Sales A6 projects | grand 1/1 | 259.6 | 259.6 | Pass |
| SA-PROJC-d4dfe0d38ada1ffdd72cdaa569078a61 | Sales A6 projects | orders | 2 | 2 | Pass |
| SA-PROJ-25e1b8b23e681979272c2805cc4d9a46 | Sales A6 projects | grand 3/3 | 1.18 | 1.18 | Pass |
| SA-PROJC-25e1b8b23e681979272c2805cc4d9a46 | Sales A6 projects | orders | 1 | 1 | Pass |
| SA-PROJ-58859926a82cbacb5e7405e6ae817242 | Sales A6 projects | grand CHK-PROJ-1/- | 998.4 | 998.4 | Pass |
| SA-PROJC-58859926a82cbacb5e7405e6ae817242 | Sales A6 projects | orders | 1 | 1 | Pass |
| SA-PROJ-3f6f7b24aacbd8ca6da53754ef2e9ed2 | Sales A6 projects | grand CHK-PROJ-1/CHK-CPO-01 | 2864 | 2864 | Pass |
| SA-PROJC-3f6f7b24aacbd8ca6da53754ef2e9ed2 | Sales A6 projects | orders | 1 | 1 | Pass |
| SA-PROJ-d6c0debcf4d25f1b69f4dab3949dbcd4 | Sales A6 projects | grand CHK-PROJ-2/- | 3540 | 3540 | Pass |
| SA-PROJC-d6c0debcf4d25f1b69f4dab3949dbcd4 | Sales A6 projects | orders | 1 | 1 | Pass |
| SA-PROJ-870b69cba805e430d0b349e90f3665ab | Sales A6 projects | grand CHK-PROJ-2/CHK-CPO-03 | 1180 | 1180 | Pass |
| SA-PROJC-870b69cba805e430d0b349e90f3665ab | Sales A6 projects | orders | 1 | 1 | Pass |
| SA-FULF-manufacturing-L | Sales A7 mix | lines manufacturing | 9 | 9 | Pass |
| SA-FULF-manufacturing-O | Sales A7 mix | orders manufacturing | 8 | 8 | Pass |
| SA-FULF-manufacturing-LT | Sales A7 mix | line_total manufacturing | 17958.78 | 17958.78 | Pass |
| SA-FULF-manufacturing-NET | Sales A7 mix | net manufacturing | 16321 | 16321 | Pass |
| SA-FULF-trading-L | Sales A7 mix | lines trading | 2 | 2 | Pass |
| SA-FULF-trading-O | Sales A7 mix | orders trading | 2 | 2 | Pass |
| SA-FULF-trading-LT | Sales A7 mix | line_total trading | 1684 | 1684 | Pass |
| SA-FULF-trading-NET | Sales A7 mix | net trading | 1450 | 1450 | Pass |
| SA-FULF-outsourcing-L | Sales A7 mix | lines outsourcing | 1 | 1 | Pass |
| SA-FULF-outsourcing-O | Sales A7 mix | orders outsourcing | 1 | 1 | Pass |
| SA-FULF-outsourcing-LT | Sales A7 mix | line_total outsourcing | 614.4 | 614.4 | Pass |
| SA-FULF-outsourcing-NET | Sales A7 mix | net outsourcing | 480 | 480 | Pass |
| SA-FULF-service-L | Sales A7 mix | lines service | 1 | 1 | Pass |
| SA-FULF-service-O | Sales A7 mix | orders service | 1 | 1 | Pass |
| SA-FULF-service-LT | Sales A7 mix | line_total service | 384 | 384 | Pass |
| SA-FULF-service-NET | Sales A7 mix | net service | 300 | 300 | Pass |
| SA-VD-ROWS | Sales A8 valve demand | groups | 5 | 5 | Pass |
| SA-VD-SUM | Sales A8 valve demand | sum | 20641.18 | 20641.18 | Pass |
| SA-TAX-5.00-L | Sales A9 tax | lines 5.00 | 1 | 1 | Pass |
| SA-TAX-5.00-TX | Sales A9 tax | tax 5.00 | 500 | 500 | Pass |
| SA-TAX-5.00-TB | Sales A9 tax | taxable 5.00 | 10000 | 10000 | Pass |
| SA-TAX-12.00-L | Sales A9 tax | lines 12.00 | 1 | 1 | Pass |
| SA-TAX-12.00-TX | Sales A9 tax | tax 12.00 | 54 | 54 | Pass |
| SA-TAX-12.00-TB | Sales A9 tax | taxable 12.00 | 450 | 450 | Pass |
| SA-TAX-18.00-L | Sales A9 tax | lines 18.00 | 9 | 9 | Pass |
| SA-TAX-18.00-TX | Sales A9 tax | tax 18.00 | 1317.78 | 1317.78 | Pass |
| SA-TAX-18.00-TB | Sales A9 tax | taxable 18.00 | 7321 | 7321 | Pass |
| SA-TAX-28.00-L | Sales A9 tax | lines 28.00 | 2 | 2 | Pass |
| SA-TAX-28.00-TX | Sales A9 tax | tax 28.00 | 218.4 | 218.4 | Pass |
| SA-TAX-28.00-TB | Sales A9 tax | taxable 28.00 | 780 | 780 | Pass |
| SA-HIGH | Sales A9 tax | high discount | 1 | 1 | Pass |
| SA-TEAM-1-T | Sales A10 team | total user 1 | 14 | 14 | Pass |
| SA-TEAM-1-C | Sales A10 team | confirmed user 1 | 10 | 10 | Pass |
| PR-MON-2026-11-DRAFT | Procurement A11 monthly | draft 2026-11 | 0 | 0 | Pass |
| PR-MON-2026-11-APPR | Procurement A11 monthly | approved 2026-11 | 2 | 2 | Pass |
| PR-MON-2026-11-GT | Procurement A11 monthly | grand 2026-11 | 2914.6 | 2914.6 | Pass |
| PR-MON-2026-11-SUB | Procurement A11 monthly | subtotal 2026-11 | 2500 | 2500 | Pass |
| PR-MON-2026-11-AVG | Procurement A11 monthly | avg po 2026-11 | 1457.3 | 1457.3 | Pass |
| PR-MON-2026-11-LINES | Procurement A11 monthly | lines 2026-11 | 3 | 3 | Pass |
| PR-MON-2026-12-DRAFT | Procurement A11 monthly | draft 2026-12 | 1 | 1 | Pass |
| PR-MON-2026-12-APPR | Procurement A11 monthly | approved 2026-12 | 3 | 3 | Pass |
| PR-MON-2026-12-GT | Procurement A11 monthly | grand 2026-12 | 5522 | 5522 | Pass |
| PR-MON-2026-12-SUB | Procurement A11 monthly | subtotal 2026-12 | 5000 | 5000 | Pass |
| PR-MON-2026-12-AVG | Procurement A11 monthly | avg po 2026-12 | 1840.67 | 1840.67 | Pass |
| PR-MON-2026-12-LINES | Procurement A11 monthly | lines 2026-12 | 3 | 3 | Pass |
| PR-SUP-1-C | Procurement A12 suppliers | po_count sup 1 | 1 | 1 | Pass |
| PR-SUP-1-GT | Procurement A12 suppliers | grand sup 1 | 1062 | 1062 | Pass |
| PR-SUP-1-SH | Procurement A12 suppliers | share sup 1 | 12.6 | 12.6 | Pass |
| PR-SUP-1-MIN | Procurement A12 suppliers | min lead sup 1 | 10 | 10 | Pass |
| PR-SUP-1-AVG | Procurement A12 suppliers | avg lead sup 1 | 10 | 10 | Pass |
| PR-SUP-1-MAX | Procurement A12 suppliers | max lead sup 1 | 10 | 10 | Pass |
| PR-SUP-8-C | Procurement A12 suppliers | po_count sup 8 | 2 | 2 | Pass |
| PR-SUP-8-GT | Procurement A12 suppliers | grand sup 8 | 3540 | 3540 | Pass |
| PR-SUP-8-SH | Procurement A12 suppliers | share sup 8 | 42 | 42 | Pass |
| PR-SUP-8-MIN | Procurement A12 suppliers | min lead sup 8 | 9 | 9 | Pass |
| PR-SUP-8-AVG | Procurement A12 suppliers | avg lead sup 8 | 9.5 | 9.5 | Pass |
| PR-SUP-8-MAX | Procurement A12 suppliers | max lead sup 8 | 10 | 10 | Pass |
| PR-SUP-9-C | Procurement A12 suppliers | po_count sup 9 | 1 | 1 | Pass |
| PR-SUP-9-GT | Procurement A12 suppliers | grand sup 9 | 2100 | 2100 | Pass |
| PR-SUP-9-SH | Procurement A12 suppliers | share sup 9 | 24.9 | 24.9 | Pass |
| PR-SUP-10-C | Procurement A12 suppliers | po_count sup 10 | 1 | 1 | Pass |
| PR-SUP-10-GT | Procurement A12 suppliers | grand sup 10 | 1734.6 | 1734.6 | Pass |
| PR-SUP-10-SH | Procurement A12 suppliers | share sup 10 | 20.6 | 20.6 | Pass |
| PR-SUP-10-MIN | Procurement A12 suppliers | min lead sup 10 | 17 | 17 | Pass |
| PR-SUP-10-AVG | Procurement A12 suppliers | avg lead sup 10 | 17 | 17 | Pass |
| PR-SUP-10-MAX | Procurement A12 suppliers | max lead sup 10 | 17 | 17 | Pass |
| PR-SM-ROWS | Procurement A13 supply mix | rows | 4 | 4 | Pass |
| PR-SM-80c1ee830653ba28f92784395f2e21bf-L | Procurement A13 supply mix | lines job_work/valve | 1 | 1 | Pass |
| PR-SM-80c1ee830653ba28f92784395f2e21bf-LT | Procurement A13 supply mix | total job_work/valve | 1062 | 1062 | Pass |
| PR-SM-cc1599494450b15c37e42b1a2c49d79d-L | Procurement A13 supply mix | lines outsourcing/service | 1 | 1 | Pass |
| PR-SM-cc1599494450b15c37e42b1a2c49d79d-LT | Procurement A13 supply mix | total outsourcing/service | 2360 | 2360 | Pass |
| PR-SM-ab4887b8b1057c89c757dc6475639bb9-L | Procurement A13 supply mix | lines purchase/material | 3 | 3 | Pass |
| PR-SM-ab4887b8b1057c89c757dc6475639bb9-LT | Procurement A13 supply mix | total purchase/material | 2914.6 | 2914.6 | Pass |
| PR-SM-555e7cfed0ad026decfbe951dcb94cd7-L | Procurement A13 supply mix | lines service/custom | 1 | 1 | Pass |
| PR-SM-555e7cfed0ad026decfbe951dcb94cd7-LT | Procurement A13 supply mix | total service/custom | 2100 | 2100 | Pass |
| PR-MV-ROWS | Procurement A14 material/valve | rows | 3 | 3 | Pass |
| PR-MV-9a8730de07a55618bba2e295e824e6f9-Q | Procurement A14 material/valve | qty material:1:Kg | 150 | 150 | Pass |
| PR-MV-9a8730de07a55618bba2e295e824e6f9-MIN | Procurement A14 material/valve | min price material:1:Kg | 10 | 10 | Pass |
| PR-MV-9a8730de07a55618bba2e295e824e6f9-AVG | Procurement A14 material/valve | avg price material:1:Kg | 11 | 11 | Pass |
| PR-MV-f0a5ffdefcdf363bb0c5315cbe7fe8fc-Q | Procurement A14 material/valve | qty material:14:Kg | 10 | 10 | Pass |
| PR-MV-f0a5ffdefcdf363bb0c5315cbe7fe8fc-MIN | Procurement A14 material/valve | min price material:14:Kg | 100 | 100 | Pass |
| PR-MV-f0a5ffdefcdf363bb0c5315cbe7fe8fc-AVG | Procurement A14 material/valve | avg price material:14:Kg | 100 | 100 | Pass |
| PR-MV-fba4962c83be306fdbb45423eb077dad-Q | Procurement A14 material/valve | qty valve:2:1:Nos | 1 | 1 | Pass |
| PR-MV-fba4962c83be306fdbb45423eb077dad-MIN | Procurement A14 material/valve | min price valve:2:1:Nos | 900 | 900 | Pass |
| PR-MV-fba4962c83be306fdbb45423eb077dad-AVG | Procurement A14 material/valve | avg price valve:2:1:Nos | 900 | 900 | Pass |
| PR-TAX-5.00-L | Procurement tax register | lines 5.00 | 1 | 1 | Pass |
| PR-TAX-5.00-TX | Procurement tax register | tax 5.00 | 100 | 100 | Pass |
| PR-TAX-18.00-L | Procurement tax register | lines 18.00 | 5 | 5 | Pass |
| PR-TAX-18.00-TX | Procurement tax register | tax 18.00 | 966.6 | 966.6 | Pass |
| PR-TEAM-1-T | Procurement team | total user 1 | 6 | 6 | Pass |
| PR-TEAM-1-V | Procurement team | approved value user 1 | 8436.6 | 8436.6 | Pass |
| CO-LINK-ROWS | Cross-order A15 linked margins | rows | 2 | 2 | Pass |
| CO-MAR-CHK-SO-01 | Cross-order A15 linked margins | margin CHK-SO-01 | 0 | 0 | Pass |
| CO-MARP-CHK-SO-01 | Cross-order A15 linked margins | margin % CHK-SO-01 | 0 | 0 | Pass |
| CO-SCH-CHK-SO-01 | Cross-order A15 linked margins | schedule CHK-SO-01 | Late risk (purchase after customer date) | Late risk (purchase after customer date) | Pass |
| CO-MAR-CHK-SO-09 | Cross-order A15 linked margins | margin CHK-SO-09 | 1000 | 1000 | Pass |
| CO-MARP-CHK-SO-09 | Cross-order A15 linked margins | margin % CHK-SO-09 | 33.3 | 33.3 | Pass |
| CO-SCH-CHK-SO-09 | Cross-order A15 linked margins | schedule CHK-SO-09 | Late risk (purchase after customer date) | Late risk (purchase after customer date) | Pass |
| CO-UNC-ROWS | Cross-order A16 uncovered | rows | 2 | 2 | Pass |
| CO-UNC-16-L | Cross-order A16 uncovered | lines so 16 | 1 | 1 | Pass |
| CO-UNC-16-V | Cross-order A16 uncovered | value so 16 | 614.4 | 614.4 | Pass |
| CO-UNC-17-L | Cross-order A16 uncovered | lines so 17 | 1 | 1 | Pass |
| CO-UNC-17-V | Cross-order A16 uncovered | value so 17 | 1180 | 1180 | Pass |
| CO-PART-ROWS | Cross-order A17 partners | rows | 6 | 6 | Pass |
| CO-PART-10-SO | Cross-order A17 partners | so_count 10 | 0 | 0 | Pass |
| CO-PART-10-PO | Cross-order A17 partners | po_count 10 | 1 | 1 | Pass |
| CO-PART-10-NET | Cross-order A17 partners | net 10 | -1734.6 | -1734.6 | Pass |
| CO-PART-10-DUAL | Cross-order A17 partners | dual 10 | false | false | Pass |
| CO-PART-11-SO | Cross-order A17 partners | so_count 11 | 1 | 1 | Pass |
| CO-PART-11-PO | Cross-order A17 partners | po_count 11 | 0 | 0 | Pass |
| CO-PART-11-NET | Cross-order A17 partners | net 11 | 590 | 590 | Pass |
| CO-PART-11-DUAL | Cross-order A17 partners | dual 11 | false | false | Pass |
| CO-PART-8-SO | Cross-order A17 partners | so_count 8 | 3 | 3 | Pass |
| CO-PART-8-PO | Cross-order A17 partners | po_count 8 | 2 | 2 | Pass |
| CO-PART-8-NET | Cross-order A17 partners | net 8 | 4044 | 4044 | Pass |
| CO-PART-8-DUAL | Cross-order A17 partners | dual 8 | true | true | Pass |
| CO-PART-12-SO | Cross-order A17 partners | so_count 12 | 1 | 1 | Pass |
| CO-PART-12-PO | Cross-order A17 partners | po_count 12 | 0 | 0 | Pass |
| CO-PART-12-NET | Cross-order A17 partners | net 12 | 708 | 708 | Pass |
| CO-PART-12-DUAL | Cross-order A17 partners | dual 12 | false | false | Pass |
| CO-PART-9-SO | Cross-order A17 partners | so_count 9 | 2 | 2 | Pass |
| CO-PART-9-PO | Cross-order A17 partners | po_count 9 | 1 | 1 | Pass |
| CO-PART-9-NET | Cross-order A17 partners | net 9 | 9398.4 | 9398.4 | Pass |
| CO-PART-9-DUAL | Cross-order A17 partners | dual 9 | true | true | Pass |
| CO-PART-1-SO | Cross-order A17 partners | so_count 1 | 3 | 3 | Pass |
| CO-PART-1-PO | Cross-order A17 partners | po_count 1 | 1 | 1 | Pass |
| CO-PART-1-NET | Cross-order A17 partners | net 1 | -801.22 | -801.22 | Pass |
| CO-PART-1-DUAL | Cross-order A17 partners | dual 1 | true | true | Pass |
| CO-DS-GROUPS | Cross-order A18 datasheets | model groups | 2 | 2 | Pass |
| CO-DS-TOTAL | Cross-order A18 datasheets | total generated | 21 | 21 | Pass |
| CO-DS-1-C | Cross-order A18 datasheets | count model 1 | 1 | 1 | Pass |
| CO-DS-2-C | Cross-order A18 datasheets | count model 2 | 20 | 20 | Pass |
| F1-OPEN-CUSTSUM | Filters so_status=open_confirmed | customer grand sum | 9550 | 9550 | Pass |
| F2-CUST-COUNT | Filters customer=CHK-DUAL | orders | 3 | 3 | Pass |
| F2-CUST-GT | Filters customer=CHK-DUAL | grand | 7584 | 7584 | Pass |
| F3-PROJ-COUNT | Filters project=CHK-PROJ-1 | orders | 2 | 2 | Pass |
| F3-PROJ-GT | Filters project=CHK-PROJ-1 | grand | 3862.4 | 3862.4 | Pass |
| F4-FULF-TRADING | Filters fulfilment=trading | trading lines | 2 | 2 | Pass |
| F4-FULF-MFG0 | Filters fulfilment=trading | mfg lines zero | 0 | 0 | Pass |
| F5-DATE-GT | Filters date_from=-10d | monthly grand | 4508.78 | 4508.78 | Pass |
| F6-BASIS-GT | Filters date_basis=delivery_date | customer grand | 4249.18 | 4249.18 | Pass |
| F7-POALL-SUP | Filters po_status=all | supplier grand | 9616.6 | 9616.6 | Pass |
| F8-SUP-LINES | Filters supply=purchase | supplyMix lines | 3 | 3 | Pass |
| F9-VALVE-DS | Filters valve_model=2 | ds groups | 1 | 1 | Pass |
| F9-VALVE-DSC | Filters valve_model=2 | ds count m2 | 20 | 20 | Pass |
| CSV-DUE-SALES | CSV exports | due-sales rows | 10 | 10 | Pass |
| CSVW-DUE-SALES | CSV exports | due-sales widths | [15] | [15] | Pass |
| CSV-DUE-PURCHASES | CSV exports | due-purchases rows | 6 | 6 | Pass |
| CSVW-DUE-PURCHASES | CSV exports | due-purchases widths | [13] | [13] | Pass |
| CSV-DRAFT-AGING | CSV exports | draft-aging rows | 4 | 4 | Pass |
| CSVW-DRAFT-AGING | CSV exports | draft-aging widths | [10] | [10] | Pass |
| CSV-EXECUTION-PIPELINE | CSV exports | execution-pipeline rows | 10 | 10 | Pass |
| CSVW-EXECUTION-PIPELINE | CSV exports | execution-pipeline widths | [11] | [11] | Pass |
| CSV-SALES-SUMMARY | CSV exports | sales-summary rows | 4 | 4 | Pass |
| CSVW-SALES-SUMMARY | CSV exports | sales-summary widths | [14] | [14] | Pass |
| CSV-CUSTOMERS | CSV exports | customers rows | 5 | 5 | Pass |
| CSVW-CUSTOMERS | CSV exports | customers widths | [12] | [12] | Pass |
| CSV-PROJECTS | CSV exports | projects rows | 6 | 6 | Pass |
| CSVW-PROJECTS | CSV exports | projects widths | [9] | [9] | Pass |
| CSV-FULFILMENT-MIX | CSV exports | fulfilment-mix rows | 4 | 4 | Pass |
| CSVW-FULFILMENT-MIX | CSV exports | fulfilment-mix widths | [7] | [7] | Pass |
| CSV-VALVE-DEMAND | CSV exports | valve-demand rows | 5 | 5 | Pass |
| CSVW-VALVE-DEMAND | CSV exports | valve-demand widths | [12] | [12] | Pass |
| CSV-SALES-TAX-REGISTER | CSV exports | sales-tax-register rows | 4 | 4 | Pass |
| CSVW-SALES-TAX-REGISTER | CSV exports | sales-tax-register widths | [6] | [6] | Pass |
| CSV-SALES-TEAM | CSV exports | sales-team rows | 1 | 1 | Pass |
| CSVW-SALES-TEAM | CSV exports | sales-team widths | [6] | [6] | Pass |
| CSV-PROCUREMENT-SUMMARY | CSV exports | procurement-summary rows | 2 | 2 | Pass |
| CSVW-PROCUREMENT-SUMMARY | CSV exports | procurement-summary widths | [9] | [9] | Pass |
| CSV-SUPPLIERS | CSV exports | suppliers rows | 4 | 4 | Pass |
| CSVW-SUPPLIERS | CSV exports | suppliers widths | [13] | [13] | Pass |
| CSV-SUPPLY-MIX | CSV exports | supply-mix rows | 4 | 4 | Pass |
| CSVW-SUPPLY-MIX | CSV exports | supply-mix widths | [6] | [6] | Pass |
| CSV-MATERIAL-DEMAND | CSV exports | material-demand rows | 3 | 3 | Pass |
| CSVW-MATERIAL-DEMAND | CSV exports | material-demand widths | [11] | [11] | Pass |
| CSV-PURCHASE-TAX-REGISTER | CSV exports | purchase-tax-register rows | 2 | 2 | Pass |
| CSVW-PURCHASE-TAX-REGISTER | CSV exports | purchase-tax-register widths | [6] | [6] | Pass |
| CSV-PROCUREMENT-TEAM | CSV exports | procurement-team rows | 1 | 1 | Pass |
| CSVW-PROCUREMENT-TEAM | CSV exports | procurement-team widths | [5] | [5] | Pass |
| CSV-SO-PO-MARGIN | CSV exports | so-po-margin rows | 2 | 2 | Pass |
| CSVW-SO-PO-MARGIN | CSV exports | so-po-margin widths | [13] | [13] | Pass |
| CSV-UNCOVERED-SO | CSV exports | uncovered-so rows | 2 | 2 | Pass |
| CSVW-UNCOVERED-SO | CSV exports | uncovered-so widths | [8] | [8] | Pass |
| CSV-PARTNER-LEDGER | CSV exports | partner-ledger rows | 6 | 6 | Pass |
| CSVW-PARTNER-LEDGER | CSV exports | partner-ledger widths | [8] | [8] | Pass |
| CSV-DATASHEET-CONVERSION | CSV exports | datasheet-conversion rows | 2 | 2 | Pass |
| CSVW-DATASHEET-CONVERSION | CSV exports | datasheet-conversion widths | [5] | [5] | Pass |
| CSV-FILT-CUST | CSV exports | customers filtered rows | 1 | 1 | Pass |
| HTML-OVERVIEW-0 | Rendered pages | overview contains 20,641.18 | true | true | Pass |
| HTML-OVERVIEW-1 | Rendered pages | overview contains 1,794.40 | true | true | Pass |
| HTML-SALES-0 | Rendered pages | sales contains 20,641.18 | true | true | Pass |
| HTML-SALES-1 | Rendered pages | sales contains CHK Dual Traders | true | true | Pass |
| HTML-SALES-2 | Rendered pages | sales contains CHK-PROJ-1 | true | true | Pass |
| HTML-PROCUREMENT-0 | Rendered pages | procurement contains 8,436.60 | true | true | Pass |
| HTML-PROCUREMENT-1 | Rendered pages | procurement contains CHK Dual Traders | true | true | Pass |
| HTML-CROSS-ORDER-0 | Rendered pages | cross-order contains CHK-SO-01 | true | true | Pass |
| HTML-CROSS-ORDER-1 | Rendered pages | cross-order contains CHK-SO-02 | true | true | Pass |

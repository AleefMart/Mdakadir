# S0 — Source and Database Audit Findings

## Status

This is a **preliminary read-only inventory**, not a full security, runtime or schema certification. Findings are limited to files and metadata inspected from the GitHub branch and uploaded reference package. Re-run against a pinned commit before implementation.

## A. Foundation source snapshot

| Item | Observed |
|---|---|
| Repository | `AleefMart/admin` |
| Branch | `mostofa-Adnan` |
| Commit | `abe4331f903257eac668cb3d3e2689b39fe8cd4e` |
| Commit date | 1 Dec 2026, 23:20:20 UTC |
| Framework constraints | Laravel `^12.0`; PHP `^8.2` |
| Tracked paths | 4,972 |
| Migration files | 259 |
| Model files | 242 |
| Controller files | 260 |
| Service files | 34 |
| Test files | 4 |

Counts are simple path counts and should not be interpreted as lines of code or feature completeness.

## B. Database dump

| Item | Observed |
|---|---|
| Path | `alefmart_database.sql` |
| Size | 12,327,611 bytes |
| Header database name | `vsoftitc_alefmart` |
| Generation date | 17 Nov 2026, 20:54 |
| Server header | MariaDB 10.6.28 |
| PHP header | 8.4.27 |

**Blocking audit question:** SQL dump is earlier than the source commit. Need compute table/column/index/constraint differences between dump and all 259 migrations. Never run the SQL against live or assume exact production parity.

## C. Existing feature inventory

| Area | Evidence in source tree | Preliminary action |
|---|---|---|
| Country/currency | country/store/item/order currency migrations; exchange history, pricing rules, preferences and currency services | Preserve; audit conversion correctness and country scope |
| Inventory | Warehouse, WarehouseStock, StockMovement, StockTransfer, StockAdjustment, ProductBatch, InventoryAlert | Preserve and isolate behind Inventory Engine contract |
| Purchasing | Purchase, PurchaseOrder, GRN, SupplierPayment and PurchaseReturn flows | Preserve and complete test matrix |
| Accounting | Chart of Accounts, store accounts, journal, journal entries, accounting services | Preserve; reconcile and test balanced posting |
| Wallet/points | wallet, loyalty, currency wallet, store coin/point transactions | Treat as legacy data sources; map to distinct AleefShop ledgers |
| Subscription | plans, store subscriptions, subscription transactions and billing/refund history | Preserve lifecycle; verify provider settlement mapping |
| Affiliate | affiliate links/tracking and order detail metadata | Map to ordinary referral/affiliate program; separate from ProFlow grade bonus |
| B2B | B2B market migration | Preserve and map into B2B ERP access policy |
| Restaurant | restaurant order/menu/POS migrations | Preserve as Restaurant ERP capability |
| POS | smart POS register and POS workflow migrations/views | Audit all three modes; no online/offline stock double-posting |
| Feature/module controls | modules, module zones, module middleware and controllers | Refactor by contracts only after dependency analysis |

## D. Specific source observations requiring detailed review

1. `InventoryService::stockRow` bootstraps a warehouse stock row from legacy product/variant stock when no warehouse stock exists. Review concurrency, multi-warehouse bootstrap rules, migration of aggregate stock, and the default warehouse behavior before changing it.
2. `InventoryService::move` locks the warehouse and stock row, applies signed movements, validates negative stock unless allowed, updates cost average and records movement. Verify unique constraints and full transaction boundaries.
3. `AccountingJournalService::post` rejects unbalanced journal lines and deduplicates by source type/event/id patterns. Review currency support, idempotency keys, reversal handling and race behavior.
4. `ReleaseOrderPointNextSevenDays` checks delivered + paid state before releasing multiple reward/point-related calculations. Map each calculation to AleefShop point asset types and test refunds, partial payments, cancellation, chargeback, duplicate job execution and country policy.
5. `TRANSACTION_REPORT_CURRENCY_FIX.md` documents row-level conversion for day-wise report but explicitly notes summary cards still require controller-level conversion. Test all report cards, exports and mixed-currency aggregation.
6. `database/migrations/2026_12_02_000001_add_stock_transfer_receipt_details.php` adds requester/shipper/receiver metadata, receipt note and received quantity. Validate branch migration ordering and dump parity.

These are review targets, not confirmed defects.

## E. Test coverage concern

Only four files exist under `tests/` in the observed tree, including ExampleTest scaffolding. There may be external/manual tests not tracked here; nevertheless, no broad automated regression suite was visible. Add tests per critical domain before refactor:
- Order, refund, cancel and payment state.
- Inventory movement, reservation, transfer dispatch/receive, return and expiry.
- Accounting journal balance, duplicate source and reversal.
- Currency rate snapshot and mixed-currency report.
- Wallet/points idempotency, hold, release, reversal and redemption.
- Tenant/store/country authorization boundaries.
- API contract and mobile compatibility.

## F. Audit tasks still open

- [ ] Retrieve complete table names and parse every CREATE TABLE from SQL dump.
- [ ] Compare SQL schema with all 259 migrations in timestamp order.
- [ ] Inspect migration repository status from an anonymized production snapshot if supplied.
- [ ] Inspect all foreign keys, unique keys, indexes, collations and decimal precision.
- [ ] Map model relationships, global scopes and store/tenant scoping.
- [ ] Enumerate API routes and auth middleware for v1/v2/customer/rider/vendor/store/admin.
- [ ] Trace order create → payment intent → provider callback → verified settlement → delivered → refund.
- [ ] Trace wallet, point, commission, subscription and payout calculations.
- [ ] Trace POS online, manual voucher and offline-first synchronization.
- [ ] Run composer validation, static analysis, PHPUnit and database migration tests in a safe environment.
- [ ] Verify no secrets, live credentials, personal data or production dumps are copied into the target workspace.

## G. S0 exit criteria

S0 is complete only when:
- schema/code parity report is produced,
- domain ownership and compatibility map is approved,
- critical financial/inventory flows have sequence diagrams and tests,
- risk register and migration plan exist,
- staging build is reproducible,
- no unresolved high-risk data loss or duplicate-posting issue remains.

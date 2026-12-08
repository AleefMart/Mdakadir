# Foundation Baseline and Source Authority

## 1. Selected repositories

| Role | Repository | Branch / artifact | Rule |
|---|---|---|---|
| Main foundation | [AleefMart/admin](https://github.com/AleefMart/admin) | `mostofa-Adnan` | Preserve existing working behavior; read and trace before modifying |
| AleefShop target workspace | [AleefMart/Mdakadir](https://github.com/AleefMart/Mdakadir) | `aleefshop-development` | New project work is built here |
| Feature reference | 6amMart V4.3 package supplied in this conversation | ZIP package | Select useful features/workflows only |

## 2. Foundation snapshot observed

Repository metadata and source tree were read from the selected branch.

- Repository: `AleefMart/admin`
- Branch: `mostofa-Adnan`
- Observed commit: `abe4331f903257eac668cb3d3e2689b39fe8cd4e`
- Commit timestamp: 1 December 2026, 23:20:20 UTC
- Composer declares `laravel/framework ^12.0`, `php ^8.2`
- Tree at the observed commit contained 4,972 tracked paths.
- Observed counts: 259 migration files, 242 model files, 260 controller files, 34 service files and 4 test files. These are tree counts, not a quality or runtime certification.

## 3. SQL artifact observed

Root file: `alefmart_database.sql`

- File size reported by GitHub: 12,327,611 bytes.
- Dump header identifies database `vsoftitc_alefmart`.
- Dump generation time in header: 17 November 2026, 20:54.
- Server identified in dump: MariaDB 10.6.28.
- PHP version identified in dump header: 8.4.27.

**Important version mismatch:** the observed source commit is 1 December 2026, while the SQL dump header says 17 November 2026. Do not assume the dump represents every migration or code change in the 1 December source. S0 must compare all dump tables/columns/indexes with the complete migration history and runtime queries.

## 4. Existing capabilities identified in the source tree

### Multi-country and currency
- Country fields on stores and customer addresses.
- Currency metadata on countries, stores, items, orders and payments.
- Currency exchange history, pricing rules and user currency wallets/preferences.
- Services include `CurrencyConversionService`, `CurrencyService` and `LocationCurrencyService`.

### Inventory and warehouse
- Warehouse, WarehouseStock, StockMovement, StockTransfer, StockAdjustment.
- ProductBatch and InventoryAlert.
- Purchase, PurchaseOrder, PurchaseItem, PurchaseOrderItem, PurchaseReturn and PurchaseReturnItem.
- GRN controller/service/views and opening stock import.
- InventoryService and StockService.
- A 2 December 2026 migration adds stock transfer receipt details, including received quantity and receiving metadata.

### Store accounting
- Store accounts, account transactions, journal and journal entries.
- ChartOfAccountsService, AccountingJournalService, AccountingRebuildService and AccountingEventBridge.
- Double-entry accounting migrations and schema reconciliation migrations.

### Wallet, points and subscriptions
- WalletTransaction, LoyaltyPointTransaction, WalletPayment, WalletBonus.
- Currency wallet and transaction models.
- Store point wallet/configuration and point redemption settings.
- Subscription packages, store subscriptions, subscription transactions and billing/refund history.
- Seven-day order point release job exists; its full eligibility/reversal logic needs testing and comparison with AleefShop's locked reward policy.

### Commerce and business capabilities
- Existing multi-module and zone module controls.
- B2B market schema migration.
- Restaurant order and menu workflow upgrades.
- POS, GRN, purchase, stock transfer, supplier payment and store accounting workflows.
- Affiliate link/tracking and affiliate-related fields.

## 5. Source handling rules

1. Treat the foundation repository as read-only until an approved development change is ready.
2. Do not bulk-copy current foundation code into this repository without a transfer plan, dependency review, secrets scan, file inventory and reproducible build.
3. Keep a source-to-target traceability map for every reused controller, model, migration, route and view.
4. Preserve existing database names and identifiers unless an explicit compatibility layer/migration is approved.
5. New AleefShop tables should use additive, namespaced conventions and explicit ownership.
6. Keep the legacy SQL dump as a schema/reference artifact; do not seed its production data into a development environment.
7. Verify the actual repository commit and SQL file hash again before each source transfer or migration release.

## 6. Foundation decision

The foundation stays recognizable and stable. AleefShop is an additive evolution: preserve what works, isolate cross-cutting engines, extend only where needed, and remove/retire a legacy feature only after dependency, usage, data migration and regression analysis.

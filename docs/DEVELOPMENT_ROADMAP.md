# AleefShop Module-by-Module Development Roadmap

## Delivery model

Build one capability at a time from the stable Laravel foundation. Work proceeds in a new development branch and is merged through review. Each sprint ends with a tested, mergeable package and a decision record. Do not start a later financial or ERP capability while its shared ownership/contract is still unresolved.

## S0 — Foundation audit and source alignment

**Deliverables**
- Pinned source inventory and dependency review.
- Full SQL/migration schema diff.
- Route, middleware, permission and tenant-scope map.
- Order/payment/refund state map.
- Inventory/POS/accounting sequence diagrams.
- Wallet/points/subscription/reward source mapping.
- 6amMart KEEP/ADAPT/BUILD/MERGE/REJECT matrix.
- Risk register, staging instructions and rollback approach.

**Exit:** no unresolved critical ambiguity in source data ownership, payment settlement or inventory movement.

## S1 — Platform Core Foundation

- Identity and actor model compatibility.
- Country/region/zone master and tenant/store/branch context.
- Role/permission matrix and resource policy tests.
- Module and feature registry with country/zone/tenant availability.
- Audit/security event baseline.
- Localization, timezone and currency context.
- Admin configuration boundaries.

**Exit:** tenant isolation, country scope and permissions verified by tests.

## S2 — Integration Foundation

- Versioned API contract conventions.
- Domain event envelope and schema registry.
- Transactional outbox and consumer inbox.
- Idempotency service and retry/dead-letter behavior.
- Module adapter interfaces and compatibility tests.
- Observability and queue health.

**Exit:** sample add-on can subscribe to event and be disabled without affecting checkout/order core.

## S3 — Item Identity, Inventory and Warehouse

- Item Identity & Coding Engine: item master mapping, SKU, barcode, variants.
- Warehouse and location hierarchy.
- Stock movement ledger and balance projection.
- Reservations, negative-stock policy and concurrency safety.
- Purchase, supplier, PO and GRN adapters.
- Stock transfer dispatch/receive and discrepancy.
- Batch, expiry, damaged/scrap and recall controls.
- Three POS modes and offline synchronization design.
- Excel import/export with validation and dry-run.

**Exit:** stock equation reconciles; duplicate sales/imports cannot double-post; transfer and receipt are auditable.

## S4 — Financial Engines

- Money account and immutable ledger abstraction.
- Double-entry journal adapters and currency-specific balancing.
- Points ledger separated by asset type.
- FX rate snapshots and conversion rules.
- Reward rule lifecycle, maker-checker and country overrides.
- Commission source/eligibility and beneficiary snapshots.
- Hold/release/reversal.
- Payout batching, provider settlement and reconciliation.
- Legacy country-wise shadow calculation and cutover plan.

**Exit:** zero unexplained ledger mismatch, duplicate credit or unauthorized approval in staging; finance sign-off before production payout.

## S5 — Rank and ProFlow

- Rank ladder and role entitlements.
- Progression qualification evidence.
- ProFlow points and qualification assets separate from cash/points.
- Grade 1–10 eligibility snapshots.
- Daily-shopping-based eligible commission; no recruitment-only trigger.
- Rank promotion and rule-version audit.

**Exit:** repeat calculation is deterministic, no grade shifting, no duplicate beneficiary, clear unallocated amount handling.

## S6 — Grocery ERP pilot

- Store/branch/warehouse setup.
- Product intake, supplier, purchase order, GRN.
- Stock batches, expiry, adjustment and transfer.
- POS Cloud, Manual Voucher and Offline-First Local mode.
- Cash drawer and payment account integration.
- Sales, returns, purchase returns and stock reports.
- Bangladesh and UAE pilot configuration with separate currency/tax rules.

**Exit:** end-to-end purchase-to-stock-to-sale-to-return and accounting reconciliation passes.

## S7 — Further ERP packs

Recommended sequence after shared engines are stable:
1. Restaurant/Food.
2. Pharmacy.
3. Fish/Seafood & Marination.
4. Meat & Marination.
5. Vegetables/Fruits.
6. Ecommerce Shopping.
7. Parcel/Courier and Delivery Rider.
8. Personal Shopper and Passenger Rider.
9. B2B.
10. Car Rental and Service Provider.
11. Appointment and Booking.
12. Buy & Sell and Auction.
13. Digital Products, Library/Book Shop and Pre-order.

Each pack uses the shared identity, catalog, payment, inventory (where applicable), delivery, subscription, permission and reporting contracts.

## S8 — Social, Creator and Growth add-ons

- AleefShop Social feeds and content moderation.
- Reels, Stories, Live Shopping.
- AleefMate Messenger and collaboration.
- Creator Studio.
- Campaign/offer/coupon and subscription promotion.
- Group Buy, Prize Draw, Lucky Draw, Scratch Card, Spin & Win.
- Explore & Win, ranking and reward integration.

Social activity may generate an eligible reward event only through approved policy and audited ledger services. It must never credit balances from client UI.

## S9 — Global rollout and hardening

- Country master and local configuration validation.
- Currency/FX and tax evidence.
- Localization and timezone tests.
- Rate/load/soak tests on production-like hardware/data.
- Backup restore, disaster recovery, rollback and runbooks.
- Monitoring, fraud controls, data retention and support operations.

## Definition of done for every sprint

1. Executable backend source and migrations.
2. API contracts and authorization.
3. Admin/web/mobile impact list and completed integration where in scope.
4. Unit, feature, contract and regression tests.
5. Migration up/down or documented irreversible migration procedure.
6. Performance/query evidence for changed hot paths.
7. Security and tenant-isolation checks.
8. Audit/logging evidence.
9. Release notes, compatibility matrix and rollback steps.
10. Mergeable ZIP and Git branch/PR.

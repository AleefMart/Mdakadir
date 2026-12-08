# Database ERD and Data Dictionary — Design Baseline

## Status and source distinction

This document separates **observed legacy tables/models** from **proposed AleefShop entities**. It is not yet the final physical ERD. The exact SQL dump needs a full parse and migration parity check before table/column decisions are frozen.

Legacy evidence includes: `accounts`, `wallet_transactions`, `loyalty_point_transactions`, `user_currency_wallets`, `currency_wallet_transactions`, `warehouses`, `warehouse_stocks`, `stock_movements`, `stock_transfers`, `stock_adjustments`, `product_batches`, `inventory_alerts`, `purchases`, `purchase_orders`, `purchase_returns`, `store_journals`, `store_journal_entries`, `subscription_packages`, `store_subscriptions`, `subscription_transactions`, `affiliate_links`, `affiliate_trackings`. Confirm every name and shape against SQL and migrations before mapping.

## 1. Logical ERD — Platform and commerce

```mermaid
erDiagram
  COUNTRIES ||--o{ TENANTS : scopes
  COUNTRIES ||--o{ ZONES : configures
  TENANTS ||--o{ STORES : owns
  STORES ||--o{ BRANCHES : contains
  BRANCHES ||--o{ WAREHOUSES : operates
  USERS ||--o{ MEMBERSHIPS : has
  TENANTS ||--o{ MEMBERSHIPS : grants
  USERS ||--o{ ORDERS : places
  STORES ||--o{ ORDERS : fulfills
  ORDERS ||--|{ ORDER_LINES : contains
  ORDERS ||--o{ PAYMENT_ATTEMPTS : pays
  PAYMENT_ATTEMPTS ||--o{ PAYMENT_SETTLEMENTS : settles
  PRODUCTS ||--o{ PRODUCT_VARIANTS : has
  PRODUCTS ||--o{ INVENTORY_BALANCES : stocked
  WAREHOUSES ||--o{ INVENTORY_BALANCES : stores
  PRODUCTS ||--o{ INVENTORY_MOVEMENTS : moves
  WAREHOUSES ||--o{ INVENTORY_MOVEMENTS : records
```

## 2. Logical ERD — Financial and rewards

```mermaid
erDiagram
  USERS ||--o{ MONEY_ACCOUNTS : owns
  MONEY_ACCOUNTS ||--o{ MONEY_LEDGER_ENTRIES : posts
  USERS ||--o{ POINT_ACCOUNTS : owns
  POINT_ASSET_TYPES ||--o{ POINT_ACCOUNTS : classifies
  POINT_ACCOUNTS ||--o{ POINT_LEDGER_ENTRIES : posts
  REWARD_RULE_VERSIONS ||--o{ REWARD_EVENTS : evaluates
  REWARD_EVENTS ||--o{ REWARD_DECISIONS : has
  REWARD_EVENTS ||--o{ PAYOUT_ITEMS : enters
  PAYOUT_BATCHES ||--o{ PAYOUT_ITEMS : groups
  PAYOUT_BATCHES ||--o{ PAYOUT_SETTLEMENTS : settles
  MONEY_LEDGER_ENTRIES ||--o{ RECONCILIATION_ITEMS : reconciles
  POINT_LEDGER_ENTRIES ||--o{ RECONCILIATION_ITEMS : reconciles
```

These diagrams are logical targets, not generated from the current physical schema.

## 3. Proposed platform entities

| Proposed table/entity | Purpose | Key fields (design-level) | Ownership |
|---|---|---|---|
| `am_countries` or mapped legacy country table | Country master/configuration | ISO code, status, base currency, timezone, locale | Platform Core |
| `am_tenants` | Business/operating tenant | UUID, country_id, tenant_type, status | Platform Core |
| `am_tenant_memberships` | Actor to tenant/store role link | user_id, tenant_id, role_id, scope, status | Identity |
| `am_business_modules` | Module catalog | code, version, category, status | Module Registry |
| `am_module_assignments` | Module availability by country/zone/tenant | module_code, scope_type, scope_id, enabled_at | Module Registry |
| `am_branches` | Store operating branch | tenant_id, store_id, code, timezone, status | Platform Core |
| `am_warehouses` | Stock location | branch_id, store_id, code, type, status | Warehouse |
| `am_idempotency_keys` | Prevent repeated command processing | key, actor, operation, request_hash, result_ref | Integration |

Naming must be reconciled with current `countries`, `stores`, `zones`, `modules`, `module_zone` and existing tenant fields. Do not create parallel country/store/module masters without an explicit mapping decision.

## 4. Proposed inventory data dictionary

| Entity | Important fields | Rules |
|---|---|---|
| Item/Product | id, tenant/store scope, item_code, SKU, barcode, category, base_unit, status | Keep current item ID compatibility |
| Product Variant | product_id, variant_code, attributes, barcode | Unique variant identity within defined scope |
| Warehouse | store_id, branch_id, code, type, status | Actor must be authorized for scope |
| Inventory Balance | warehouse_id, product_id, variant_id, qty, reserved_qty, available_qty, avg_cost | Unique key must handle nullable variant safely |
| Inventory Movement | movement_id, source_type/id, movement_type, qty_delta, unit_cost, occurred_at | Append-only; idempotent source reference |
| Stock Reservation | order_line_id, warehouse_id, qty, expiry, status | Reserve/release/consume through service |
| Stock Transfer | from/to warehouse, status, requested/shipped/received actors, timestamps | Transfer-out and transfer-in are distinct events |
| GRN Receipt | purchase_order_id, supplier, received_by, status, received_at | Partial receipt and variance supported |
| Product Batch | product/variant, batch_no, expiry, cost, qty | Batch traceability and expiry alert |

Inventory close formula should be driven by movement categories:
Opening + Purchase Received + Sales Return + Transfer In + Positive Adjustment − Sales − Purchase Return − Transfer Out − Damaged/Expired − Negative Adjustment = Closing. Avoid subtracting damaged/expired twice if already represented as a movement.

## 5. Proposed money and points data dictionary

| Entity | Important fields | Rules |
|---|---|---|
| Money Account | owner_type/id, account_type, currency_code, status | Each account has a single currency |
| Money Ledger Entry | account_id, source_type/id, entry_type, amount, currency, direction, posted_at, reversal_of_id, idempotency_key | Immutable append-only |
| Money Journal | journal_no, currency, source, status | Debit total equals credit total per currency |
| Money Journal Line | journal_id, account_id, debit, credit | No cross-currency balancing without explicit FX journal |
| Point Asset Type | code, redeemability, conversion policy, expiry policy | Loyalty/reward/qualification assets remain distinct |
| Point Account | user_id, asset_type_id, country_id, status | Points are not money wallets |
| Point Ledger Entry | account_id, amount, direction, source, rule_version, hold_until, status, reversal_of_id | Append-only, idempotent |
| FX Rate Snapshot | base_currency, quote_currency, rate, source, observed_at, version | Store on every converted financial event |
| Reward Rule Version | code, scope, parameters, effective_from/to, status | Draft→Review→Approved→Published |
| Reward Event | source event, beneficiary snapshot, rule version, eligible basis | Recompute safely; duplicate event blocked |
| Payout Batch/Item | beneficiary, amount, currency, destination, status | Finance approval and settlement evidence required |
| Reconciliation Run/Item | source, period, expected, actual, variance, resolution | No unexplained variance at cutover |

### Point policy baseline to preserve

- 100 points = 1 currency unit is a versioned, configurable baseline, not a hardcoded universal constant.
- Minimum conversion baseline: 2,000 points, configurable by country and asset.
- Loyalty points depend on final completed-order bill and applicable eligibility.
- Action points are separate from monetary loyalty rewards.
- Non-cash Pro Upgrade, rank, qualification and social reach scores are not cash-equivalent by default.
- Bronze B2B purchase does not earn Loyalty Points.
- A pending/hold period is configurable; timer expiry alone cannot release points if a dispute, refund, chargeback, KYC/AML or finance hold remains.
- Refund/reversal requires compensating point entries; never delete source ledger records.

## 6. Required physical schema audit output

For every table, capture:
- exact table name and owning domain,
- exact column order/type/length/precision/scale/nullability/default,
- primary key, unique keys, indexes,
- foreign keys and deletion/update actions,
- engine, collation and charset,
- row count/volume where a safe anonymized snapshot permits,
- originating migration(s),
- runtime model/controller/service usage,
- read/write ownership and tenant scope,
- data classification and retention requirements.

## 7. Mapping strategy

1. Parse SQL dump CREATE TABLE statements.
2. Parse the 259 migration files in timestamp order.
3. Compare current schema to migration-derived schema in an isolated database.
4. Map every legacy entity to a target domain (reuse, adapt, view/projection, migrate, retire).
5. Generate physical ERD only after this mapping is signed off.
6. Additive migrations only; no production destructive migration without explicit data migration and rollback evidence.

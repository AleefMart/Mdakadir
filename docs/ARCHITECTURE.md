# AleefShop Target Architecture

## 1. Architecture decision

Start with a **modular monolith** on the existing Laravel foundation. Use strict module boundaries, internal contracts and asynchronous domain events. A separate microservice is justified only by measured throughput, fault isolation, deployment cadence or independent ownership—not by naming a module an engine.

## 2. Logical layers

```
Clients: Next.js Web / Flutter / Admin UI / POS
                    |
             API Gateway Layer
                    |
       Identity + Tenant + Permission
                    |
        Application / Use-Case Layer
                    |
   +----------------+-------------------+
   |                |                   |
Platform Core   Shared Engines       ERP Add-ons
   |                |                   |
   +----------------+-------------------+
                    |
       Contract + Domain Event Layer
          Outbox / Inbox / Adapters
                    |
          Laravel + Database
          Redis / Queue / Storage
```

### Platform Core
- Authentication and identity.
- User, admin, vendor and staff principals.
- Country, state/province, city/district, area/zone.
- Tenant, seller/store, branch and warehouse scope.
- Roles, permissions and policy enforcement.
- Module/feature registry and country/zone availability.
- System configuration, localization, audit and security events.

### Shared Engines
- Item Identity & Coding: item master, SKU, barcode, product code, variants.
- Catalog/Pricing: categories, attributes, pricing and tax facts.
- Inventory: stock ledger, reservations, availability and adjustments.
- Warehouse: locations, transfers, GRN and multi-branch stock.
- Purchasing: suppliers, purchase orders, receipts, returns.
- POS Integration: shared sale contract and three operating modes (online cloud, online manual voucher, offline-first local).
- Payments: intent, authorization, capture/settlement, refund and provider reconciliation.
- Money Ledger: account model, journal, wallet projections and settlement.
- Points Ledger: typed point assets, release/hold/reversal/conversion policy.
- Currency: currency metadata, FX quotes, rate snapshots and conversion.
- Subscription: plan, subscription lifecycle, invoices, payment state.
- Delivery: shipment, assignment, tracking and proof of delivery.
- Rank & ProFlow: qualification, role progression and performance.
- Reward & Commission: eligibility, calculation, approval and payout integration.

### ERP capability packs
Each ERP owns its domain workflow, screens, validation, reporting and configuration. It consumes shared contracts; it must not implement its own competing wallet, payment settlement or stock ledger.

Initial packs:
- Grocery/Supermarket.
- Food/Restaurant.
- Pharmacy.
- Fish/Seafood & Marination.
- Meat & Marination.
- Vegetables/Fruits.
- Ecommerce Shopping.
- Parcel/Courier.
- Delivery Rider.
- Personal Shopper.
- Passenger Rider.
- Car Rental.
- Service Provider.
- B2B.
- Buy & Sell.
- Auction.
- Appointment.
- Booking.
- Digital Products.
- Library/Book Shop.
- Pre-order.

### Growth and social add-ons
- AleefShop Social: feeds, Following, Discover, Your Everyday, Live Shopping, Reels and Stories.
- AleefMate Messenger.
- Creator Studio.
- Campaign and promotion management.
- Subscribe & Save, Group Buy, Prize Draw, Lucky Draw, Scratch Card, Spin & Win, Explore & Win.
- Affiliate/referral surfaces and seller promotion tools.

## 3. Boundaries and ownership

| Domain | Owns | Must not own |
|---|---|---|
| Platform Core | Identity, tenant, permissions, geography, config | ERP-specific stock or money calculations |
| Inventory | Quantity movement, reservations, availability | Cash wallet or reward payout |
| Financial Ledger | Monetary postings and account balances | UI display-only summaries |
| Points Ledger | Point asset movements and conversion eligibility | Cash wallet balance |
| Payment | Provider lifecycle and settlement evidence | Arbitrary reward creation |
| ERP Add-on | Business workflow and domain records | Duplicate core identity, stock or ledger engines |
| Social/Growth | Content, campaign participation and engagement | Direct balance credit without approved reward event |

Every table must have a declared owning domain. Cross-domain access goes through a service/repository contract, read model or domain event—not ad-hoc writes to another module's tables.

## 4. Integration contract rules

- Version every externally consumed API and event schema.
- Domain events are immutable facts, e.g. `OrderCompleted`, `PaymentSettled`, `StockReceived`, `RewardEligible`.
- Events are published through transactional outbox; consumers keep inbox/deduplication records.
- Consumers must be idempotent and retry-safe.
- No synchronous fan-out to every add-on during checkout.
- Checkout must not wait for social, analytics or reward projection jobs to finish.
- Keep event payloads small; use stable identifiers and retrieve authorized details.
- Use schema evolution rules: additive optional fields first; breaking changes require a new event/API version.

## 5. Multi-country tenant context

Every request that reads/writes tenant-owned data must resolve and validate:
- actor/principal,
- active country,
- tenant/store/branch scope,
- allowed business module,
- currency/timezone/locale context,
- permission and feature availability.

Do not trust client-submitted tenant, store, country, role or currency IDs without server-side authorization and scope resolution. A country selector is a filter/context switch, not an authorization grant.

## 6. Financial authority

- Laravel + database are the only authority for money, wallet, points, commission and payout status.
- Store every monetary amount with currency code and precision.
- Snapshot applied FX rate, source, timestamp and rate version on financial records.
- A displayed converted total is a derived valuation; do not mix currencies in a single raw sum.
- Separate wallet money from points, qualification metrics and non-cash progression assets.
- Ledger postings are append-only, balanced where double-entry applies, idempotent and auditable.
- Reverse with compensating entries linked to the original transaction.
- Client applications may request an action; server-side policies and services validate and post it.

## 7. Performance and resilience

- Modular monolith first; no premature network hops between modules.
- Add database indexes from observed query patterns and EXPLAIN plans.
- Avoid N+1; select only required columns; bound every list endpoint.
- Use cursor pagination for high-volume feeds and stable time/id ordering.
- Move reports, exports, media processing, notification fan-out and projections to queues.
- Cache read-mostly reference data and module configurations with explicit invalidation.
- Use distributed locks only for critical idempotency/concurrency boundaries.
- Configure bounded retry/backoff, dead-letter handling and operational alerts.
- Monitor p50/p95/p99 latency, slow queries, queue lag, error rates and DB connection saturation.
- Benchmark against actual production-like data and infrastructure before making capacity claims.

## 8. AI rule

Use deterministic business rules for eligibility, money, points, stock, rank and settlement. AI may assist with draft content, classification, search, support summaries and risk flags; it cannot post, approve or release a financial ledger entry by itself.

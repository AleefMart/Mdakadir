# AleefShop — Global Commerce & Business Platform

**Project workspace:** AleefMart/Mdakadir  
**Development branch:** `aleefshop-development`  
**Foundation source:** [AleefMart/admin](https://github.com/AleefMart/admin), branch `mostofa-Adnan`  
**Reference source:** supplied 6amMart V4.3 package

AleefShop is a multi-vendor, multi-delivery, multi-business, multi-country, multi-currency and multi-language commerce platform. It combines common platform services and shared engines with independently deployable business capability packs and growth add-ons.

> Your Best Choice Savings Partner.

## Source-of-truth policy

- The existing `AleefMart/admin:mostofa-Adnan` branch is the **foundation source of truth** for legacy business behavior and current Laravel implementation.
- This repository is the **AleefShop target development workspace**. New work is isolated here and must preserve traceability to the foundation.
- 6amMart is a **selective reference implementation** for useful updated features, workflows, buttons and UI behavior. It is not the target architecture and must not be copied indiscriminately.
- Existing production source and production database are not modified by this bootstrap.

## Non-negotiable engineering rules

1. Preserve proven core order, payment, vendor, customer, inventory and accounting workflows until code, data, dependencies and regression behavior are understood.
2. Keep new engines and ERP add-ons behind stable interfaces, versioned APIs, domain events and adapters. An add-on must not require invasive changes to unrelated core workflows.
3. Laravel and the database are authoritative for orders, payment settlement, money, points, commissions, subscriptions and payout state. Web/mobile clients never write authoritative balances.
4. Financial records are append-only, idempotent and auditable. Corrections use compensating entries; no direct balance edits.
5. Prefer an isolated modular monolith first. Split services only when measured scale, reliability or ownership requires it.
6. Every sprint must include executable source, additive migrations, rollback, permission checks, automated tests, integration evidence and a mergeable delivery.
7. No unverified migration or payout is enabled in production. Use staging, backups, shadow comparison, finance approval and an explicit rollback plan.

## Target stack

- Backend: Laravel 12 / PHP 8.2+ baseline; validate runtime and package compatibility before implementation.
- Admin: retain the proven Laravel Blade control plane; integrate Next.js customer/admin surfaces where applicable.
- Mobile: Flutter.
- Data: MariaDB/MySQL compatibility baseline; verify deployed version, collation, timezone and SQL mode.
- Queues/cache: Redis/queue workers where supported by measured infrastructure.
- Media: object storage/CDN where available.

## Architecture map

- **Platform Core:** identity, authentication, country, region, tenant, store, branch, permissions, module registry, configuration, audit.
- **Commerce Engines:** catalog/item identity, cart/order, pricing/promotion, payment orchestration, delivery, vendor/store.
- **Shared Business Engines:** inventory, warehouse, purchasing/GRN, POS integration, accounting adapter, currency, subscription.
- **Financial Engines:** money ledger/wallet, points ledger, reward rules, commission, payout/settlement, reconciliation.
- **Progression Engines:** rank, ProFlow, eligibility and performance scoring.
- **Growth Add-ons:** Social, Reels, Creator Studio, AleefMate Messenger, Campaign, Explore & Win, Group Buy, Prize/Lucky Draw, Scratch Card, Spin & Win.
- **ERP Add-ons:** Grocery, Restaurant/Food, Pharmacy, Fish/Seafood & Marination, Meat & Marination, Vegetables/Fruits, Ecommerce, Parcel/Courier, Delivery Rider, Personal Shopper, Passenger Rider, Car Rental, Service Provider, B2B, Buy & Sell, Auction, Appointment, Booking, Digital Products, Library/Book Shop and Pre-order.

## Start here

1. [Foundation baseline](docs/FOUNDATION_BASELINE.md)
2. [Architecture and boundaries](docs/ARCHITECTURE.md)
3. [S0 audit findings](docs/S0_AUDIT_FINDINGS.md)
4. [Database ERD and data dictionary plan](docs/DATABASE_ERD_AND_DATA_DICTIONARY.md)
5. [API development specification](docs/API_DEVELOPMENT_SPEC.md)
6. [Development roadmap](docs/DEVELOPMENT_ROADMAP.md)
7. [Engineering rules](docs/ENGINEERING_RULES.md)
8. [6amMart reference matrix](docs/6AMMART_REFERENCE_MATRIX.md)

## Current status

This first commit establishes the AleefShop workspace, architecture rules and audit plan. It does **not** yet copy the Laravel application, apply database migrations, deploy code or change production data. The foundation source and the SQL dump require complete code/schema parity review before implementation.

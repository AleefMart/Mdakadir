# 6amMart Reference Feature Matrix

## Role of the reference

The supplied 6amMart V4.3 package is a feature/workflow reference only. AleefShop's primary source remains `AleefMart/admin:mostofa-Adnan`. A feature is copied only after its data model, permissions, workflow, tests, performance and legal/business fit are checked.

## Preliminary observations from the supplied package

The archive contained admin-panel ZIP packages and Flutter User App source. The previous package inspection identified Laravel 12/PHP 8.2+ compatibility claims, migrations and a SQL backup for 6amMart; its SQL is not the AleefMart foundation SQL.

Feature candidates identified in its migration, controller, screen or test inventory included:

| Reference capability | AleefShop destination | Preliminary disposition |
|---|---|---|
| BOGO and bundle offers | Campaign & Promotion Engine | ADAPT after compare with existing campaign/coupon features |
| Happy Hours / Flash Sales | Campaign & Pricing | ADAPT; avoid duplicate pricing engines |
| Pharmacy prescription requests and offers | Pharmacy ERP | ADAPT; compare current prescription workflow |
| Pharmacy alternative/restock/stock reservation | Pharmacy + Inventory | ADAPT using shared inventory reservation contract |
| Parcel tiers, coverage, ETA, extra charges | Parcel/Courier ERP + Delivery Engine | ADAPT after comparing current parcel module |
| Reels / video commerce | AleefShop Social | BUILD/ADAPT; preserve separate content and order concerns |
| AI chat/conversation | AI Support Add-on | ADAPT; AI cannot authorize financial state changes |
| Repeat orders | Commerce/Customer Experience | ADAPT; reuse order creation and current pricing checks |
| Vendor/store employee management | Platform Identity & Tenant | KEEP/ADAPT; centralize tenant/role enforcement |

## Required classification

- **KEEP:** equivalent feature exists in foundation and meets requirements.
- **ADAPT:** foundation/reference feature is useful but needs AleefShop policy, data or UX changes.
- **BUILD:** a genuinely missing capability.
- **MERGE:** overlapping implementations should converge behind one shared engine.
- **REJECT:** duplicate, non-unique, incompatible, unsafe, legally unsuitable or not part of AleefShop vision.

## Review checklist for each feature

1. Does AleefMart foundation already implement it?
2. Which exact migrations, models, controllers, services, routes, views and Flutter screens implement it?
3. Which tables and jobs are read/written?
4. What permission and country/zone/store scope applies?
5. What happens on cancel, refund, timeout, retries and offline replay?
6. Does it create money, points, inventory movement or other financial side effects?
7. Can it run as an add-on without modifying unrelated core workflows?
8. What automated tests and performance evidence exist?
9. What data migration/rollback is needed?
10. Does it fit AleefShop's business, user experience and country-specific rules?

The classification above is preliminary and must be revised after file-by-file comparison. It is not an approval to copy code.

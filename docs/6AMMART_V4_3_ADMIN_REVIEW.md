# 6amMart V4.3 Admin Reference Review for AleefShop

**Reviewed:** 8 December 2026  
**Source:** User-supplied CodeCanyon ZIP; primary Admin source is `Admin panel new install V4.3.zip`, cross-checked against `Admin panel update to V4.3.zip`.

> Source-code review only. The Admin Blade navigation, routes, controllers, services, models, module capability config and bundled security dossier were inspected. This is not an authenticated browser test of every page/button, a live DB test or a load test.

## 1. Package findings

The outer archive contains Admin New Install V4.3, Admin Update V4.3, Flutter User App, changed files from V4.2 to V4.3 and a Readme. The Readme says New Install is for fresh installs and Update is for existing installations. Do not mix their install/update bootstrap files. Archive CRC comparison found the New Install and Update Admin trees are almost identical; the one differing source path is `app/Providers/RouteServiceProvider.php` (it boots the install route vs update route).

The New Install archive includes `.env`, OAuth private/public keys, runtime storage and installation backup assets. **Never copy these into AleefShop source control or production.** Generate per-environment secrets and rotate any real credentials that may have been shared.

## 2. Admin top bar and shell

Source: `resources/views/layouts/admin/partials/_header_v2.blade.php`, `_sidebar_v2.blade.php`, related partials.

Top bar buttons/controls:
- Logo → Admin Dashboard.
- Mobile hamburger / responsive drawer.
- Compact / expand sidebar control (saved in local storage; POS auto-opens compact).
- Workspace tabs: **Module, Users, Finance, Reports, Dispatch, Settings** (permission-gated).
- Global keyword search; desktop shortcut Ctrl+K, mobile search icon.
- Language selector.
- Messages shortcut with unread badge.
- Optional Ride Share safety alerts with pending-count badge.
- Fullscreen toggle.
- Active Module switcher, module grid and Add Module shortcut (permission-gated).
- Profile popover: Profile Settings and Log Out.

Left navigation uses a vertical section rail plus contextual navigation panel. Groups expand/collapse. Individual links can be pinned to shortcuts. The first-use guided tour explains workspaces, rail, panel, pins, search and module switcher.

**Decision: KEEP** the six-workspace concept, responsive rail/panel, pinning, search, language selector, badges and guided tour. **ADAPT** workspace scope to Global/Country/Module/Store/Branch and AleefShop roles; do not copy 6amMart's permission codes as-is.

## 3. Admin workspace and side-menu inventory

### Module
- Dashboard / Module Overview.
- Sales: POS / New Sale; order status lists; Dispatch; Refund Requests; Prescription Requests.
- Catalog: Parcel Categories/Settings (where applicable); Categories/Subcategories; Attributes; Store Categories; Units; Brands; Common Conditions; Medicine Forms; Add-on Categories/Add-ons; Products/Items; Low Stock; Product Gallery; Approval List; Reviews; Bulk Import/Export.
- Stores: Store List; Add Store; Pending Requests; Recommended Stores; Bulk Import/Export.
- Marketing: Flash Sales; Basic/Item Campaigns; Coupons; BOGO; Happy Hour; Bundle Packages; Advertisements; Advertisement Requests/List; Banners; Promotional/Other Banners; Push Notifications; Reels Create/List.

Menu entries are conditional on module type, add-on status and module permissions.

### Users
- User Overview.
- Customers; Subscribed Mail List; Contact Messages.
- Customer Wallet: Add Fund, Wallet Report, Bonus.
- Customer Loyalty Point Report; Cashback.
- Deliveryman List/Add/New/Pending/Reviews.
- Rider List/Add/New, Rider Levels, Reviews, Vehicle Attributes/Add/List/Requests.
- Vendors: All Vendors, Add Vendor, Vendor Requests.
- Employees: Role List, Add Role, Employee List, Add Employee.
- Servicemen: List/Add.

### Finance
- Vendor/Deliveryman/Rider withdrawal requests.
- Vendor/Deliveryman/Rider auto-disbursement entry points.
- Cash Collection.
- Deliveryman/Rider earnings payments.
- Withdrawal Methods.
- Admin tax reports by Order, Parcel, Rental, Ride Share and Service.
- Vendor, Provider and Service Provider tax reports.

### Reports
- Transaction Reports: Order, Parcel, Rental, Ride, Service.
- Earnings: Admin, Vendor, Deliveryman.
- Payout/Disbursement.
- Expenses: Order, Parcel, Rental, Ride Share, Service, Other.
- Sales: Order, Parcel, Trip, Booking, Ride.
- Performance: Store, Item, Provider, Vehicle, Service Provider, Service.

### Dispatch
- Dispatch Dashboard/Overview.
- Per-module operation panels.
- Unassigned Orders and Ongoing Orders.
- Dashboard shows delivery-person activity/capacity and active-order indicators.

### Settings
- Business Setup.
- Delivery Management.
- Business Modules.
- Subscription Management.
- Finance & Tax.
- Website, Pages & Content.
- System Configuration.
- Authentication & Access.
- Communication Setup.
- Integrations & Third-Party.
- Ride Share Settings.
- Service Module Settings.
- Media & File Management.
- Maintenance & Database.

## 4. Business Setup details

`BusinessSettingsController::business_index()` includes these tabs:
- Business Information
- Customer
- Payment
- Deliveryman
- Order
- Vendor
- Store
- Refund Settings
- Landing Page
- Disbursement
- Priority
- Automated Message
- Rental Booking

Other settings links include Language Management, App Settings, WebSocket, Login & Authentication, Email/Notifications (including module-specific variants), Firebase, third-party services, Payment Methods, SMS, Analytics/Tracking, AI Configuration, Map API setup/test, policy/content pages, SEO metadata, File Manager, Database Backup/Restore/Clean.

Payment gateway setup has gateway test paths; offline payment methods have separate routes. Map setup includes browser/server keys and connectivity tests.

**Decision: ADAPT** this grouping. Each setting in AleefShop must declare its scope (Global/Country/Zone/Module/Store/Branch), be permission-controlled, versioned where it affects business rules, and leave an audit trail.

## 5. Country, currency, tax and language gap

No Country model or country-management Admin route was found in the reviewed archive. There is a Currency model with `country`, `currency_code`, `currency_symbol`, `exchange_rate`, but CurrencyService obtains the active currency from a business setting and uses the currency code/symbol for formatting. This is not AleefShop's full country master, country activation, per-country FX versioning/snapshots, country-level languages, or VAT/compliance override engine.

The Finance & Tax menus and TaxModule support tax configuration/reports, but country-specific legal settings were not established.

**Decision: BUILD** AleefShop Country Master (249 ISO entries), country lifecycle, country context selector, state/city/area hierarchy, per-country module activation, currencies/FX versions, language/timezone, VAT/tax and compliance rules. Do not mistake a currency's `country` text field for a country operating system.

## 6. Zone and delivery

Settings links include Zone, Delivery Rule, Area, ZIP Code, Weight, Dimension, Vehicle Category, Free Delivery, ETA, Surge Price and Additional Delivery Charge.

The Zone model stores polygon coordinates, active/default flags and payment-mode flags. ZoneService has point-in-polygon and smallest-containing-active-zone lookup, default-zone support, active-zone lookups and module/zone checks. ZoneController includes module connection, readiness and payment-option operations. A new zone is created inactive; source comments describe readiness checks for module connection, rule and ETA before activation.

The `module_zone` relationship connects modules to zones. Delivery capability is module-dependent.

**Decision: KEEP/ADAPT** polygon coverage, zone-module connection and activation readiness. Add AleefShop Global → Country → State/Province → City/District → Area/Zone hierarchy, country scoping and explicit customer geolocation fallback rules. Never silently route a customer to an unrelated country/zone.

## 7. Module types and capability-driven design

`config/module.php` registers eight types:

| Type | Source capability highlights |
|---|---|
| Grocery | Item catalogue, stock, units, scheduling, brands, organic and nutrition/allergy/halal attributes |
| Food | Catalogue, add-ons, veg/non-veg, item availability time, cutlery; stock disabled |
| Pharmacy | Catalogue, stock, units, prescription attachment, common conditions, basic medicine and generic-name support |
| Ecommerce | Catalogue, stock, units and all-zone capability |
| Parcel | Parcel workflow, not normal product catalogue; weight/dimension/delivery configuration |
| Rental | Booking workflow; not standard delivery ETA/surge/rule flow |
| Ride-share | Trip/fare/safety flow; not normal item stock/delivery ETA |
| Service | Booking/provider/serviceman flow; not normal item stock/delivery ETA |

This is a good pattern: capabilities differ by module, rather than every module inheriting the same inventory/order/delivery/promotion assumptions.

`modules_statuses.json` lists Gateways, Rental, Controller, TaxModule, AI, RideShare, ReelsModule, Builder and Service. Only `Modules/AI`, `Modules/ReelsModule`, `Modules/TaxModule` source directories are present in this archive; a status key does not prove every optional add-on's source is bundled.

**Decision: ADAPT** capability-driven module configuration. AleefShop must extend beyond eight types to its 20 business modules; treat Pre-order as a shared capability unless it needs a distinct business flow. Example capability flags: inventory, warehouse, batch/expiry, perishable, weight-price, marination, prescription, food-customization, appointment-slots, booking-periods, parcel-tracking, ride-fare, rental-availability, digital-fulfilment, B2B-pricing, auction-bidding, pre-order and offline-POS.

## 8. Store Admin / Vendor workspace

Vendor top bar includes Store Switcher, mobile drawer, compact/expand, Build Your Website (when allowed), search, language, messages, notification link (hidden with CSS in this source) and fullscreen. Code distinguishes Business-level context from selected Store-level context.

Vendor sidebar:
- Dashboard.
- Sales: POS; order statuses (All, Pending, Confirmed, Cooking/Processing, Ready for Delivery, Item on the Way, Delivered, Refunded); Scheduled/Repeat Orders; Prescription Requests.
- Catalog: Add Item, Item List, Pending Items, Gallery, Low Stock, Bulk Import/Export, Add-ons, Main Category/Subcategory, My Category.
- Marketing: Flash Sales, Campaigns, Coupons, BOGO, Happy Hour, Bundles, Banners, Ads/Requests/List, Reels.
- Deliveryman.
- Wallet and Disbursement Method.
- Employee Roles and Employees.
- Expense, Store Earning, Disbursement and VAT Reports.
- My Shop, Store Setup, Notification Setup, Business Plan.
- Reviews and Chat.

Store-level product stock and low-stock views exist. **No Warehouse or Branch model/controller/migration/view path was found** in the supplied Admin tree. Do not treat store stock as a warehouse engine.

**Decision: KEEP** Store Switcher and Business/Store context. **ADAPT** store setup, staff roles, POS and reports. **MERGE** with AleefShop's existing Warehouse/Inventory/GRN/Stock Transfer/Batch/Stock Partner foundation; do not replace AleefShop inventory tables with 6amMart's store stock model.

## 9. Sales, orders, refunds and POS

Admin Order routes/controllers cover order lists/details/status, dispatch lists, delivery assignment, order edits, invoice generation, refund reasons, refund rejection/mode and offline-payment verification. Dashboard shows statuses/metrics including unassigned, accepted by deliveryman, packaging, out for delivery, delivered, cancelled, refunded and payment failed (actual status set varies by module).

POS controller includes catalogue/product search, quick view, variants, stock view/update, cart lines, food addons/choices, quantity, tax, discount, paid amount, customer lookup/create, delivery/address/coverage, invoice and order placement. Store Admin has its own POS. This is a solid web POS reference, but does not establish all AleefShop POS modes.

**Decision: ADAPT** product/cart/tax/discount/customer/invoice UX. **BUILD** all three required modes: Online Cloud POS, Online Manual POS/Manual Voucher, Offline-First Local POS with device identity, local transaction queue, idempotency, safe sync, conflict handling, receipt numbering and cash reconciliation. Backend remains authoritative for price, tax, stock and payment.

## 10. Marketing and customer engagement

Admin tools include Flash Sales, Basic/Item Campaigns, Coupons, BOGO, Happy Hour, Bundle Packages, Advertisements/Requests/List, Banners, Promotional/Other Banners, Push Notifications and Reels (ReelsModule source included).

Dedicated Group Buy, Prize Draw, Lucky Draw, Scratch Card, Spin & Win and Creator Studio Admin routes/navigation were not found in the reviewed route files.

**Decision: KEEP/ADAPT** campaign/coupon/banner/ad/Reels UX. **BUILD** AleefShop Social, Creator Studio, AleefMate and Explore & Win features as separate engines with country rules, eligibility, approvals, fraud controls, reward ledgers and reporting.

## 11. Finance, rewards and subscriptions

6amMart Finance offers vendor/delivery/rider withdrawals, auto-disbursement entry points, cash collection, earnings payments, withdrawal methods, module/vendor/provider tax reports. Subscription menus include packages, subscribers, settings, invoices, plan changes, transactions, cancellation and trial status. Customer workspace contains wallet/add-fund/report/bonus, loyalty report and cashback.

The 6amMart loyalty-point path uses a configured conversion rate/minimum and can convert loyalty points to wallet money. This is **not** equivalent to AleefShop's Wallet=Money, Points=Separate Assets, Audit=Independent design, multiple money accounts, multiple separate point ledgers, FX snapshots, holds/releases, reversals, idempotency, maker-checker and 10-grade Senior Pro/ProFlow rules.

**Decision: ADAPT** Finance workspace and payout-queue UX only. **BUILD** AleefShop immutable money/points/reward ledgers and approval flows. Do not import the 6amMart loyalty conversion as AleefShop's points source of truth. AI must never post or approve financial state.

## 12. Authentication, integrations and performance

Admin navigation uses workspace/module permission checks; route groups use `module:<permission>` middleware. Vendor/store pages use employee-module permissions. Reuse the layered pattern: hiding a button is not security; the server route/policy must enforce permission and actor/tenant/country/module/store/branch scope.

Integrations visible include payment gateways/offline payment, SMS, mail, Firebase notifications, WebSocket, Map APIs, analytics/tracking, AI configuration and File Manager.

The source has service layers, cached lookup patterns and an API rate limiter, but a source ZIP does not prove production throughput. Its RouteServiceProvider sets a generic API limiter of 600 requests/minute per authenticated user or IP; this is not an authentication brute-force policy.

AleefShop controls: DB transaction + row locks for money/stock; idempotency for checkout/POS/webhooks/rewards; transactional outbox for async events; queued reports/exports/media; cache keys scoped to country/tenant/module/store; indexed/paginated queries; p95/p99 latency, DB time, queue lag and failure monitoring.

## 13. Security dossier bundled in ZIP

The archive includes `storage/app/security-audit/SECURITY_AUDIT_REPORT.html`. It calls itself a read-only static audit dated 28 Oct 2026, with no authenticated DAST. It reports 3 High, 9 Medium and 6 Low application findings plus 49 dependency advisories (48 npm, 1 Composer).

Reported concerns include payment callback open redirect; ZIP-slip in add-on and landing-template extraction; unsafe mass assignment; missing login throttling; APP_DEBUG/Debugbar exposure; wildcard CORS; missing security headers; weak/default passwords; client-controlled upload names; dynamic eval; trusted-proxy/real-time secret risks; file-manager archive extraction; and unescaped Blade output.

This is the bundled report's point-in-time finding list, not proof every finding remains unfixed in every deployment. Re-check the exact current code before porting. AleefShop must not copy unsafe code paths. Restrict database backup/restore/clean to break-glass roles, re-authentication, approval and immutable audit.

## 14. KEEP / ADAPT / BUILD / MERGE / REJECT

| Decision | Action for AleefShop |
|---|---|
| KEEP | Workspace shell, contextual rail/panel, responsive drawer, global search, pinned links, language, badges, module switcher, polygon-zone pattern |
| ADAPT | Capability configuration, Settings grouping, Store Switcher, Vendor/Store context, POS UX, order/dispatch/refund, marketing, subscriptions and reports |
| BUILD | Country master/lifecycle, country-wise FX/tax/language/compliance, 20-module capability registry, branch/warehouse integrations, three POS modes, Social/Creator/Explore & Win, AleefShop money/points/ProFlow engines |
| MERGE | UI patterns with existing AleefMart/AleefShop Country/Zone/Module/Store/Warehouse/Inventory/Platform Core entities; keep one authoritative master |
| REJECT | Bundled env/private keys/runtime DB, blind whole-source copy, security findings, single-currency assumptions, direct balance edits and duplicated inventory/country masters |

## 15. Implementation order for the AleefShop development branch

1. **Admin shell:** Workspaces, contextual rail/panel, responsive layout, global search, pinning, module switcher, role-aware navigation and server policies.
2. **Country & geography:** Country lifecycle, state/city/area/zone, per-country FX/language/tax/compliance, geolocation resolver and readiness.
3. **Module Control Plane:** Extensible 20-module registry, capabilities, country/zone assignment, module dependency/readiness.
4. **Store Admin & inventory:** Vendor/store/branch context, employee roles, existing Warehouse/Inventory/GRN/Batch/Transfer integration.
5. **Commerce:** order lifecycle, dispatch, refunds and three POS modes; server-authoritative stock/price/tax/payment.
6. **Finance & reports:** immutable ledger integration, maker-checker payout, country/currency reports, async exports and finance sign-off.
7. **Marketing/Social/AI:** campaign UX, Reels, Social/Creator/Explore & Win; AI advisory only.
8. **Security/performance gates:** route/upload/webhook hardening, auth rate limits, tenant isolation tests, migration/rollback tests, duplicate-event/concurrency/refund/offline-sync tests, p95/p99 and queue monitoring.

## 16. Source files sampled

- Admin layouts: `resources/views/layouts/admin/partials/_header_v2.blade.php`, `_sidebar_v2.blade.php`, `_sidebar_v2_settings.blade.php`, `_sidebar_v2_users.blade.php`, `_sidebar_v2_finance.blade.php`, `_sidebar_v2_reports.blade.php`, `_sidebar_v2_dispatch.blade.php`.
- Vendor layouts: `resources/views/layouts/vendor/partials/_header_v2.blade.php`, `_sidebar_v2.blade.php`.
- Controllers: BusinessSettingsController, ZoneController, ModuleController, POSController, OrderController, DatabaseBackupController.
- Services/models: ZoneService, ModuleService, CurrencyService, Zone, Module, Currency.
- Configuration/routes: `config/module.php`, `routes/admin.php`, `routes/api/v1/api.php`, `modules_statuses.json`.
- Security: `storage/app/security-audit/SECURITY_AUDIT_REPORT.html`.

**Source-of-truth rule:** 6amMart is a reference for Admin UX and selected operational patterns. AleefShop's existing main foundation, country/module/warehouse architecture and locked financial/reward rules remain authoritative.

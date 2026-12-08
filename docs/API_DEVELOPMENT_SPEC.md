# API Development Specification

## 1. API principles

- Laravel backend is authoritative.
- REST endpoints use versioned prefixes: `/api/v1`, `/api/v2` only where compatibility requires.
- Existing public/mobile APIs must remain compatible unless a deliberate deprecation plan is approved.
- Use Form Requests, Policies/gates, service/use-case classes and API Resources.
- Every write endpoint validates actor, country, tenant, store, branch, module scope and permission server-side.
- All mutation commands that can be retried accept an idempotency key.
- List endpoints are bounded and paginated; no unbounded export/query endpoint.
- Use consistent UTC timestamps in storage and explicit timezone/currency in presentation metadata.
- Avoid returning internal model fields, credentials, private IDs or other tenant's data.

## 2. Response envelope (target convention)

Success:
```json
{
  "data": {},
  "meta": {
    "request_id": "server-generated",
    "api_version": "v1"
  }
}
```

Validation/business error:
```json
{
  "error": {
    "code": "VALIDATION_FAILED",
    "message": "The request could not be processed.",
    "fields": {}
  },
  "meta": {
    "request_id": "server-generated",
    "api_version": "v1"
  }
}
```

Use existing response envelope where compatibility requires it; do not globally rewrite every legacy response in the first sprint.

## 3. Required request context

Resolved by middleware and authorization, not blindly trusted from body:
- authenticated actor,
- country and locale,
- tenant/store/branch,
- selected module and feature entitlement,
- currency and timezone,
- request ID, trace/correlation ID.

## 4. First contract groups

| Domain | Example endpoints (target) | Authority |
|---|---|---|
| Identity | `GET /api/v1/me`, `GET /api/v1/me/permissions` | Platform Core |
| Country/Module | `GET /api/v1/context`, `GET /api/v1/modules/available` | Platform Core |
| Catalog | `GET /api/v1/catalog/items`, `GET /api/v1/items/{id}` | Catalog |
| Orders | `POST /api/v1/orders`, `GET /api/v1/orders/{id}` | Order Engine |
| Payments | `POST /api/v1/payment-intents`, `GET /api/v1/payments/{id}` | Payment Engine |
| Inventory | `GET /api/v1/inventory/availability`, `POST /api/v1/inventory/reservations` | Inventory Engine |
| Warehouse | `POST /api/v1/stock-transfers`, `POST /api/v1/stock-transfers/{id}/receive` | Warehouse Engine |
| Money | `GET /api/v1/accounts/{id}/ledger` | Money Ledger |
| Points | `GET /api/v1/points/accounts`, `GET /api/v1/points/ledger` | Points Ledger |
| Rewards | `GET /api/v1/rewards`, `POST /api/v1/reward-redemptions` | Reward Engine |
| Subscriptions | `GET /api/v1/subscriptions`, `POST /api/v1/subscriptions` | Subscription Engine |
| POS | `POST /api/v1/pos/sales`, `POST /api/v1/pos/sales/{id}/returns` | POS adapter / ERP |
| ERP | `GET /api/v1/erp/{module}/workspace` | Module-specific contract |

These are target examples, not claims that the endpoints currently exist.

## 5. Idempotency and concurrency

For order, payment, stock, points and financial mutations:
- Require a unique idempotency key per actor/operation.
- Persist key, request hash, processing status and result reference.
- Reject key reuse with a different payload.
- Use database transaction plus row locks/unique constraints for scarce stock and posting boundaries.
- Never rely only on a frontend-disabled button or Redis lock for financial uniqueness.

## 6. Event contracts

Initial candidate events:
- `OrderPlaced.v1`
- `PaymentAuthorized.v1`
- `PaymentSettled.v1`
- `OrderCompleted.v1`
- `OrderCancelled.v1`
- `RefundSettled.v1`
- `StockReceived.v1`
- `StockReserved.v1`
- `StockReleased.v1`
- `StockTransferred.v1`
- `RewardEligible.v1`
- `RewardHeld.v1`
- `RewardReleased.v1`
- `SubscriptionPaid.v1`

Event envelope should include event_id, event_type, schema_version, occurred_at, producer, correlation_id, causation_id, country_id, tenant_id and aggregate reference. Include only necessary business payload. Financial consumers must fetch authoritative settlement/source records and validate before posting.

## 7. Payment state rule

A browser return URL or raw gateway callback is not proof of final settlement. Verify provider signature, transaction reference, amount, currency, merchant account and provider-side status using the payment service. Handle duplicate/out-of-order callbacks. Only the settlement service emits the authoritative `PaymentSettled` event. Exact existing provider/status mappings must be traced from source before any migration.

## 8. Security and operations

- Rate-limit login, OTP, checkout, coupon redemption and sensitive mutations.
- Use policies for resource-level authorization.
- Audit admin changes to rewards, points, currency, tax, payout, modules and permissions.
- Return safe errors without stack traces/secrets.
- Add structured logs and correlation IDs.
- Queue side effects; retry with backoff and dead-letter alert.
- Contract tests protect Flutter/Next.js/legacy clients.

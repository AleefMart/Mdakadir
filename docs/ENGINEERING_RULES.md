# Engineering Rules and Review Gates

## 1. Change safety

- Never edit the foundation branch directly.
- All AleefShop changes are developed in an isolated branch.
- Keep commits small and feature-scoped.
- Use additive migrations by default.
- Do not rename/drop legacy columns or tables until consumers, external clients, scheduled jobs, reports and data are mapped.
- Use expand → migrate → contract for breaking schema changes.
- Include an explicit rollback and data-recovery plan.
- Keep secrets, production credentials and personal data out of Git.

## 2. Module contracts

Each module declares:
- code/name/version/owner,
- dependencies and compatible versions,
- tables it owns,
- API routes and permissions,
- events published/subscribed,
- configuration keys,
- migrations and seeders,
- health/readiness checks,
- tests and rollback notes.

A module may not directly update another module's tables. A controlled adapter or documented compatibility bridge is required during legacy transition.

## 3. Financial safety

- Store money with decimal precision and currency code; never use floating point for posted accounting values.
- Store points as a separately typed non-cash asset.
- Enforce unique source + operation + beneficiary + rule version where the business key requires it.
- Use transactions and row locks/unique constraints for posting.
- Append ledger entries; do not overwrite history.
- Reversals reference original entries.
- Snapshot rule version, FX rate, basis, country and beneficiary at calculation time.
- Maker-checker: creator cannot approve own sensitive financial rule or payout.
- Gateway callback alone does not settle payment.
- Production payouts remain disabled until finance approval and reconciliation sign-off.

## 4. Inventory safety

- Every stock change is an identified movement with source, actor, warehouse, product/variant, quantity and timestamp.
- Balance is a projection; movement ledger is the evidence.
- Prevent negative stock unless an explicit scoped policy permits it.
- Use reservation lifecycle to avoid overselling.
- Separate transfer dispatch from destination receipt.
- Support partial receipt and variance resolution.
- Preserve batch/expiry linkage where required.
- POS offline sync must deduplicate by device transaction ID and prevent replay/double posting.

## 5. Tenant and authorization

- Scope every tenant-owned read and write server-side.
- Validate resource ownership, not just submitted store/tenant IDs.
- Test horizontal privilege escalation and cross-country access.
- Separate personal account, seller workspace, vendor employee and admin roles.
- Feature visibility is not permission; APIs must enforce permission independently.

## 6. Quality gate

Every PR must state:
- source branch and base commit,
- purpose and affected domains,
- migration impact and rollback,
- API/event contract changes,
- permission and country/tenant scope changes,
- tests run and outcomes,
- before/after query or performance evidence where hot paths change,
- deployment order and backward compatibility.

No claim of tests passing unless logs/CI evidence exist. No production-ready label without deployment-environment validation.

## 7. Performance gate

- Avoid per-row queries and N+1.
- Require bounded pagination.
- Review query plans and composite indexes against real filters/order.
- Queue exports, mass notifications, media processing and analytics.
- Use read models for heavy dashboards instead of repeated cross-domain joins.
- Track queue lag, connection usage, slow queries and p95/p99 endpoint latency.
- Set cache TTL/invalidation explicitly.
- Benchmark before and after; do not promise faster server performance without measurements.

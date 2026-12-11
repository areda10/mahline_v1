# Treasury domain — MAHLINE V1

## Purpose

Treasury manages the cooperative's own cash and bank position. It is distinct from Marketplace Finance, which issues invoices and COD receipts and manages marketplace-side financial documents.

The domain is cooperative-scoped. Every account, category, transaction, transfer, reconciliation and settlement receipt belongs to exactly one cooperative.

## V1 scope

- Cash accounts and bank accounts, with opening balance and currency (MAD for V1).
- Configurable income and expense categories.
- Income and expense entries with effective date, amount, description and actor.
- Opening balances recorded as immutable opening ledger entries.
- Transfers between two accounts owned by the same cooperative.
- Immutable posted entries. Corrections are made by linked reversal entries with a mandatory reason.
- Marketplace settlement tracking with expected, sent and actually received amounts.
- Bank/cash journals, account balances and treasury position reports.
- Bank statement reconciliation in a later V1 increment after account and transaction posting are stable.

## Marketplace settlement workflow — approved choice C

1. A Marketplace settlement is imported into Treasury only from a trusted Finance-domain event or contract indicating that the payout has actually been executed. An invoice, COD collection, order completion or merely scheduled payout is not proof of a cooperative receipt.
2. The imported item is created as **sent / awaiting cooperative confirmation**, not as a posted cash receipt. It stores the source settlement reference, cooperative, sent amount, currency, execution timestamp and source snapshot.
3. The cooperative treasurer records confirmation with the actual received amount, bank/cash account, value date and supporting proof (for example bank statement or transfer advice).
4. Confirmation posts one income transaction linked uniquely to the source settlement. The amount posted is the actual amount received, not the expected or sent amount.
5. If amounts differ, preserve expected, sent and received values, calculate the variance, require a reason and flag the item for review. Never silently adjust it.
6. Repeated event delivery or manual confirmation retries must be idempotent. A unique source settlement identity and database transaction/locking prevent duplicate income entries.
7. If a payout is cancelled or reversed by the source, Treasury records a traceable status/reversal; it must not delete a posted receipt.

## Accounting and data invariants

- Store monetary values as DECIMAL(14,2), never floating point. Currency is explicit; MAD is the V1 default.
- Account balance changes only when a transaction is posted. Drafts and awaiting-confirmation settlements do not change balances.
- Transfers create a paired debit and credit linked by one transfer identity. They are not income or expense and do not change the cooperative's total treasury position.
- A transfer's source and destination accounts must belong to the same cooperative and use the same currency in V1.
- Posted transactions cannot be edited or deleted. Reversals preserve the original and require an actor, timestamp and reason.
- Every write is authorized against the current cooperative scope on the server. Never trust a cooperative ID supplied by the browser.
- Use database transactions, row locks and unique idempotency keys for posting and settlement confirmation.
- Keep Marketplace invoice/COD receipt records immutable and separate; do not count an invoice or COD receipt as cooperative cash received.
- Do not infer a bank deposit from an order status or a carrier COD event. Only a confirmed cooperative payout/receipt is a Treasury income.

## Roles and permissions

- `cooperative_admin`: manage treasury accounts and categories; create, review and post entries; confirm Marketplace receipts; view all treasury reports for their own cooperative.
- `user`: no treasury access by default. Optional narrowly scoped permissions may allow draft entry capture or attaching evidence; no posting, reversal, account management or settlement confirmation by default.
- `super_admin`: read-only oversight for assigned cooperatives, unless a separate explicitly granted operational permission is introduced.
- `super_admin_root`: platform-wide oversight, with no implicit right to alter a cooperative's books.
- Customers and delivery carriers: no Treasury access.

## Suggested storage model

- `treasury_accounts`: cooperative-owned cash/bank accounts and opening balance.
- `treasury_categories`: cooperative income/expense categories.
- `treasury_transactions`: immutable posted income, expense and transfer legs, including before/after balances.
- `treasury_transfers`: paired transfer identity and lifecycle.
- `treasury_marketplace_settlements`: source reference, expected/sent/received amounts, confirmation and variance metadata.
- `treasury_attachments` or the existing Media domain integration: private supporting documents.
- `treasury_audit_events`: immutable trace for sensitive actions if the existing Audit domain does not already provide an appropriate contract.

Core schema currently uses ULID identifiers and deliberately avoids foreign keys to private models owned by other domains. The account/category/transaction foundation is implemented; transfer posting, reversal workflows, settlement ingestion, reports and reconciliation remain to be built.

## Delivery sequence

1. **Implemented foundation:** migrations, models, provider registration, cooperative-admin-only account/category screens, opening-balance ledger entries, and atomic income/expense posting with account row locks and idempotency keys.
2. Paired transfers and account balance calculations.
3. Marketplace settlement import contract, pending confirmation screen, evidence and idempotent posting.
4. Reports, reconciliation, attachments, FR/AR/EN UX review, feature tests and security audit.

## Explicit exclusions for initial V1

- Full double-entry general ledger, chart of accounts and statutory accounting.
- Payroll, tax declarations and automated bank API connectivity.
- Automatic recognition of sales/invoices/COD as cash income.
- Foreign-currency conversion and multi-currency transfers.

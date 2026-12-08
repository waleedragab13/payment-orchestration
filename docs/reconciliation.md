# Payment reconciliation

Reconciliation is product- and gateway-account-scoped. `RunReconciliation` reads local attempts for a bounded time window and uses the gateway status-inquiry contract when a provider transaction reference exists. It records evidence in `reconciliation_runs` and `reconciliation_items`; it does not delete or rewrite financial history.

Classifications include `MATCHED`, provider success/failure while local is pending, local success without provider confirmation, amount/currency/account mismatch, missing provider transaction, and unknown provider status. Provider inquiry failures are unresolved and must not be treated as success.

The scheduled `ReconcilePendingPaymentsJob` covers stale pending/processing/unknown attempts. An operator can run a bounded manual reconciliation from the product administration reconciliation page with `reconciliation.run`; viewing requires `reconciliation.view`.

The same page accepts a provider transaction reference for a provider-only reconciliation. The server performs an authenticated provider inquiry and stores a `reconciliation_item` with `resolution = provider_only` and no local payment intent. This supports investigation of external gateway transactions without creating a local payment or claiming success.

Paymob transaction inquiry uses `GET /api/acceptance/transactions/{transaction_id}` with the account auth token. The adapter verifies the returned transaction identity and preserves exact amount/currency evidence. See the [official Paymob inquiry documentation](https://developers.paymob.com/paymob-docs/developers/transaction-inquiry-apis/by-transaction-id) and [official transaction callback documentation](https://developers.paymob.com/paymob-docs/developers/transaction-callbacks).

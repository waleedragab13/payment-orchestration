# Gateway account routing

Checkout receives product context from the authenticated Passport client and asks the shared `GatewayAccountResolver` for the requested gateway and currency. The resolver filters by:

1. active product assignment;
2. active gateway account and active gateway catalog row;
3. configured environment (`PAYMENT_GATEWAY_ENVIRONMENT`, sandbox by default outside production);
4. account currency eligibility; and
5. default flag, routing priority, then ascending account ID as a deterministic tie-break.

The selected account ID is persisted on the payment attempt. Later inquiry, webhook, reconciliation, and recovery operations use that persisted account identity rather than re-resolving to a different account. Existing payment records are therefore not changed by a routing edit.

`source_subdomain` remains the customer/product-system business identifier on the payment intent. It is not used to look up a `ProductCompany` table, and payment creation does not require such a lookup.

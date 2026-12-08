# Payment Intent API

All routes are under `/api/v1`, require a Passport Client Credentials token, a mapped active product, HTTPS in production, and the named scope.

## Create

`POST /payment-intents` — scope `payment-intents:create`

Required header: `Idempotency-Key: CRM-ORDER-1001`.

```json
{
  "source_subdomain": "company-a",
  "external_reference": "CRM-ORDER-1001",
  "amount": "2500.00",
  "currency": "EGP",
  "description": "CRM subscription payment",
  "metadata": {"source": "crm"}
}
```

The response contains a public ULID, the product-system source subdomain, decimal-string amount, ISO currency, status, metadata, and timestamps. Internal database IDs, credentials, tokens, and provider data are not returned. New creation returns `201`; an identical completed request returns `200` with `Idempotent-Replayed: true`; a different body for the same key returns `409`.

`amount` must be a JSON string with no more than the currency's `minor_units` fractional digits and no more than four fractional digits. Numeric JSON values and floating-point notation are rejected; values are never silently rounded.

## Read and cancel

- `GET /payment-intents` — scope `payment-intents:read`; supports product-scoped `status`, `external_reference`, and pagination filters.
- `GET /payment-intents/{public_id}` — scope `payment-intents:read`; returns safe attempt and status-history data.
- `POST /payment-intents/{public_id}/cancel` — scope `payment-intents:cancel`; returns `409` when the transition is invalid or an active attempt makes cancellation unsafe.

Every query is constrained by the authenticated client’s product. `product_id` in request bodies or headers is not an authorization input. `source_subdomain` is supplied by the authenticated product system and is stored together with the originating `product_id`; it is not registered manually in Payment. Currencies must be enabled for the product.

## Errors and limits

Errors use the existing `{success, message, data, errors, request_id}` envelope. Common responses are `401` invalid OAuth credentials, `403` missing scope, `404` product-scoped resource not found, `409` idempotency/state/cancellation conflict, `422` validation or disabled currency, and `429` client rate limit. No endpoint performs a provider checkout or reports success without trusted provider evidence.

# PayTabs gateway

PayTabs is integrated as a second hosted-checkout gateway. It uses the existing `HostedCheckoutGatewayInterface`, `PaymentStatusInquiryInterface`, webhook event store, payment finalization use case, reconciliation, recovery, idempotency, and outbox flow. Paymob remains unchanged at the provider boundary.

PayTabs is registered by `PayTabsGatewayPlugin`. The plugin owns its provider routes and registers the adapter, inquiry service, callback verifier, and payload mapper through the auto-discovered gateway plugin catalog. Adding another gateway must not require edits to the shared payment use cases or the PayTabs/Paymob registration code.

## Merchant account configuration

Create an Engaz-owned PayTabs account from `/admin/gateway-accounts`; assign products and currencies from the account detail page. The account stores `profile_id`, `server_key`, `region`, `environment`, enabled ISO currencies, payment methods, and an optional regional API base URL. The server key is encrypted with Laravel `Crypt` and is never returned in API responses, Inertia props, logs, or diagnostics. Rotation accepts a new key and does not display it after the response.

The same account record can be assigned to multiple products. Product routing still requires an active product assignment, active gateway/account status, and a matching currency row. Product clients do not select a merchant account ID.

## Regional endpoints

The adapter selects the endpoint from the account region. Egypt uses `https://secure-egypt.paytabs.com/payment/request`; inquiry uses the same regional host with `/payment/query`. Other regions are configured in `config/paytabs.php`. Custom endpoints are restricted to PayTabs HTTPS hosts.

## Hosted checkout

The adapter sends `profile_id`, `tran_type=sale`, `tran_class=ecom`, a unique `cart_id` based on the local payment-attempt ULID, the exact decimal-string `cart_amount`, currency, customer details, callback URL, return URL, and configured payment methods. PayTabs receives major currency units; the adapter never multiplies by 100 and never uses PHP floating-point arithmetic.

The initial `tran_ref` is stored as the provider checkout/intention reference. A timeout is persisted as `unknown`; HTTP 200 alone is not a payment confirmation.

## Callback and browser return

`POST /api/v1/webhooks/paytabs` accepts the server-to-server callback. The controller preserves the raw body and verifies the `Signature` header as `HMAC-SHA256(raw_body, server_key)` using a timing-safe comparison. It then validates profile, cart, transaction type, amount, currency, deduplication, and local attempt identity before invoking the shared finalization use case.

`POST /payments/return/paytabs` handles the browser return. Return signatures use PayTabs' documented sorted, non-empty, URL-encoded form fields excluding `signature`, then HMAC-SHA256 with the server key. The browser return only renders an informational result; it never changes payment state. The callback or authoritative inquiry remains the confirmation source.

## Status and inquiry

Only PayTabs `payment_result.response_status=A` is mapped to a successful payment. `D`, `C`, and `E` are failed; other statuses remain pending. Inquiry is `POST /payment/query` with `profile_id` and either `tran_ref` or `cart_id`, never both. Returned profile, cart/transaction reference, sale type, currency, and exact amount must match the selected local account and attempt.

Refunds, captures, voids, subscriptions, pricing, and other payment products are not part of this integration.

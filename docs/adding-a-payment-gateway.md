# Adding a payment gateway

1. Add the provider implementation under `app/Modules/PaymentGateways/Infrastructure/<Provider>` and implement `CheckoutGatewayInterface`.
2. Add provider-specific inquiry, webhook verifier/mapper, and controllers only for capabilities the provider supports.
3. Add `<Provider>GatewayPlugin.php` under `app/Modules/PaymentGateways/Providers`. Its `manifest()` must define the gateway code, schemas, capabilities, and service instances.
4. Add provider configuration and tests. Do not add provider conditionals to `GatewayRegistry`, `CreateHostedCheckout`, or `AdminGatewayAccountController`.
5. Register provider webhook/return routes from the plugin. The generic gateway-account admin routes are already registered by the payment-gateway module.
6. Add gateway-specific documentation and sandbox tests. Do not commit real credentials, tokens, or raw provider payloads.

The manifest schemas drive the admin form, required-field diagnostics, environment choices, and secret rotation. The account model stores encrypted credential/configuration JSON, so no gateway-specific account columns or migration are required for normal integrations.

The product boundary is always the authenticated OAuth client’s `product_id`. A product-system business identity is carried on payment intents as `source_subdomain`; Payment does not maintain a separate company registry.

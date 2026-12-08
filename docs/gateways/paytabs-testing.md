# PayTabs sandbox testing

Automated tests use Laravel HTTP fakes and never call PayTabs:

```bash
docker compose -f docker-compose.local.yml exec -T app php artisan test tests/Feature/PayTabsGatewayTest.php
```

Coverage includes regional checkout mapping, exact major-unit serialization, timeout classification, callback and return signature canonicalization, and authoritative inquiry amount/status mapping.

## External-client playground

For a real HTTP-level integration test, enable `INTEGRATION_PLAYGROUND_ENABLED=true` in local/sandbox only. In Docker local, the playground is enabled automatically and uses the internal Nginx service as its base URL. Open a product's **Integration playground** page, select an active API client, enter its one-time secret, request an OAuth token, create a payment intent, and create a hosted checkout. The page calls the real OAuth and product API routes; it does not call payment use cases directly.

The same page also has a local **Simulate PayTabs callback** step. It builds the callback from the stored payment attempt, signs the raw JSON with the encrypted PayTabs server key on the server, and sends it over HTTP to the real `/api/v1/webhooks/paytabs` route. Use `Approved` to test finalization, `Declined` to test failure, and `Send invalid signature` to test rejection. This validates the callback/finalization lifecycle locally; it is not a substitute for a real PayTabs sandbox callback.

The client secret is sent only for the token request and is not stored or logged. The access token remains in browser memory for the page session and is not displayed in the response panel. Disable the playground in production unless a controlled, approved test environment explicitly requires it.

## Manual sandbox flow

1. Create or obtain a PayTabs test merchant profile, its `profile_id`, and server key. Do not use live credentials or real card details.
2. Start the isolated stack and apply migrations:

   ```bash
   docker compose -f docker-compose.local.yml up -d --build
   docker compose -f docker-compose.local.yml exec app php artisan migrate
   ```

3. Sign in at `http://localhost:18080/login`, open the global **Gateway Accounts** page, and create/assign a PayTabs sandbox account. The playground sends the product system's `source_subdomain` with the payment intent; it is not registered in Payment.
4. Add the PayTabs sandbox profile, select its actual region, configure currencies/payment methods, and assign it to the product. The server key is entered once and is not displayed again.
5. Create an OAuth client, request a token with `payment-intents:create` and `payment-intents:checkout`, then create a payment intent and request checkout using `gateway=paytabs`.
6. Open the returned `checkout_url`. PayTabs must reach the callback URL publicly over HTTPS; localhost is suitable only for adapter tests.
7. For a real provider checkout, set `PAYTABS_WEBHOOK_URL` and `PAYTABS_REDIRECTION_URL` to publicly reachable HTTPS URLs that route to this application. PayTabs rejects the local Docker URL (`engaz.payment`) as an invalid callback URL. Complete a provider sandbox payment and verify one callback event, one transaction, status history, and outbox event.
8. Replay the callback and confirm it is a duplicate without a second transaction.
9. Tamper with the raw body/signature or change cart amount, currency, profile, or `tran_type`; the evidence must be rejected.
10. Use investigation/reconciliation to query by `tran_ref`. A provider-only result must not create a local payment.

The browser return page is informational only. A successful-looking return without a verified callback must not mark the payment successful.

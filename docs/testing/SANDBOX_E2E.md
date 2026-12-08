# Sandbox E2E

Provider sandbox E2E is opt-in and separate from pull-request CI. It requires
dedicated Paymob/PayTabs test merchant accounts, test-only OAuth credentials,
and a publicly reachable HTTPS callback endpoint. No credentials are committed.

## Deterministic mode

Use Laravel HTTP fakes for provider responses, the isolated MySQL/Redis stack,
and a test CRM receiver. Verify the intent, attempt, status history,
transaction, outbox, and notification records.

## Provider mode

1. Start the isolated environment.
2. Configure a test product and OAuth client.
3. Configure a sandbox merchant account and product assignment.
4. Create an intent and hosted checkout through the external-client flow.
5. Complete a provider-supported test payment.
6. Verify the authenticated callback, inquiry evidence, local transaction, and
   signed CRM notification.

If credentials or a reachable callback are unavailable, the result is
`BLOCKED`, never `PASSED`. Browser return data alone cannot finalize payment.

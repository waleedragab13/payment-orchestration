# Payment operations runbook

## First response

1. Open the product-scoped investigation page and record the payment public ID, attempt status, provider reference, and correlation/request ID.
2. Do not use the browser redirect as proof of payment. Check verified webhook evidence or run reconciliation/inquiry.
3. For `unknown`, `processing`, or `pending`, allow the scheduled recovery worker to run, or use a bounded reconciliation window.
4. Resolve only when provider evidence matches the configured merchant integration, currency, and exact amount.

The dashboard displays product-scoped counts for pending payments, stale attempts, failed inbound webhook processing, failed/dead-letter outbound deliveries, and unresolved reconciliation items. These are indicators only; payment state changes still require the recovery/reconciliation workflows.

## Webhook failures

Webhook events are deduplicated by provider event ID or payload fingerprint, verified before processing, and retained with processing attempts and safe errors. Retry only events that are still signature-verified and product-scoped. Outbound product webhooks use HTTPS-only destinations, no redirects, SSRF checks, HMAC signatures, bounded retries, and a dead-letter state.

## Queues and schedules

- `payment-recovery`: stale-attempt recovery and reconciliation jobs.
- `outbound-webhooks`: signed product callback delivery.
- Every 10 minutes: stale-attempt scan.
- Every 15 minutes: pending-payment recovery scan.
- Every minute: pending outbox dispatch.

Inspect `payment_webhook_events`, `reconciliation_items`, `outbox_messages`, and `webhook_deliveries` before manually changing anything. Financial rows are retained; corrections require an approved compensating workflow.

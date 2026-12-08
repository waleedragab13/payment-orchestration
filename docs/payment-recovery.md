# Uncertain payment recovery

Gateway timeouts and ambiguous 408/429/5xx responses leave the attempt in `unknown`; they are never converted to success from a redirect or client retry alone.

`ScanStalePaymentAttemptsJob` dispatches `RecoverUncertainPaymentsJob`. Recovery requires authoritative provider evidence whose transaction reference, integration, currency, and exact amount match the local attempt. A successful result creates the immutable local transaction idempotently and emits the recovery outbox event. A failed result finalizes the attempt as failed. Pending or mismatched evidence remains unresolved for operations review.

Operators use the product investigation page to inspect attempts, status history, webhook evidence, and local transactions. Verified failed/verified webhook events can be retried with `webhooks.retry`; the server rechecks product ownership, active gateway assignment, and the stored verified payload.

No refund, reversal, subscription, or fake-success path is implemented in Sprint 06.

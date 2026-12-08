# Payment monitoring

Monitor counts and age for:

- payment attempts in `unknown`, `processing`, or `pending`;
- reconciliation items with `resolution = unresolved`;
- webhook events in `failed` or repeatedly processing states;
- outbox messages and webhook deliveries in `failed` or `dead_letter`;
- provider inquiry timeout/5xx rates and queue failures.

Alert on growth or age thresholds appropriate to the product SLA. Logs and metrics must contain IDs, statuses, and correlation IDs only; never bearer tokens, client secrets, gateway credentials, card data, HMACs, or raw provider payloads.

Production deployment still requires sandbox/live credential separation, secret-manager custody, HTTPS termination, queue workers, scheduler execution, and an alert destination. No live Paymob verification was run in this repository.

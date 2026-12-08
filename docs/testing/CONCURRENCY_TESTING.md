# Concurrency testing

PHPUnit process parallelism alone is not evidence of lock safety. The required
harness sends independent HTTP requests to the same isolated Laravel/MySQL
environment.

The planned helper is `docker/test/concurrency.sh`. It will require a test API
base URL and a bearer token created for a test-only product client, then send
twenty requests with the same idempotency key while preserving response bodies.
It must only target `docker-compose.test.yml`.

Required assertions:

- one logical intent for twenty identical requests;
- no more than one local checkout attempt for one checkout key;
- duplicate signed webhooks produce one logical finalization/outbox event;
- a later pending/failure event cannot regress a verified success;
- a provider timeout remains `unknown` and is eligible for inquiry rather than
  being blindly retried.

No passing race result is claimed until this harness has been executed.

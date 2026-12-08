# Isolated test environment

`docker-compose.test.yml` is a separate Compose project with its own MySQL and
Redis volumes. It has no fixed host ports and does not reuse the local Compose
volumes.

## Commands

```bash
docker compose -f docker-compose.test.yml up -d mysql redis
docker compose -f docker-compose.test.yml run --rm app php artisan migrate:fresh --force
docker compose -f docker-compose.test.yml run --rm app php artisan test -c phpunit.mysql.xml
docker compose -f docker-compose.test.yml run --rm app vendor/bin/pint --test
docker compose -f docker-compose.test.yml down -v
```

The test database is `engaz_payment_test`; CI must inject any non-placeholder
secrets. SQLite is not used for database integration tests because migrations
and required locking/decimal semantics are MySQL-specific.

The worker uses Redis and can be started for outbox tests:

```bash
docker compose -f docker-compose.test.yml up -d mysql redis worker
```

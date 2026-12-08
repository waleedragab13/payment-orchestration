# Testing and quality

Sprint 07 uses a test environment that is separate from the local development
database.

## Quick start

```bash
docker compose -f docker-compose.test.yml up -d mysql redis
docker compose -f docker-compose.test.yml run --rm app php artisan migrate:fresh --force
docker compose -f docker-compose.test.yml run --rm app php artisan test -c phpunit.mysql.xml
docker compose -f docker-compose.test.yml down -v
```

The `down -v` command removes only the project-scoped test volume. Never use
the test compose file with production or staging credentials.

Provider contract tests use Laravel HTTP fakes. Provider sandbox tests are
opt-in and are not part of pull-request CI.

See the audit, matrix, environment, concurrency, sandbox, security, CI, and
results documents in this directory.

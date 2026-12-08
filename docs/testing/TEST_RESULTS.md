# Test results

Updated 2026-11-03. Only commands actually run in the current workspace are
listed as passed.

## Sprint 08 closure run

| Classification | Command/scope | Result | Notes |
| --- | --- | --- | --- |
| Passed | `docker compose -f docker-compose.test.yml run --rm app php artisan test -c phpunit.mysql.xml` | 66 tests / 185 assertions | Isolated MySQL suite passed, including Sprint 08 gateway-account lifecycle/security, OAuth, payment core, Paymob/PayTabs, reliability, and Sprint 07 security/state tests. |
| Passed | `docker compose -f docker-compose.test.yml run --rm app php artisan test` | 51 tests / 164 assertions | Default PHPUnit path also passed; the reported 10 CSRF/Passport failures were not reproducible. |
| Passed | `docker compose -f docker-compose.test.yml run --rm app vendor/bin/pint --test` | 306 files | Passed after mechanical formatting of the Sprint 08 additions. |
| Passed | PHP lint in the PHP 8.3 test container | All scanned app/config/route/migration/test PHP files | No syntax errors. |
| Passed | `php artisan route:list` | Gateway catalog/account routes registered | Fortify, Passport, API, product, gateway, webhook, and return routes registered. |
| Passed | `php artisan migrate:status` in isolated test DB | All migrations applied | Dedicated `engaz_payment_test` database only. |
| Passed | `npm run type-check && npm run build` | Passed | TypeScript and production build completed; `FRONTEND_BUILD_OK` emitted. |
| Passed | `git diff --check` | Passed | No whitespace errors. |
| Partial | Headless Chrome against local Nginx `/login` | Passed | `200 OK`; Inertia `Auth/Login` rendered. Authenticated dashboard/checkout flows were not run because the local migration ledger is inconsistent. |
| Not executed | Real Paymob/PayTabs sandbox E2E | Not executed | No dedicated test credentials or public HTTPS callback were configured. |
| Not executed | Genuine 20-request concurrency suite | Not executed | Opt-in harness exists; no race result is claimed. |

## Legacy failure reproduction audit

The reported 10 legacy failures were not reproducible from the current working
tree. The current login test group and all 9 Passport OAuth tests passed through
the actual web/CSRF and OAuth middleware, so there are no current exception
traces to attach to those reported cases. They are classified as a stale
historical report or obsolete test-environment setup, not an active application
defect. No security control was disabled.

One separate startup timing failure was reproduced when the app test container
ran before MySQL readiness:

```text
SQLSTATE[HY000] [2002] Connection refused
Connection: mysql, Host: mysql, Port: 3306, Database: engaz_payment_test
```

After the Compose health check completed, the same suite passed. This is an
environment/readiness defect and is handled by the isolated Compose health gate.

| Classification | Command/scope | Result | Notes |
| --- | --- | --- | --- |
| Passed | `docker compose -f docker-compose.test.yml run --rm app php artisan test -c phpunit.mysql.xml` | 66 tests / 185 assertions | Full isolated MySQL suite passed, including Sprint 08 and prior regression coverage. |
| Passed | PHP syntax checks on modified PHP files | Passed | No syntax errors were reported. |
| Passed | `npm run build` | Passed | Frontend production build completed. |
| Passed | `git diff --check` | Passed | No whitespace errors in the inspected diff. |
| Not used | Feature tests through the local app container | Not used | The local container environment overrides PHPUnit’s SQLite setting; the isolated MySQL project is the required database-test path. |
| Not executed | Real Paymob/PayTabs sandbox E2E | Not executed | Requires dedicated test credentials and reachable HTTPS callbacks. |
| Not executed | Genuine 20-request concurrency suite | Not executed | The opt-in harness exists, but no passing race result is claimed yet. |

Historical note: an earlier diagnostic run accidentally used the local
development database with `RefreshDatabase` and cleared local development
rows. The dedicated Compose project and explicit MySQL configuration are meant
to prevent a repeat. No production or staging database was targeted.

# Sprint 08 test results

This file records the Sprint 08 verification commands and their actual result. Commands that require PHP run in the isolated Docker test app because the host does not provide PHP/Composer.

## Automated checks

| Check | Command | Result |
| --- | --- | --- |
| PHP syntax | `docker compose -f docker-compose.test.yml run --rm app sh -lc 'find app database/migrations tests -type f -name "*.php" -print0 \| xargs -0 -n1 php -l'` | Passed; no syntax errors |
| Frontend type-check | `npm run type-check` | Passed |
| Frontend production build | `npm run build-only` | Passed |
| Focused lifecycle/security suite | `php artisan test -c phpunit.mysql.xml tests/Feature/GatewayAccountManagementTest.php tests/Feature/IdentityAccessProductsTest.php tests/Feature/UserCreationAccessTest.php` | Passed; 16 tests / 65 assertions |
| Full isolated MySQL suite | `php artisan test -c phpunit.mysql.xml` | Passed; 66 tests / 185 assertions |
| Default suite | `php artisan test` | Passed; 51 tests / 164 assertions |
| Formatting | `vendor/bin/pint --test` | Passed; 306 files |
| Route registration | `php artisan route:list` | Passed; global gateway catalog/account routes registered |
| Migration status | `php artisan migrate:status` | Passed; Sprint 08 migration ran in the isolated test database |
| Diff hygiene | `git diff --check` | Passed |

## External checks

- Paymob sandbox E2E: NOT EXECUTED; no valid sandbox credentials/public callback environment were supplied.
- PayTabs sandbox E2E: NOT EXECUTED; no valid sandbox credentials/public callback environment were supplied.
- Browser-level authenticated CRUD/checkout: NOT EXECUTED in this Sprint 08 pass; local authenticated browser verification remains dependent on a consistent local database ledger.
- Live financial transactions: NOT EXECUTED.

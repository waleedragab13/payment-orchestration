# Test matrix

| Area | Test class/suite | Environment | Expected evidence | Status |
| --- | --- | --- | --- | --- |
| Money | `tests/Unit/MoneyTest.php` | PHP only | Exact string arithmetic and validation | Existing |
| State machine | `tests/Unit/PaymentIntentDomainTest.php` | PHP only | Allowed/denied transitions and provider evidence | Existing; expand |
| Paymob contract | `tests/Feature/PaymobGatewayTest.php` | Laravel + HTTP fake | Request shape, amount conversion, HMAC | Existing; expand |
| PayTabs contract | `tests/Feature/PayTabsGatewayTest.php` | Laravel + HTTP fake | Regional request, signature separation, inquiry | Existing; expand |
| Reliability | `tests/Feature/Sprint06ReliabilityTest.php` | Laravel + HTTP fake | Inquiry and SSRF policy | Existing |
| Payment core | `tests/Feature/PaymentCoreTest.php` | MySQL 8 test DB | Idempotency, outbox, rollback | Existing; isolated run required |
| OAuth/product isolation | `tests/Feature/IntegrationsOAuthTest.php` | MySQL 8 test DB | Client mapping and scope enforcement | Existing; matrix expansion required |
| Admin/RBAC | `tests/Feature/*Access*Test.php` | MySQL 8 test DB | Policy and product context boundaries | Existing; matrix expansion required |
| Concurrency | `docker/test/concurrency.sh` | HTTP + MySQL 8 test DB | Simultaneous request result counts | New harness; opt-in |
| Sandbox E2E | `tests/E2E` procedure | Dedicated sandbox | Provider callback and CRM notification evidence | Blocked/opt-in |

Unexecuted and blocked work is intentionally labelled as such.

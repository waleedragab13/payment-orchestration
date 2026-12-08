# Gateway account management

Gateway accounts belong to Engaz, not to an individual product. Products receive only an active routing assignment and supported-currency eligibility through `product_payment_gateway_accounts` and `gateway_account_currencies`.

## Administration surface

- `GET /admin/gateways` shows the installed plugin catalog and account counts.
- `GET /admin/gateway-accounts` lists accounts with non-secret filters and masked credential status.
- `POST /admin/gateway-accounts` creates an account from the selected plugin manifest.
- `GET/PUT /admin/gateway-accounts/{account}` shows or edits non-secret metadata/configuration.
- `PUT /admin/gateway-accounts/{account}/assignments` changes product and currency routing eligibility.
- `POST /admin/gateway-accounts/{account}/rotate` rotates one declared secret credential.
- `POST /admin/gateway-accounts/{account}/status` activates, deactivates, or suspends an account.
- `POST /admin/gateway-accounts/{account}/diagnose` runs bounded local checks only.

All routes use the human `web` session, active-user middleware, policy authorization, and append-only audit records. Product routes do not expose these operations.

## Roles

Platform Admin and Super Admin can perform all implemented account actions. Security Admin can view the catalog and masked account details. Operations Admin can perform operational account actions. Product Admin has no gateway-account permission, even when the user is assigned to that product.

## Account lifecycle

Creation validates the plugin's declared credentials/configuration schema, stores credentials using Laravel encryption, and optionally creates product/currency assignments. Editing never accepts secret replacement; rotation is explicit. Deactivation removes an account from new resolver selection while preserving payment-attempt references and historical evidence. Accounts are not hard-deleted.

The UI is manifest-driven. A new plugin supplies its schema and optional diagnostics through its own `GatewayPlugin`; Payment Core and this controller do not branch on provider names.

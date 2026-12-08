# Gateway plugin architecture

Payment gateways are discovered from `app/Modules/PaymentGateways` by classes ending in `GatewayPlugin.php`. A plugin is the only gateway-specific composition point.

Each plugin publishes a `GatewayManifest` containing:

- stable gateway code and display name;
- checkout adapter and supported capabilities;
- credential/configuration schemas used by the admin UI and diagnostics;
- optional inquiry, webhook verification, payload mapping, webhook route, and return route services.
- optional supported currencies/regions and a safe local diagnostics service.

The core registry, checkout use case, gateway-account administration, product assignment, and public manifest endpoint consume these contracts. They do not branch on Paymob, PayTabs, or any future gateway code.

Gateway credentials and configuration are encrypted at rest. Public responses expose field names and non-secret configuration only; secrets are shown only at create/rotate time and are never logged.

Provider webhook controllers remain inside the provider module because signature parsing and payload mapping are provider-specific. They resolve accounts through the generic `GatewayAccountResolver` and hand verified evidence to the shared payment finalization use case.

Adding a gateway should not require edits to the core registry, checkout use case, admin gateway controller, migrations, or payment state machine. The global account UI renders the plugin's schemas and never contains provider-specific credential branches.

# Authorization and Product Isolation

## Model

Authorization has two dimensions:

1. **Global capability** — reserved for Super Admin and tightly controlled global permissions.
2. **Product context** — the product(s) to which a human or machine identity is explicitly assigned.

Spatie Laravel Permission is the planned RBAC implementation, using a consistent product/team context model. The exact team strategy is finalized during dependency and schema work; the invariant is that role lookup, query scoping, and action checks all use the same explicit product context.

## Expected roles

- Super Admin — global access, not assignable by product administrators.
- Product Admin — administers one or more assigned products.
- Product Finance — payment/refund/transaction operations for assigned products.
- Product Viewer — read-only access for assigned products.
- Custom roles — product-scoped permission bundles subject to protected-permission rules.

A user may be Finance for CRM and Viewer for HRM. An assignment to CRM never authorizes access to Navi.

## Enforcement rules

- Scope queries by product before fetching records.
- Check policies for the requested action after scoping.
- Apply the same rules to exports, direct IDs/ULIDs, refunds, gateway accounts, webhook history, and audit views.
- Reject arbitrary product IDs from product API callers.
- Never permit ordinary administrators to grant global permissions or Super Admin access.
- Clear product context at request/job boundaries; queue jobs carry an explicit context ID.
- Test both allowed and denied paths, including cross-product direct-record access.

Frontend visibility is convenience only. Backend policies and query scopes remain authoritative.

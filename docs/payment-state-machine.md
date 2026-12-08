# Payment Intent State Machine

| Current | Allowed next state | Conditions |
| --- | --- | --- |
| `created` | `processing` | An orchestration workflow has begun; no provider call is implemented here. |
| `created` | `cancelled` | No active provider attempt exists. |
| `created` | `expired` | Expiry time has passed and no active provider attempt exists. |
| `created` | `failed` | Trusted provider evidence only; no such provider flow exists in Sprint 04. |
| `processing` | `succeeded` | Trusted provider evidence only. |
| `processing` | `failed` | Trusted provider evidence only. |
| `processing` | `cancelled` | Only when cancellation safety is established and no active attempt exists. |
| `processing` | `expired` | Only when expiry safety is established and no active attempt exists. |
| `succeeded`, `failed`, `cancelled`, `expired` | none | Terminal states cannot be reopened or mutated. |

The domain entity enforces this policy. Application use cases lock the intent row, check active attempts, persist status history, and write the matching outbox event in one transaction. A caller cannot mark an intent successful through the Sprint 04 API.

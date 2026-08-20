# 0001: Clean architecture boundaries for the case domain

Status: Accepted

## Context

FlowOps enforces real business rules around case workflow (which
transitions are legal from which state) and SLA calculation (deadlines,
breach detection, at-risk thresholds). Those rules need to be correct,
testable without a database, and safe to change without hunting through
controllers, model observers, and jobs to find every place a status gets
touched.

A single fat Eloquent model with a handful of scopes would be faster to
write initially, but every rule about legal transitions would either live
in the model (mixing persistence concerns with business rules) or leak
into controllers and jobs (duplicated and inconsistent).

## Decision

Split the backend into four layers with one dependency direction: Domain
(framework-free business rules), Application (use case orchestration,
transaction boundaries, ports), Infrastructure (Eloquent, repositories,
adapters implementing those ports), Interfaces (HTTP controllers, console
commands, queue jobs, all thin).

`OperationalCase` is the aggregate root. It exposes behavior
(`assignTo`, `start`, `escalate`, `resolve`, `reopen`, `close`,
`markSlaBreached`), never a public setter for status. Domain events
(`CaseCreated`, `CaseAssigned`, ...) are recorded internally and pulled by
the Application layer after a successful operation.

Repository interfaces (`CaseRepository`) live in Domain because Domain is
the layer with an opinion about what persistence must provide. Eloquent
models live in Infrastructure and are never the thing Domain code
operates on, a mapper translates between the two.

## Consequences

Domain tests run in milliseconds with no framework bootstrap
(`tests/Unit/Domain`). Every workflow rule lives in exactly one file.
Swapping the persistence layer would mean writing a new
`CaseRepository` implementation, not touching business rules.

The cost is real: more files, more indirection than a single model would
need. This is applied only to the case aggregate, which has invariants
worth protecting. Comments, activity entries, and exports do not get the
same treatment, they are simple Eloquent writes because there is nothing
to protect there. Applying this pattern to every table in the schema
would be needless ceremony.

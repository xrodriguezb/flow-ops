# Architecture

This document explains how FlowOps is put together: the dependency direction inside
the backend, how a request or a background job moves through the system, and the
reasoning behind a handful of decisions that would come up in a walkthrough.

## Backend dependency direction

The backend follows a pragmatic version of Clean Architecture. Four layers, one
direction of dependency:

```mermaid
flowchart TD
    HTTP["Interfaces (HTTP controllers, Form Requests, Resources, error handling)"]
    CLI["Interfaces (Console commands, Queue jobs)"]
    APP["Application (Commands, Handlers, Queries, DTOs, ports)"]
    DOM["Domain (OperationalCase, value objects, events, domain exceptions)"]
    INFRA["Infrastructure (Eloquent models, mappers, repositories, adapters)"]

    HTTP --> APP
    CLI --> APP
    APP --> DOM
    INFRA -.implements ports defined by.-> APP
    INFRA -.implements ports defined by.-> DOM
```

Domain has no arrow pointing out of it. It does not know Interfaces or
Infrastructure exist. `App\Domain\Cases\Entities\OperationalCase` has zero
`use` statements pointing at Illuminate anything, no Eloquent, no HTTP, no
queue. The one exception is Carbon, which is treated here as a plain date
library rather than part of the framework, the same way you would treat
any other well behaved value-type package. If Carbon disappeared tomorrow
the fix would be a `DateTimeImmutable` wrapper, not a rewrite of business
rules.

Infrastructure depends on Domain and Application, never the other way round.
`EloquentCaseRepository` implements `App\Domain\Cases\Contracts\CaseRepository`,
an interface Domain defines and Infrastructure is required to satisfy. Swapping
Postgres for something else would mean writing a new class behind that same
interface, no code in Domain or Application would change.

Why keep this boundary in a project this size? Two reasons that show up in
practice, not just in theory:

- The domain tests (`tests/Unit/Domain`) run in milliseconds with no database,
  no HTTP kernel, no container boot. They test the actual business rules,
  not Laravel's ability to run a test.
- Every place a workflow rule needs to change, there is exactly one file to
  open: `OperationalCase`. It is not spread across a controller, a job, and
  a model observer.

The trade-off is real: there is more ceremony than a single fat Eloquent
model with a few scopes. For a case management platform with actual business
rules around transitions and SLAs, that ceremony buys something. For a
five-field CRUD resource it would not, and this repository does not apply
the same rigor to `case_comments`, comments are a couple of Eloquent
inserts because there is no invariant to protect there.

## Backend organization

```text
backend/app/
├── Domain/
│   ├── Cases/
│   │   ├── Entities/OperationalCase.php
│   │   ├── ValueObjects/{CaseId,CaseSla}.php
│   │   ├── Events/{CaseCreated,CaseAssigned,...}.php
│   │   ├── Exceptions/{InvalidCaseTransition,...}.php
│   │   ├── Enums/{CaseStatus,CasePriority,CaseSlaState}.php
│   │   └── Contracts/CaseRepository.php
│   ├── Users/Enums/UserRole.php
│   └── Shared/{Uuid,UserId}.php
│
├── Application/
│   ├── Cases/
│   │   ├── Commands/          (CreateCaseCommand, AssignCaseCommand, ...)
│   │   ├── Handlers/          (CreateCase, AssignCase, DetectSlaBreaches, ...)
│   │   ├── Queries/DTOs/      (CaseFilters, CaseListItem, CaseDetail)
│   │   └── Contracts/         (CaseQueryService, CaseEventPublisher, ...)
│   └── Shared/Contracts/      (TransactionManager, IdGenerator)
│
├── Infrastructure/
│   ├── Persistence/
│   │   ├── Eloquent/          (CaseRecord, UserRecord, OutboxMessageRecord, ...)
│   │   ├── Mappers/CaseMapper.php
│   │   └── Repositories/      (EloquentCaseRepository, EloquentCaseQueryService, ...)
│   ├── Messaging/EloquentCaseEventPublisher.php
│   └── Providers/DomainServiceProvider.php
│
└── Interfaces/
    ├── Http/
    │   ├── Controllers/       (Cases/, Auth/, Exports/, Users/)
    │   ├── Requests/          (CreateCaseRequest, AssignCaseRequest, ...)
    │   ├── Resources/         (CaseResource, CaseListItemResource, ...)
    │   └── ErrorHandling/ApiExceptionRenderer.php
    ├── Console/Commands/      (DetectCaseSlaBreaches, ProcessOutboxMessages, ...)
    └── Queue/Jobs/            (NotifyManagersOfEscalation, GenerateCasesExport, ...)
```

Queue jobs and console commands live under `Interfaces` next to HTTP
controllers on purpose. A queue job is a driving adapter exactly like a
controller is, something outside the application decided to call in, the
job just happens to be triggered by a queue worker instead of a browser.
Both translate their input into an Application command and let a handler do
the work.

### Why controllers stay thin

A controller's job, everywhere in this codebase, is: authenticate, authorize,
validate, translate into an Application command, invoke, serialize the
response. `AssignCaseController` is representative:

```php
public function __invoke(AssignCaseRequest $request, CaseRecord $case, AssignCase $handler, CaseQueryService $queryService): CaseResource
{
    $handler->handle(new AssignCaseCommand(
        caseId: CaseId::fromString($case->id),
        agentId: UserId::fromString($request->validated('agent_id')),
        assignedBy: UserId::fromString($request->user()->id),
    ));

    return new CaseResource($queryService->find(CaseId::fromString($case->id)));
}
```

No business rule appears here. If a controller starts accumulating `if`
statements about case state, that logic is misplaced, it belongs in
`OperationalCase` or in the handler.

### Why Eloquent stays in Infrastructure

`CaseRecord` is a normal Eloquent model, `guarded = []`, relationships,
casts, nothing unusual. It is deliberately not the thing `OperationalCase`
methods operate on. `CaseMapper` is the only place that knows both shapes
exist:

```mermaid
flowchart LR
    A[OperationalCase] -->|CaseMapper::toAttributes| B[array]
    B --> C[CaseRecord::updateOrCreate]
    C -->|CaseMapper::toDomain| A
```

This has a real cost: two representations of a case, kept in sync by hand
in one file. It buys the ability to change how a case is stored, add a
cache layer, add a second read replica, without ever touching
`OperationalCase`. Reads bypass the aggregate entirely, `CaseQueryService`
queries `CaseRecord` directly and returns read-only DTOs
(`CaseListItem`, `CaseDetail`). Reconstructing a full aggregate to render a
paginated list nobody is about to mutate would be wasted work, this is a
deliberate CQRS-lite split: writes go through the aggregate and enforce
invariants, reads go straight to Eloquent because a list view has none to
enforce.

### Repository interfaces are inward-facing ports

`CaseRepository` is defined in `Domain\Cases\Contracts` because Domain is
the layer with an opinion about what persistence must provide, get a case,
save a case, nothing else. Infrastructure supplies the implementation. This
is the classic hexagonal "port and adapter" pattern: the port is owned by
the inside of the hexagon, the adapter lives on the outside.

## Transaction boundaries

Domain entities never open a transaction, `OperationalCase::resolve()` has
no idea a database exists. Controllers never orchestrate multi-step
persistence either. The Application handler owns the boundary:

```php
$this->transactions->run(function () use ($command): void {
    $case = $this->cases->get($command->caseId);
    $case->resolve($command->resolvedBy, $command->resolution, CarbonImmutable::now());
    $this->cases->save($case);
    $this->events->publish($case->pullRecordedEvents());
});
```

`TransactionManager` is a port (`Application\Shared\Contracts`), implemented
by `EloquentTransactionManager` which just calls `DB::transaction()`. If
anything inside the closure throws, the case update, the activity row, and
the outbox row all roll back together. Nothing is left half committed.

## Async processing

### Transactional Outbox

FlowOps does not have a message broker. It has one small, deliberate
outbox: `outbox_messages`, written to in the same transaction as the domain
state change, drained later by a separate scheduled command
(`outbox:process`). See [ADR 0005](adr/0005-transactional-outbox.md) for the
full reasoning and the exact failure modes this handles.

```mermaid
sequenceDiagram
    participant Client
    participant Handler as EscalateCase handler
    participant DB as Postgres (one transaction)
    participant Scheduler as outbox:process (every minute)
    participant Queue as Redis queue
    participant Job as NotifyManagersOfEscalation

    Client->>Handler: POST /cases/{id}/escalate
    Handler->>DB: update case status
    Handler->>DB: insert case_activities row
    Handler->>DB: insert outbox_messages row
    DB-->>Handler: commit
    Handler-->>Client: 200 OK (no wait on notification)

    Scheduler->>DB: select unprocessed outbox rows
    Scheduler->>Queue: dispatch NotifyManagersOfEscalation
    Scheduler->>DB: mark row processed_at
    Queue->>Job: run on notifications queue
    Job->>Job: send mail notification (idempotent, ShouldBeUnique)
```

The HTTP request returns as soon as the transaction commits. Notification
delivery is not on that critical path.

Delivery is **at-least-once**, not exactly-once. `outbox:process` can
dispatch the same row twice if it crashes between marking a row processed
and the process actually finishing (or under a rare race if two instances
ran at once, though `withoutOverlapping()` and `onOneServer()` on the
schedule keep that from happening in normal operation). The safety net is
at the consumer: both notification jobs implement `ShouldBeUnique`, keyed
on the outbox message id, so a duplicate dispatch does not produce a
duplicate email. This is tested directly in
`tests/Feature/Interfaces/Queue/NotifyManagersOfEscalationTest.php`.

### SLA breach detection

```mermaid
sequenceDiagram
    participant Scheduler as cases:detect-sla-breaches (every 5 min)
    participant Query as CaseQueryService
    participant DB as Postgres
    participant Case as OperationalCase

    Scheduler->>Query: idsPastSlaDeadline(now)
    Query->>DB: open cases, sla_due_at <= now, sla_breached_at is null
    loop each case id, its own transaction
        Scheduler->>Case: repository.get(id)
        Scheduler->>Case: markSlaBreached(now)
        Scheduler->>DB: save + write activity + outbox row
    end
```

Each case is breached in its own transaction. If breaching case #4 out of
50 throws, cases #1 through #3 already committed and stay breached, #5
onward still get processed. A case already breached by a concurrent run
raises `SlaAlreadyBreached`, caught and skipped rather than treated as a
failure, see [ADR 0007](adr/0007-sla-processing.md).

### Case exports

`POST /api/v1/case-exports` returns `202 Accepted` immediately and queues
`GenerateCasesExport` on a dedicated `exports` queue with its own Horizon
supervisor (longer timeout, no automatic retry, a bad export should surface
as `failed` on the export record, not silently retry and duplicate work).
The job streams matching cases in chunks of 500 rather than materializing
the whole result set.

## Horizon and the Scheduler

Horizon supervises three logical queues: `default`, `notifications`, and
`exports`, the last on its own supervisor with a longer per-job timeout.
Locally Horizon is open (`local` environment convenience), everywhere else
`Gate::define('viewHorizon', ...)` restricts it to admins.

The scheduler (`routes/console.php`) runs two jobs relevant to correctness
and one to housekeeping: `outbox:process` every minute,
`cases:detect-sla-breaches` every five minutes, `exports:clean-expired`
daily. All three use `withoutOverlapping()` so a slow run does not stack
another run on top of itself.

## Why Octane is not here

Octane keeps the framework booted in a long-lived worker process instead of
bootstrapping fresh on every request. That is a real performance win when
request bootstrap overhead is the actual bottleneck. Nothing here has
demonstrated that it is. Turning it on would also introduce a category of
bug this codebase does not currently have to think about: static state and
singletons leaking between requests inside the same worker, database
connections that need to be periodically recycled, memory that needs to be
watched over the life of a long process instead of a single request.

If profiling later showed request bootstrap dominating latency, the right
way to evaluate Octane is a dedicated branch (`perf/evaluate-octane`),
before/after benchmarks (requests per second, p50/p95 latency, memory
under sustained load), and an explicit look at anything in this codebase
that assumes a fresh process per request. That has not happened here, so
Octane stays out.

## Frontend

### Server state vs application state

TanStack Query owns everything that originates on the server: case lists,
case detail, activity, comments, exports. Pinia owns exactly one thing,
the authenticated session (`useAuthStore`). This is deliberate, not
accidental scope creep waiting to happen: a case fetched into a Pinia
store would immediately face a question TanStack Query already answers
correctly, when is this stale, who invalidates it, what happens on a 401.
Duplicating that logic in a store is how two sources of truth for the same
case end up disagreeing with each other after a mutation.

Local component state (`ref` inside a `<script setup>` component) handles
what belongs to a component and nothing else, dialog visibility, an
in-progress form field, a page number before it is committed to the query.

### Why the SLA countdown does not compute business truth

`useSlaCountdown` ticks every 30 seconds and recomputes a label like
"47 minutes remaining", but it only ever does arithmetic on a
server-supplied `due_at` timestamp and a server-supplied `state`
(`on_track` / `at_risk` / `breached` / `met`). It never independently
decides whether a case is at risk. If the backend's threshold for "at
risk" changes, this composable needs no change, it is just rendering a
countdown against a deadline the server already computed.

### Typed HTTP boundary

Components never call `axios` directly. `shared/api/httpClient.ts` centralizes
base URL, credentials, CSRF bootstrap, and turns every failed response into
one `ApiError` type with a status, a code, and details, matching the
backend's `{"error": {"code", "message", "details"}}` contract exactly.
Feature modules expose typed clients (`casesApi`, `exportsApi`, `usersApi`),
composables wrap those in TanStack Query. A component only ever imports a
composable.

### Authorization is UX, not security

`useCasePermissions` mirrors `CasePolicy` closely enough that the right
buttons show up for the right role. It is not a security boundary and does
not pretend to be, the backend re-checks every one of these on the actual
request. Hiding a button is a courtesy to the user, not a defense.

## Testing strategy in one paragraph

Domain rules are tested without Laravel booting at all
(`tests/Unit/Domain`). Persistence, the outbox, queue dispatch, and
authorization are tested against a real Postgres and a real Redis through
Feature tests, not sqlite standing in for Postgres. The frontend mirrors
that split, composables and components are tested with the HTTP layer
mocked (fast, deterministic), and one Cypress spec exercises the actual
login-to-resolution path against a running backend, plus one negative
authorization spec. See
[ADR 0004](adr/0004-testing-strategy.md) for the reasoning behind where
each kind of test lives.

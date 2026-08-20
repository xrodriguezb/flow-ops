# FlowOps

FlowOps is an internal operations platform for teams that receive, assign,
track, escalate, resolve, and close operational cases: billing disputes,
payment exceptions, support escalations, anything that needs a controlled
workflow, an SLA commitment, and a record of what happened and who did it.

## The problem

A team fielding operational issues needs more than a task list. Every case
has to move through a controlled set of states (you cannot resolve a case
that was never started), carries a time commitment that depends on its
priority, and needs an audit trail that survives the conversation that
created it. Manual tracking (a spreadsheet, a shared inbox) loses that
structure the moment more than one person touches it. FlowOps enforces the
workflow, the authorization rules, and the SLA math in one place, and
handles the slow parts (notifications, exports) without making anyone wait
on them.

## Technology stack

Backend: PHP 8.3, Laravel 11, PostgreSQL 16, Redis 7, Sanctum, Horizon,
Pest, PHPStan/Larastan, Pint.

Frontend: Vue 3, TypeScript, Composition API with `<script setup>`, Vite,
Vue Router, Pinia, TanStack Query, Axios, Tailwind CSS, Vitest, Vue Test
Utils, Cypress.

Infrastructure: Docker Compose for local development, GitHub Actions for
CI.

## Architecture overview

The backend follows a pragmatic Clean Architecture: Domain (framework-free
business rules), Application (use case orchestration and ports),
Infrastructure (Eloquent, repositories, adapters), Interfaces (HTTP,
console, queue). Dependencies point one way, inward:

```text
Interfaces (HTTP, Console, Queue)
        |
        v
   Application
        |
        v
     Domain
        ^
        |
  Infrastructure (implements the ports Domain and Application define)
```

The full explanation, with diagrams for the outbox flow and SLA breach
detection, is in [docs/architecture.md](docs/architecture.md). The
individual decisions worth defending on their own are in
[docs/adr](docs/adr): clean architecture boundaries, Sanctum SPA auth,
server state vs client state, the testing strategy, the transactional
outbox, Postgres and Redis as the only data stores, and SLA processing
rules.

### Backend organization

```text
backend/app/
├── Domain/           OperationalCase aggregate, value objects, events, exceptions
├── Application/      Commands, Handlers, Queries, DTOs, ports
├── Infrastructure/    Eloquent models, mappers, repository adapters
└── Interfaces/       HTTP controllers/requests/resources, console commands, queue jobs
```

### Frontend organization

```text
frontend/src/
├── app/           router, plugins (TanStack Query client), the authenticated shell
├── features/      auth, cases, exports, users, each with api/components/composables/types
└── shared/        HTTP client, reusable components, utils, shared types
```

### Authentication

Sanctum cookie-based SPA authentication. The frontend calls
`GET /sanctum/csrf-cookie`, then `POST /login`, both under Laravel's
session middleware. No token is ever handed to the frontend or stored in
localStorage, the session cookie is `httponly`. See
[ADR 0002](docs/adr/0002-sanctum-spa-authentication.md).

### Authorization

Laravel Policies (`CasePolicy`, `CaseExportPolicy`, `UserPolicy`) enforce
who can attempt an action. Three roles: Admin (broad access), Manager
(assign, escalate, reopen, close, plus everything an agent can do), Agent
(work cases assigned to them, comment, start and resolve their own
assignments). Domain rules and authorization rules are kept separate on
purpose: the domain decides whether a transition is legal at all (a
closed case cannot be resolved, regardless of who asks), the policy
decides whether this particular user is allowed to attempt it. A domain
failure is a 422 with a stable error code, an authorization failure is a
403. The frontend mirrors these rules in `useCasePermissions` purely to
decide which buttons to show, the backend re-checks everything on the
actual request.

### Server state vs application state

TanStack Query owns everything that comes from the server: case lists,
case detail, activity, comments, exports. Pinia owns exactly one thing,
the authenticated session. See
[ADR 0003](docs/adr/0003-server-state-vs-client-state.md).

### SLA behavior

Each priority carries a target resolution window (Low 72h, Normal 48h,
High 12h, Critical 4h). The deadline is fixed at case creation and does
not move on reassignment or escalation. A case stops accumulating active
SLA time once it is Resolved or Closed, Reopened cases resume evaluation
against the original deadline. At risk means open, not yet breached, and
at or below 25% of the total window remaining. The full rule, including
why reopening does not reset the clock, is in
[ADR 0007](docs/adr/0007-sla-processing.md).

### Async processing

Two scenarios never block the request that triggers them. Escalating a
case or breaching an SLA writes an outbox row inside the same transaction
as the state change, a scheduled command drains that outbox onto a Redis
queue, and a queued job sends the notification. Requesting a case export
returns `202 Accepted` immediately, a queued job generates the CSV on its
own queue with its own Horizon supervisor. Details and diagrams in
[docs/architecture.md](docs/architecture.md#async-processing).

### Transactional Outbox

One table, one processor command (`outbox:process`, every minute), two
consumers. Delivery is at-least-once, not exactly-once, both notification
jobs are idempotent (`ShouldBeUnique`, keyed on the outbox message id) to
absorb a duplicate dispatch safely. See
[ADR 0005](docs/adr/0005-transactional-outbox.md).

### Horizon

Three logical queues: `default`, `notifications` share a supervisor,
`exports` gets its own with a longer timeout. Open locally, restricted to
admins everywhere else via a Gate.

### Scheduler

`outbox:process` every minute, `cases:detect-sla-breaches` every five
minutes, `exports:clean-expired` daily. All three run
`withoutOverlapping()`.

### Testing strategy

Domain rules are tested with no Laravel bootstrap at all
(`backend/tests/Unit/Domain`). Persistence, the API, authorization, the
outbox, and queue behavior are tested against a real Postgres and a real
Redis (`backend/tests/Feature`), never sqlite. The frontend mirrors that
split: composables and components tested with the HTTP layer mocked
(fast, deterministic), one Cypress spec for the actual login-to-resolution
path, one for a negative authorization case. Reasoning in
[ADR 0004](docs/adr/0004-testing-strategy.md).

## Docker setup and running locally

Requires Docker and Docker Compose.

```bash
git clone https://github.com/xrodriguezb/flow-ops.git
cd flow-ops
make setup
```

`make setup` builds the images, starts Postgres and Redis, installs PHP
dependencies, generates an application key, runs migrations with the
seeders, and brings up every service. After that:

```bash
make up      # start everything
make down    # stop everything
```

The app runs at `http://localhost:8000` (API), the SPA dev server at
`http://localhost:5173`, Horizon at `http://localhost:8000/horizon`
(local environment only, restricted to admins elsewhere).

Seeded accounts (password `password` for all of them):

| Email | Role |
|---|---|
| `admin@flowops.test` | Admin |
| `manager@flowops.test` | Manager |
| `priya.manager@flowops.test` | Manager |
| `agent@flowops.test` | Agent |
| `jamal.agent@flowops.test` | Agent |
| `elena.agent@flowops.test` | Agent |

Seeded cases span every status and SLA state, including one already
breached and one healthy at the same priority, so the SLA indicator has
something real to render on first login.

## Running tests

```bash
make test            # everything
make test-backend    # Pest, against the real Postgres/Redis containers
make test-frontend    # Vitest
make lint            # Pint + ESLint
make analyse          # PHPStan + vue-tsc
make e2e              # Cypress, requires both dev servers running
```

Or directly, from each project directory:

```bash
cd backend && composer test && composer lint && composer analyse
cd frontend && npm run test && npm run typecheck && npm run lint && npm run build
```

## Git workflow

Work landed on `main` through short-lived feature branches, one coherent
unit of engineering work per branch (`feat/case-domain`,
`feat/authentication`, `feat/case-exports`, and so on), merged with
`--no-ff` to keep the branch structure visible in history. Commits inside
each branch are small enough to review individually: a domain rule and
its test, a persistence adapter and its integration test, an endpoint and
its feature test. `git log --oneline --graph` on this repository shows
that structure.

## Engineering trade-offs

- **Reads bypass the domain aggregate.** `CaseQueryService` queries
  Eloquent directly for listings and detail views, returning read-only
  DTOs. Reconstructing a full `OperationalCase` to render a page nobody is
  about to mutate would be wasted work. Writes always go through the
  aggregate.
- **The outbox is at-least-once, not exactly-once.** Correctness comes
  from idempotent consumers (`ShouldBeUnique` jobs), not from a dispatch
  guarantee the outbox does not actually provide. This is documented, not
  hidden.
- **Octane is intentionally out of scope.** No profiling has shown request
  bootstrap is the bottleneck. See
  [docs/architecture.md](docs/architecture.md#why-octane-is-not-here).
- **The 25% SLA at-risk threshold is a reasonable default, not a
  measured one.** No production data exists yet for this application to
  derive it from.
- **CasePolicy authorization mirrors the domain's own rules in places**
  (an agent can only resolve their own assignment, and only while it is
  in progress). That overlap is deliberate: the domain enforces what is
  legal, the policy enforces who may attempt it, keeping them separate
  makes each easy to reason about even where their conditions look
  similar.

## Known scope boundaries

- No password reset flow, no email verification. Out of scope for an
  internal tool with seeded accounts.
- No file attachments on cases or comments.
- No real-time updates (WebSockets). The frontend polls the export list
  while an export is in flight and otherwise relies on TanStack Query's
  normal refetch behavior.
- No pagination on the activity timeline or comments list, both are
  expected to stay small per case.
- Notifications are sent over the `log` mail driver in development, wiring
  a real transactional email provider is a configuration change
  (`MAIL_MAILER`), not a code change.

## Potential next steps

- Configurable SLA at-risk thresholds per priority, once real usage data
  exists to justify a specific number.
- A read model or materialized view for the case list if pagination
  performance ever becomes a real concern at higher case volume.
- Production observability: structured log shipping, request tracing, and
  an actual alert integration for queue backlog and failed jobs, sketched
  in [docs/architecture.md](docs/architecture.md) but not built here.
- Evaluate Octane on a dedicated branch if profiling ever shows request
  bootstrap dominating latency.

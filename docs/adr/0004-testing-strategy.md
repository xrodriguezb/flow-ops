# 0004: Testing strategy, by layer

Status: Accepted

## Context

Different parts of this system fail in different ways and need different
kinds of tests to catch that. A wrong SLA calculation is a pure logic bug,
no database needed to catch it. A missing foreign key constraint or a bad
authorization rule can only be caught by actually hitting Postgres and the
real HTTP stack. A regression in the login form's error handling is a
frontend concern the backend test suite cannot see at all.

## Decision

Match the test to what would actually catch the bug:

- **Domain unit tests** (`backend/tests/Unit/Domain`): `OperationalCase`
  and `CaseSla` tested directly, no Laravel bootstrap, no database.
  `Pest.php` only binds Laravel's `TestCase` to files under `Feature`, so
  these run as plain PHPUnit tests and stay fast enough to run on every
  save.
- **Feature tests** (`backend/tests/Feature`): everything that needs a
  real Postgres and a real Redis, persistence round-trips, API endpoints,
  authorization, the outbox, queue dispatch, rate limiting. `RefreshDatabase`
  runs against the actual Postgres database configured in
  `.env.testing`, never sqlite standing in for it, a constraint or a
  Postgres-specific query (`ilike`, `EXTRACT(EPOCH FROM ...)`) that sqlite
  would silently accept differently is exactly the kind of bug this setup
  is meant to catch.
- **Frontend unit and component tests** (Vitest, Vue Test Utils): stores,
  composables, and components tested with the HTTP layer mocked
  (`vi.mock` on the typed API client), fast and deterministic, they test
  what the component does with a given server response, not whether axios
  works.
- **One Cypress suite**: the actual login-to-resolution path against a
  running backend and frontend, plus one authorization negative case. Not
  a restatement of every unit test in browser form, just the path a
  demo or a smoke test would walk.

## Consequences

The domain suite is the fastest feedback loop and gets used constantly
while writing workflow logic, that is the point, tests were written
alongside `OperationalCase`, not after it. Feature tests take longer
(real database round trips) and catch a different class of bug. Cypress
is the slowest and narrowest by design, three specs, not thirty, because
its job is confidence in the one path that matters end to end, not
coverage.

No formal coverage percentage is enforced. Coverage is a symptom, not a
goal, a suite with 100% coverage and no assertion about the SLA at-risk
threshold would be worse than this one.

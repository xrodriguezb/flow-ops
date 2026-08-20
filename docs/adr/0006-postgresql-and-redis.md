# 0006: PostgreSQL and Redis as the only data stores

Status: Accepted

## Context

The application needs a relational store for cases and their history, and
something to back queues, Horizon, and rate limiting. Laravel makes
sqlite an easy default for local development and even easier for tests.

## Decision

PostgreSQL is the only supported database, in every environment,
including tests. Redis backs queues, Horizon, sessions, cache, and rate
limiting.

Two schema decisions lean on Postgres specifically rather than staying
database-agnostic: SLA state filtering uses
`EXTRACT(EPOCH FROM (sla_due_at - created_at))` to compute the at-risk
threshold in SQL, and case search uses `ilike` for case-insensitive title
matching. Neither has an sqlite equivalent worth maintaining in parallel.

## Consequences

Local development and CI both run against a real Postgres container
(`docker-compose.yml`, and the `postgres` service in
`.github/workflows/ci.yml`), never sqlite. A test that passes here has
actually exercised the constraints, indexes, and query behavior that
production uses. The classic failure mode this avoids: a foreign key
violation, a case-sensitivity difference, or a subtly different date
function that sqlite tolerates and Postgres does not, discovered for the
first time in production.

The cost is a slightly heavier local setup, Postgres and Redis both need
to be running (Docker Compose handles this in one command) rather than a
zero-config sqlite file. For an application whose whole premise is
correctness around workflow state and SLA timing, that trade is worth
it.

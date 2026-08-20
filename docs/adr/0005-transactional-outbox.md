# 0005: Transactional outbox for async side effects

Status: Accepted

## Context

Escalating a case needs to notify managers. Breaching an SLA needs to
notify managers too. Neither should block the HTTP request or the
scheduled command that triggered them, mail delivery (even queued) can be
slow or fail transiently. But dispatching a queue job directly inside the
same code path that updates the case has a real correctness problem: if
the database transaction that saves the case rolls back after the job was
already pushed to Redis, the job runs anyway and notifies managers about a
case change that never actually happened. If the job is dispatched
before the transaction commits and the worker picks it up faster than the
commit lands, the job can read stale data.

## Decision

Every case event that needs an async side effect gets two things written
inside the same database transaction as the state change: a
`case_activities` row (the human-readable timeline) and an
`outbox_messages` row (the fact that something happened, serialized). A
separate scheduled command, `outbox:process`, runs every minute, reads
unprocessed rows, and dispatches the corresponding queue job for each one.

```text
BEGIN
  update cases set status = 'escalated', ...
  insert into case_activities (...)
  insert into outbox_messages (...)
COMMIT

-- separately, on a schedule:
select * from outbox_messages where processed_at is null
-- for each: dispatch queue job, mark processed_at
```

## Consequences

Delivery is **at-least-once**, explicitly not exactly-once. A row can be
dispatched twice if the process crashes between marking it processed and
finishing, or in the small window of a race under concurrent runs
(mitigated but not eliminated by `withoutOverlapping()` and
`onOneServer()` on the schedule). The two notification jobs
(`NotifyManagersOfEscalation`, `NotifyManagersOfSlaBreach`) both implement
`ShouldBeUnique`, keyed on the outbox message id, so a duplicate dispatch
does not produce a duplicate email. This is the actual correctness
guarantee, not the outbox's dispatch-once behavior, which is best-effort.

This is a small, deliberately limited outbox, one table, one processor
command, two consumers. It is not a message bus and does not try to be.
If FlowOps needed a dozen event types fanning out to a dozen consumers
with ordering guarantees, this design would need to grow into something
closer to a real event store. Nothing here anticipates that need yet, so
nothing here builds for it.

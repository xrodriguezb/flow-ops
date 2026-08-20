# 0007: SLA deadline, breach detection, and at-risk rules

Status: Accepted

## Context

Every case priority carries a target resolution window (Low 72h, Normal
48h, High 12h, Critical 4h). The system needs one unambiguous rule for
when a case's deadline is, when it counts as breached, and when it counts
as at risk, computed in exactly one place so the API, the scheduled
detector, and the frontend countdown never disagree.

Several open questions needed a concrete answer: does reassigning or
escalating a case push the deadline back? Does a closed case keep
accumulating SLA time forever? Does reopening a case reset the clock?

## Decision

The deadline is fixed at case creation: `created_at + priority.targetHours()`,
computed once and never recalculated. Reassignment and escalation do not
move it, `CaseSla` takes `startedAt` (creation time) and the priority as
constructor arguments and derives `deadline()` from those alone.

A case only stops accumulating active SLA time once it is `Resolved` or
`Closed` (`CaseStatus::isOpen()` returns false for those two, true for
everything else, including `Reopened`). A resolved-then-reopened case
resumes live SLA evaluation against the same original deadline, it does
not get a fresh clock.

At risk is defined as: open, not yet breached, and the remaining time is
at or below 25% of the total window (`CaseSla::state()`). Breached is:
either explicitly marked (`markSlaBreached()` was called) or the deadline
has passed for a still-open case. A case that closes before ever
breaching is reported as `met` rather than carrying a stale `on_track`
state that no longer means anything once nobody can act on it.

Breach detection runs as a scheduled command every five minutes rather
than being computed lazily on every read, so a breach is a fact that gets
recorded (with a timestamp and a domain event) rather than only ever
being true "as of whenever someone happened to look."

## Consequences

One value object (`CaseSla`) is the only place this logic exists.
`EloquentCaseQueryService` reconstructs the same value object from stored
columns to render list and detail views, and the SLA filter
(`sla_state=at_risk`) replicates the same 25% threshold in a raw SQL
`whereRaw`, that duplication (Postgres SQL vs PHP) is deliberate, keeping
the filter as a database-level `WHERE` clause is what makes it possible to
paginate at-risk cases efficiently rather than pulling every open case
into PHP to filter in memory.

25% was picked as a reasonable default, not derived from any real
operational data (none exists yet for this project). It is easy to
change in one place if it turns out to be wrong for a given team's
workload, and easy to make configurable per priority later if a flat
percentage across all four priorities turns out not to fit how Critical
cases actually get worked compared to Low ones.

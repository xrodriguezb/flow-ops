# 0003: TanStack Query for server state, Pinia for session only

Status: Accepted

## Context

A case list, a case's activity timeline, and the current export queue all
originate on the server and can change from actions other than the
current user's own clicks (another manager assigns a case, a scheduled job
breaches an SLA). Naively storing that data in a global Pinia store raises
questions a store does not answer on its own: when is this data stale, what
invalidates it after a mutation, what happens when a request comes back
401, how do concurrent components requesting the same case avoid firing
duplicate requests.

## Decision

TanStack Query owns all server-originated data. Every feature exposes
composables (`useCases`, `useCase`, `useCaseActivity`, `useCaseComments`,
`useExports`, ...) built on `useQuery`/`useMutation`, keyed consistently
(`['cases', id]`, `['cases', id, 'activity']`) so a workflow mutation can
invalidate exactly the queries it affects.

Pinia is used for exactly one thing: `useAuthStore`, the authenticated
user and session status. That is real client-owned state, in the sense
that it represents "who is using this browser tab right now", not a
server resource with its own lifecycle independent of this session.

Local component state (a plain `ref`) handles dialog visibility, form
input before submission, and anything else that has no meaning outside
the component that owns it.

## Consequences

There is exactly one place a case's server data can disagree with itself.
A workflow mutation's `onSuccess` calls `invalidateQueries(['cases'])`
and the affected detail query refetches, no manual reconciliation of "did
I remember to update the store too."

The rule is simple enough to enforce in review: if a composable is about
to write server-shaped data into a Pinia store, that is very likely
duplicating what TanStack Query already tracks, and the fix is a query,
not a store mutation.

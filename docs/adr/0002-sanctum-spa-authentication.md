# 0002: Sanctum cookie-based SPA authentication

Status: Accepted

## Context

FlowOps is a first-party SPA talking to a first-party API, not a public API
consumed by third-party clients. The two live on different ports in
development and would typically live on the same parent domain in
production. Authentication needs to be secure by default and simple enough
that a new contributor understands the whole flow by reading one sequence
of requests.

Two realistic options: Sanctum's SPA cookie authentication, or issuing an
API token stored client-side (localStorage or a JS-readable cookie) and
sent as a bearer token.

## Decision

Use Sanctum's cookie-based SPA authentication exclusively. The SPA calls
`GET /sanctum/csrf-cookie` before login, then `POST /login`, both under the
`web` middleware group so a real session cookie is issued. The session
cookie is `httponly`, never readable from JavaScript. Subsequent requests
to `/api/*` are authenticated via that same session, `statefulApi()`
tells Sanctum to trust the session for any request coming from a domain
listed in `SANCTUM_STATEFUL_DOMAINS`.

No personal access tokens are issued, and the `personal_access_tokens`
table does not exist in this schema, there is no use case in this
application for a bearer token (no third-party API consumers, no mobile
app hitting the same backend). If one showed up later, Sanctum supports
both models side by side without restructuring this decision.

## Consequences

Tokens never touch localStorage or any JS-readable storage, which removes
XSS-driven token theft as an attack surface entirely, the worst an XSS bug
can do to auth here is act within the existing session, not exfiltrate a
credential a user can carry to another origin. CSRF protection is
required and present, `EnsureFrontendRequestsAreStateful` plus Laravel's
standard CSRF middleware. CORS must allow credentials and list the exact
frontend origin, `config/cors.php` restricts `allowed_origins` to
`FRONTEND_URL`.

This does mean login and logout live in `routes/web.php`, not
`routes/api.php`, they need the session middleware group, not the
stateless-by-default API group. A developer expecting `/api/v1/login`
needs to know this up front, it is documented here and in the README.

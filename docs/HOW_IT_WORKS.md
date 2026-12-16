# CloudDesk — How It Works

A full technical walkthrough of the application as built: what runs, how a request flows end
to end, how multi-tenancy and permissions are enforced, and what's genuinely finished versus
deliberately deferred. For the token-by-token UI spec (colors, spacing, component states) see
`docs/design-system.md`. For the phase-by-phase build history see `docs/PROGRESS.md`.

## 1. What CloudDesk is

A multi-tenant customer support SaaS: any number of **organizations** (tenants) each run their
own helpdesk — tickets, customers, departments, categories, tags, a knowledge base, and their own
team of agents/admins — fully isolated from every other organization, on one shared application
and database. A small set of **platform admins** (CloudDesk's own staff) sit outside all of that,
with their own `/admin` area for instance-wide concerns.

## 2. Stack and how the two halves talk

| Layer | Technology |
|---|---|
| Backend | Laravel 12 (PHP 8.4), MySQL 8.4 (Docker, port 3307), Redis (queues + cache) |
| Frontend | Vue 3 (Options API only — no `<script setup>`), Vite, Tailwind CSS v4, Pinia, vue-router 4 |
| Auth | Laravel Sanctum, cookie-based SPA session auth (not API tokens) |
| Permissions | `spatie/laravel-permission`, with **teams** enabled so one user can hold a different role per organization |

The frontend (`http://localhost:5174` in dev) and backend (`http://localhost:8000`) are
separate origins. Every request goes through this sequence:

1. **CSRF cookie.** Before the *first* mutating request of a page load, the frontend's API
   client (`frontend/src/lib/api.js`) does `GET /sanctum/csrf-cookie`. Laravel sets an
   `XSRF-TOKEN` cookie. Axios (`withXSRFToken: true`) echoes that cookie's value back as an
   `X-XSRF-TOKEN` header on every subsequent request automatically. This single cookie fetch is
   memoized (`ensureCsrfCookie()`) so it only ever happens once per load, not once per request.
2. **Session cookie.** `withCredentials: true` on the axios instance means the browser sends and
   receives the Laravel session cookie cross-origin. `SANCTUM_STATEFUL_DOMAINS` (backend `.env`)
   lists the frontend's origin(s) so Sanctum treats requests from them as "stateful" (cookie/session
   based) rather than requiring a bearer token.
3. **Login.** `POST /api/login` → `Auth::attempt()` against the `web` guard → session regenerated.
   The response is just the user; it does *not* resolve which organization is "current" (see §4).
4. **Every authenticated request after that** carries the session cookie automatically. No tokens
   are stored in JS at all — there's nothing for an XSS payload to steal.

## 3. Multi-tenancy: how isolation is actually enforced

Every tenant-owned table (`tickets`, `customers`, `departments`, `categories`, `tags`,
`knowledge_base_articles`, `knowledge_base_categories`, `organization_user`, …) carries an
`organization_id` column. Isolation is enforced at **three independent layers**, not just one:

1. **Query scoping.** Every list/read query starts from `$organization->tickets()` (etc.), never
   `Ticket::all()` — so a cross-tenant row is never even fetched.
2. **Existence checks 404, not 403.** Every `show`/`update`/`delete` endpoint calls a private
   `ensureBelongsToCurrentOrganization()` that throws a 404 if the record's `organization_id`
   doesn't match the current organization. A 403 would leak "this id exists, you just can't see
   it"; a 404 doesn't.
3. **Permission checks are team-scoped.** Spatie's teams feature is configured with
   `team_foreign_key = organization_id` (`backend/config/permission.php`). A role/permission check
   (`$user->can('tickets.view')`) is only ever evaluated against whatever organization the
   permissions "team id" is currently set to — see §4 for how that gets set.

**Platform admins are not a Spatie role.** `users.is_platform_admin` is a plain boolean. Spatie's
teams model requires a non-null team id for every role; bolting a "no team, global" role into that
system would add real complexity for one flag. A platform admin has **no organization membership
at all** — this is load-bearing for the frontend router (see §8) and is why `SetOrganizationContext`
(next section) simply does nothing when there's no org to resolve, rather than erroring.

## 4. Request lifecycle: `SetOrganizationContext` middleware

Almost every authenticated API route runs through `auth:sanctum` + a custom
`organization.context` middleware (`backend/app/Http/Middleware/SetOrganizationContext.php`):

1. Reads `current_organization_id` from the session (set on login, or by explicitly switching).
2. Verifies the user actually has an **active** membership (`organization_user.status = active`)
   in that organization — never trusts the session value blindly.
3. If valid, attaches the resolved `Organization` model to `$request->attributes` and calls
   `PermissionRegistrar::setPermissionsTeamId($organization->id)`, so every `$user->can(...)`
   check for the rest of the request is scoped to that organization.
4. If the user belongs to no active org yet (brand new registrant, or a platform admin), it does
   nothing and lets the request continue — controllers that genuinely need an organization call
   `$this->currentOrganization($request)` (`Controller.php`), which throws a `409` if none was
   resolved.

Switching organizations (`POST /api/organizations/{id}/switch`) just re-validates membership and
writes the new id into the session; the middleware re-resolves it on the next request.

## 5. Roles and permissions

17 permissions exist globally (not per-org): `tickets.{view,create,update,delete,assign}`,
`customers.{view,create,update,delete}`, `departments.manage`, `categories.manage`, `tags.manage`,
`knowledge_base.{view,manage}`, `members.manage`, `settings.manage`, `reports.view`.

Three roles are created **per organization** (same names, different Spatie role rows, scoped by
team id) when an org is seeded: `admin` (everything), `agent` (ticket/customer work, no
members/settings/delete), `viewer` (read-only + reports). See
`backend/database/seeders/RolePermissionSeeder.php` for the exact matrix.

Permission checks happen in two places, both already-established conventions:

- **Form Request `authorize()`** — for anything gated purely by a permission
  (e.g. `UpdateOrganizationSettingsRequest::authorize()` → `$this->user()->can('settings.manage')`).
  A failed check here is an automatic 403 from Laravel itself.
- **Controller `abort_unless($user->can(...), 403)`** — used where the check needs request
  context the Form Request doesn't have, or there's no request body to validate (e.g. `listTickets`,
  `deleteCustomer`).

## 6. The core domain model

| Model | Notes |
|---|---|
| `Organization` | Soft-deletable. `settings` is a JSON column for anything that doesn't need its own table. Owns an atomic `allocateNextTicketNumber()` (row-locks itself, not the `tickets` table, so a brand-new org with zero tickets still has something to lock). |
| `OrganizationUser` | The membership pivot: `status` (`invited` → `active`/`suspended`), `invitation_token`, `invited_by`, `invited_at`, `joined_at`. This is where Spatie's per-org role actually lives (via `syncRoles` scoped to the org's team id), not on this table itself. |
| `Department`, `Category` (self-referencing), `Tag` | Org-scoped lookup/classification tables for tickets. |
| `Customer` | Email is unique **per organization**, not globally — two orgs can each have their own customer at the same email address. |
| `Ticket` | Soft-deletable. `number` is unique per organization (not globally), allocated via the lock above. `status` ∈ open/in_progress/waiting_customer/resolved/closed. `priority` ∈ low/medium/high/urgent. Stamps `first_response_at` (first `reply` message), `resolved_at`/`closed_at` (on status transition) — real timestamps the Reports screen reads. |
| `TicketMessage` | `type` is `reply` (customer-visible) or `internal_note` (agent-only) — this is exactly the Conversation/Internal Notes tab split in the ticket detail UI. |
| `KnowledgeBaseArticle` / `KnowledgeBaseCategory` | `status` draft/published, `is_public` (customer-visible vs internal-only), `views_count` incremented on each fetch. |
| `Attachment` | Polymorphic (`attachable_type`/`attachable_id`) so the knowledge base can reuse it later without a near-duplicate table. |
| `AuditLog`, `PlatformSetting` | Custom tables (not packages) — narrow enough shapes that a package would've been overkill. |

Full column-by-column rationale lives in `backend/database/documentation/schema.md`.

## 7. Ticket lifecycle, end to end

1. **Create** (`POST /api/tickets`): allocates the next per-org number, creates the ticket
   (`status: open`), and creates its first `reply` message in one DB transaction.
2. **List/filter** (`GET /api/tickets`): paginated, filterable by status/priority/department/
   category/assignee, searchable by subject or customer name.
3. **Reply or note** (`POST /api/tickets/{id}/messages`): `type: reply` stamps
   `first_response_at` the *first* time it happens (`??=` — never overwritten after). `type:
   internal_note` never touches it.
4. **Update** (`PUT /api/tickets/{id}`): changing `status` to `resolved`/`closed` stamps the
   matching timestamp (again, only if not already set — reopening and re-resolving a ticket
   doesn't lose the original resolution time... though note it also doesn't *update* it; this is
   a "first resolution" timestamp, not "last").
5. **Tags**: many-to-many via `ticket_tag`, synced on create/update.

Tenant isolation for all of the above is covered by `backend/tests/Feature/TenantIsolationTest.php`
(ticket numbers can repeat across orgs but never within one; roles never leak across an org-switch).

## 8. Frontend architecture

**Options API only, everywhere** — no `<script setup>`, no component-level `setup()`. Pinia
stores are consumed via `mapState`/`mapActions`/`mapGetters` in `computed`/`methods`, never a
composable. This was an explicit, repeated project requirement.

**Two Pinia stores:**

- `stores/auth.js` — `user`, `currentOrganization`, `ready`. A module-level `bootstrapPromise`
  (outside the store, shared by every caller) guarantees the session-restore request (`fetchMe()`)
  fires exactly once per page load no matter how many places await it — `main.js`, the router
  guard, and `App.vue`'s loading gate all share the same in-flight promise.
- `stores/theme.js` — light/dark/system, persisted to `localStorage['cloudesk:theme']`, with a
  no-flash inline script in `index.html` that applies the class before Vue even mounts.

**Router guard logic** (`router/index.js`), in order: wait for `auth.bootstrap()` → redirect
authenticated users away from guest-only pages → redirect unauthenticated users to `/login` →
redirect non-platform-admins away from `/admin/*` → redirect an authenticated user with **no**
organization (and who isn't a platform admin) to `/no-organization`. That last rule is why
platform admins and a couple of special routes (`/accept-invite/:token`, `/no-organization`) carry
`skipOrganizationCheck` or no `requiresAuth` at all — a platform admin legitimately has zero
organization memberships by design, not as an edge case to patch around.

**Skeleton loading everywhere** (`components/ui/Skeleton{Block,Text,Card,TableRows}.vue` +
`components/skeletons/AppShellSkeleton.vue`) — a deliberate, LinkedIn-style choice: every list,
table, and the one genuine app-wide async boundary (session restore on load) shows a skeleton,
never a bare spinner. `ComingSoonView` (used for any not-yet-built screen) shows a brief skeleton
too, purely for a consistent page-transition feel, not because it has anything to fetch.

**Generic UI primitives** (`components/ui/`): `Modal`, `EmptyState`, `Pagination`, `ConfirmDialog`
(destructive-action confirmation, built on `Modal`), `PasswordInput` (adds the show/hide eye-icon
toggle used on every password field in the app).

## 9. Every screen, what it talks to

| Screen | Backend endpoint(s) |
|---|---|
| Dashboard | `GET /tickets` (three cheap `per_page:1` calls for total/open/resolved counts) |
| Tickets (list/detail/create) | full `tickets` CRUD + `tickets/{id}/messages` |
| Customers | full `customers` CRUD |
| Departments / Categories / Tags | full CRUD each (small, unpaginated lists) |
| Knowledge Base | `knowledge-base-articles` CRUD (paginated) + `knowledge-base-categories` (create only, used for the filter chips) |
| Members | `members` (list/invite/resend/remove) + the public `accept-invite/{token}` |
| Reports | `GET /reports/overview` — one payload, computed in PHP (see §11) |
| Organization Settings | `GET`/`PUT /organization-settings` (name, domain, timezone) |
| Account Settings | `PUT /account` (name/email), `PUT /account/password` (current + new password) — reachable from the avatar menu regardless of org, so it works for platform admins too |

## 10. Membership invites, including how a brand-new invitee actually gets in

This flow went through two iterations worth understanding:

1. **Inviting** (`POST /members/invite`, needs `members.manage`): finds-or-creates a `User` by
   email. A genuinely new email gets an account with a **random, unusable password** immediately
   — before they've ever set their own. A 64-char `invitation_token` is generated and the chosen
   role (`admin`/`agent`/`viewer`) is assigned, scoped to this org's team id.
2. **No email is sent** (no mail driver is configured). Instead, the invite (and resend) response
   includes the raw token, and `MembersListView.vue` shows a copyable link
   (`{origin}/accept-invite/{token}`) in a dismissible banner, to be shared manually.
3. **Accepting** (`POST /api/accept-invite/{token}` — deliberately a **public** route, outside
   `auth:sanctum`): 
   - If the visitor is **already logged in**, the account must match the invited `user_id` exactly
     (403 otherwise) → membership flips to `active`.
   - If the visitor is **logged out**, the endpoint returns `{ needs_password: true, email }`
     rather than erroring. The frontend (`AcceptInviteView.vue`) then shows a "set a password to
     continue" form; submitting it (`password` + `password_confirmation`) sets that password on
     the invited account, logs them in (`Auth::login` + session regenerate), and *then* accepts.

   The reasoning for letting a logged-out visitor set a password here at all: **possessing the
   token is the proof of identity** — exactly the same trust model as any password-reset-by-link
   flow. This also happens to be the *only* way a genuinely new invitee can ever get into their
   account, since `RegisterRequest` requires a unique email and `inviteMember` already created
   their row — they cannot "register" to claim it. Earlier in the build this was a known gap
   (nobody could accept a fresh invite at all); the `needs_password` branch is the fix.

## 11. Reports: what's actually computed

`GET /reports/overview` (needs `reports.view`, which every role including `viewer` has) returns,
for the current organization only:

- `total_tickets`, grouped counts `by_status` and `by_priority`
- `top_categories` (top 5 by ticket count, with each category's own stored color)
- `created_last_14_days` — a 14-point daily series, computed in PHP rather than DB-specific date
  SQL (ticket volumes here don't justify that complexity)
- `avg_resolution_hours` / `avg_first_response_hours` — computed only from tickets that actually
  have `resolved_at` / `first_response_at` set; `null` (rendered as "—") when none exist yet

The frontend renders this as plain HTML progress-bars using the same status/priority color tokens
as the rest of the app (`TicketStatusBadge`/`TicketPriorityDot`'s palettes) — not a charting
library — since every value already carries a direct numeric label and the volumes involved don't
need interactive drill-down yet.

## 12. Running it locally

```bash
# Backend
cd backend
cp .env.example .env            # then fill in DB_* from .env.docker / your own MySQL
php artisan migrate --seed
php artisan serve               # http://localhost:8000

# Frontend (needs Node >=22 — see frontend/.nvmrc)
cd frontend
cp .env.example .env            # VITE_API_URL=http://localhost:8000
npm install
npm run dev                     # http://localhost:5174
```

MySQL runs in Docker (`docker-compose.yml`, container `clouddesk-mysql`, host port **3307** —
deliberately not 3306, so it never collides with any other local project's MySQL/MariaDB).
Redis must be running as a local service (`brew services start redis`) for queues/cache.

The seeded **platform admin** account (`DatabaseSeeder`): `version.control.dev@gmail.com` /
`12345` — dev-only credentials, seeded at the user's own explicit request; never use this
password pattern outside a local dev database. Each seeded organization (Acme Logistics,
Northwind Retail) also gets its own admin + agent user — see
`backend/database/seeders/OrganizationSeeder.php` for the exact emails.

## 13. What's deliberately not built yet

- **Reports and Organization Settings backend** existed as placeholders through most of Phase 7;
  both now have real endpoints (§9, §11) — this section is kept short on purpose since the rest of
  this doc already describes them as real, not aspirational.
- **Customer-facing portal.** `Customer` is a plain record, not a `User` — there is no login
  session, no auth guard, nothing for a customer to authenticate as. Building portal screens
  before this backend decision is made would be UI with nothing real underneath.
- **Outbound email.** `MAIL_MAILER=log` — invites, and any future "forgot password" or
  notification flow, need a real mail driver wired in before they're user-facing.
- **No browser has rendered this app during development.** Every verification in this project was
  `npm run build` (compile correctness) + manual code review + live `curl`-based API smoke tests
  with real session cookies — never an actual rendered screenshot. Before trusting the visual
  result, open `http://localhost:5174` yourself.
- **Backend automated test suite** currently can't run in this environment unless Docker Desktop
  (for the `clouddesk-mysql` container) is running — see `docs/PROGRESS.md` for the one
  outstanding `GRANT` needed on the `clouddesk_test` database as well.

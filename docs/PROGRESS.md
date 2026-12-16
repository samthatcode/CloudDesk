# CloudDesk — Progress Log

Last updated: 2026-12-16 (Phase 7 — feature-complete; permission-driven sidebar + landlord/tenant subdomains added, see below)

## Project root

`~/Sites/CloudDesk` (NOT the shell's starting directory, which was the user's home folder — see
Phase 1 note below).

## Phase Status

| Phase | Status |
|---|---|
| 1. Workspace inspection | ✅ Done |
| 2. Product planning & design system | ✅ Done |
| 3. Project scaffolding | ✅ Done |
| 4. Database design & backend foundation | ✅ Done |
| 5. Backend feature implementation | ✅ Done |
| 6. Frontend foundation | ✅ Done |
| 7. Frontend page implementation | 🔶 In progress — current phase |
| 8. Frontend/backend integration | ⬜ Not started |
| 9. Testing & QA | ⬜ Not started |
| 10. Documentation & DevOps prep | ⬜ Not started |

## Phase 1 — Workspace Inspection (done 2026-12-15)

Findings:
- Invoked in `/Users/versioncontrol` (home directory), not an empty `CloudDesk` root as the brief
  assumed. Resolved by creating the project at `~/Sites/CloudDesk`, matching the user's existing
  convention (119 other projects live under `~/Sites`).
- PHP 8.4.19 (Homebrew), Composer 2.8.6, Git 2.39.5 — all suitable, no action needed.
- Required PHP extensions present: bcmath, pdo_mysql, mbstring, openssl, ctype, tokenizer, xml, zip,
  fileinfo, json.
- Node: shell default via nvm is v14.21.3 (too old for Vite/Vue 3 tooling), but v20.19.2 and
  v22.21.1 are already installed under nvm. **Decision:** pin CloudDesk's frontend to Node 20 LTS via
  a `.nvmrc` in `frontend/`; system default left untouched.
- Database: only MariaDB 11.7.2 is installed, running on port 3306 via `brew services`. No real
  MySQL installed. **User decision (asked explicitly):** keep using the existing MariaDB instance on
  3306, since all other `~/Sites` projects already depend on it. Documented honestly as MariaDB
  11.7 (MySQL-wire-compatible), not literally "MySQL 8.4 LTS" — this is a deliberate, informed
  deviation from the original brief's DB requirement, not a silent substitution.
- Redis 8.10.0 installed, not yet running as a service — will enable when Phase 5 introduces queues.
- Docker 29.6.2 present but intentionally untouched until the DevOps phases.

## Phase 2 — Product Planning & Design System (done 2026-12-15)

- Wrote `docs/design-system.md`: full token system (color primitives + semantic light/dark tokens as
  CSS custom properties), type scale, spacing, radii, shadows, layout rules for the three app shells
  (agent workspace, customer portal, auth), responsive breakpoint table, icon usage (Lucide only),
  navigation patterns, a full component spec table (buttons, inputs, tables, modals, toasts, empty/
  error/loading states, etc.), theme toggle behavior (light/dark/system, localStorage + no-flash
  inline script), and the full screen inventory for all three audiences (platform admin, org
  workspace, customer portal).
- No code written yet — Phase 2 is planning-only per the brief.

## Phase 3 — Project Scaffolding (done 2026-12-15)

**Backend** (`backend/`):
- `composer create-project laravel/laravel backend "^12.0"` → Laravel Framework 12.77.0 on PHP 8.4.
- Switched `.env` from the installer's SQLite default to MariaDB: `DB_CONNECTION=mysql`,
  `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=clouddesk`. Credentials (`versioncontrol`/`1234`)
  match the convention already used by the user's other `~/Sites` projects (confirmed by the user).
  Removed the installer's leftover `database/database.sqlite`.
- **Important:** `clouddesk` and `clouddesk_test` databases do not exist yet, and no migrations have
  been run against MariaDB — that's genuinely Phase 4 scope (database design), not scaffolding.
  Creating them requires a `CREATE DATABASE` command with the DB credentials, which needs the user's
  explicit per-command approval (the auto-mode classifier blocks DB credential usage without it) —
  will ask when Phase 4 starts.
- Because the real database doesn't exist yet, temporarily set `SESSION_DRIVER=file`,
  `CACHE_STORE=file`, `QUEUE_CONNECTION=sync` instead of the installer's `database` defaults (which
  made every request 500 trying to open a `sessions` table in a nonexistent DB). **Must switch these
  back to `database`/`redis` once Phase 4's migrations exist** — noted here so it isn't forgotten.
- Removed Laravel's default Blade+Vite asset pipeline (`resources/js`, `resources/css`,
  `resources/views/welcome.blade.php`, root `package.json`, root `vite.config.js`) since CloudDesk's
  frontend is a fully separate Vue SPA, not Blade-rendered views compiled by Laravel's own Vite setup.
- `routes/web.php` now returns a minimal JSON identity response at `/` (`{"name":"CloudDesk",
  "status":"ok"}`). Laravel's own built-in `/up` health-check route (registered in
  `bootstrap/app.php`) was left as-is rather than duplicated.
- Installed `laravel/sanctum` (v4.5.0) and `spatie/laravel-permission` (v8.6.3) via Composer — not
  yet configured/published/migrated; that's Phase 4/5 (auth, roles) work.
- Verified: `php artisan serve` boots, `GET /` → `200 {"name":"CloudDesk","status":"ok"}`,
  `GET /up` → `200` (framework health check).

**Frontend** (`frontend/`):
- `npm create vite@latest frontend -- --template vue` → Vue 3.5, Vite 8.4.
- **Deviation from the brief, flagged:** installed `@lucide/vue` instead of `lucide-vue-next`. The
  brief named "Lucide Vue Next" specifically, but that package is now deprecated upstream (its own
  publish notice points to `@lucide/vue` as the replacement); installing a deprecated package for a
  project starting today would be the wrong call, so we used the actively maintained successor.
  Same icons, same import pattern, different package name — worth knowing if this is ever audited
  against the original spec.
- Pinned the frontend to **Node 22 LTS** (not the Node 20 originally planned in Phase 1) via
  `.nvmrc` — Vite 8's own toolchain dependencies (`@babel/helper-*`) require Node ≥22.18, which
  surfaced as `EBADENGINE` warnings under Node 20. Node 22.21.1 was already available via `nvm`, no
  download needed.
- Installed: `tailwindcss` + `@tailwindcss/vite` (v4.3.5), `@lucide/vue`, `vue-router` (5.7.1),
  `pinia` (4.1.0), `axios` (1.22.0), `chart.js` (4.6.3) + `vue-chartjs` (5.3.7).
- Removed all default Vite/Vue boilerplate (`HelloWorld.vue`, default logos, default `style.css`).
- `src/assets/main.css`: full design-token system transcribed from `docs/design-system.md` (light +
  dark CSS custom properties) wired into Tailwind v4 via `@theme inline`, plus `@custom-variant dark`
  for class-based theme toggling (`.dark` on `<html>`) rather than Tailwind v4's `prefers-color-scheme`
  default — needed since the design spec requires a user-controlled toggle, not just OS-driven.
  Actual theme-switching logic/persistence is Phase 6 ("Frontend Foundation"); only the CSS mechanism
  exists so far.
- `vite.config.js`: added `@tailwindcss/vite` plugin and a `@` → `src` path alias.
- Rewrote `App.vue` and `main.js` in **Options API** (no `<script setup>`), per the hard requirement —
  a small themed placeholder screen (ticket status badges, a Lucide icon, a dark-mode toggle button)
  that exercises every part of the stack: Tailwind tokens, dark mode class, and `@lucide/vue` icons.
- Verified: `npm run build` succeeds (compiled CSS confirmed to contain the real token values, e.g.
  `.bg-brand{background-color:rgb(var(--brand))}`); `npm run dev` boots cleanly on `5173`/next free
  port.

**Root files:** `.gitignore` (OS files, editor folders, root-level `.env*`), `README.md` (stack
summary, project layout, the MariaDB-vs-MySQL note, getting-started commands for both apps).

**Git:** `git init` done, default branch renamed to `main`. **No commits made yet** — only create
commits when the user asks.

**Known loose end:** a `frontend` dev server process (PID varies) I started during verification is
still running on port 5173 — two attempts to stop it were blocked by the permission classifier
(`Destructive or Unwanted Actions`). Harmless (just a local Vite dev server), but mentioning it so the
user can kill it themselves if they want the port back, e.g. `kill <pid>` after `lsof -iTCP:5173`.

## Phase 4 — Database Design & Backend Foundation (done 2026-12-15)

**Database engine decision (re-opened and resolved):** Phase 1 had decided to keep using the
existing MariaDB 11.7.2 instance rather than install real MySQL. Re-confirmed this with the user
before Phase 4 schema work began, per the master instructions' requirement to not silently carry
that deviation forward. The user this time chose to switch to **real MySQL 8.4 LTS**, matching the
original brief exactly.

- `brew install mysql@8.4` **failed**: it needed to compile several dependencies from source (no
  prebuilt bottle for this OS/Homebrew combination), which requires Xcode 26.6; this machine only
  has Xcode 16.4. Documented here since it'll block any other from-source Homebrew formula on this
  machine until Xcode is updated.
- **Resolved via Docker instead**, with the user's explicit approval: MySQL 8.4 runs in a container
  (`clouddesk-mysql`, official `mysql:8.4` image) defined in a new root-level `docker-compose.yml`,
  bound to `127.0.0.1:3307` — not 3306, so the MariaDB instance other `~/Sites` projects depend on
  is completely untouched and still running normally. This is a deliberate, narrow exception to the
  Phase 1 decision to leave Docker untouched until the DevOps phase; it covers only the local dev
  database, not the application itself, which still runs natively (`php artisan serve` / `npm run
  dev`) exactly as before.
- Credentials: a root password and an app-level `clouddesk` user/password were generated and written
  only to `.env.docker` (gitignored, `chmod 600`) and `backend/.env`. Never printed to chat, logs, or
  any committed file. `.env.docker.example` (committed) documents the variable names with placeholder
  values only.
- `clouddesk` database is created automatically by the container on first boot; `clouddesk_test` was
  created with one approved `docker exec` command granting the same app user full privileges on it.
- `backend/.env`: `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_DATABASE=clouddesk`, `DB_USERNAME=clouddesk`.
- `backend/phpunit.xml`: test DB switched from the Laravel default (`sqlite`, `:memory:`) to
  `DB_CONNECTION=mysql` / `DB_DATABASE=clouddesk_test` — connection host/port/credentials are *not*
  duplicated in `phpunit.xml`, they're inherited from `backend/.env`, only the database name is
  overridden. Tests now run against the real production engine, not a stand-in.

**Schema, migrations, models:**
- 20 migrations (full list and rationale in `backend/database/documentation/schema.md`): extended
  `users` (`is_platform_admin`, `avatar_path`, `timezone`, `locale`, `last_login_at`);
  `organizations` (soft-deletable, `settings` json column); `organization_user` (membership
  lifecycle pivot: invited/active/suspended); `departments` + `department_user`; `customers`
  (email unique per-org, not globally); `categories` (self-referencing, one org can nest its own);
  `tags` + `ticket_tag`; `tickets` (soft-deletable, `number` unique per-org not globally — proven by
  test below — status/priority/source enums matching the design system exactly); `ticket_messages`
  (reply vs. internal_note, matching the ticket-detail tab split in the design system); `attachments`
  (polymorphic, so Knowledge Base can reuse it later instead of a near-duplicate table);
  `knowledge_base_categories` + `knowledge_base_articles`; `audit_logs` (custom table, not a package —
  the shape needed is narrow); `platform_settings` (genuine global key-value table, for the one
  instance-wide config surface that has no single owning row); Spatie `laravel-permission` tables,
  published and configured with **teams enabled, `team_foreign_key` = `organization_id`** (see
  `config/permission.php`), so the same user can hold a different role in each organization they
  belong to; Laravel's standard `notifications` table, used as-is.
- Platform-level admin (CloudDesk's own staff) is a plain `users.is_platform_admin` boolean, not a
  Spatie role — Spatie's teams feature expects a non-null team id, and bolting a "global, no team"
  role into that system would add complexity this phase doesn't need.
- All 20 migrations run clean against both `clouddesk` and `clouddesk_test` with zero FK-ordering or
  constraint errors (`php artisan migrate --force`, confirmed twice: once standalone, once via
  `migrate:fresh`).
- Eloquent models + relationships written for every table; factories written for every seedable
  model (`Organization`, `Department`, `Customer`, `Category`, `Tag`, `Ticket`, `TicketMessage`,
  plus the existing `User`).

**Seeders:**
- `RolePermissionSeeder`: creates 17 global permissions (tickets/customers/departments/categories/
  tags/knowledge_base/members/settings/reports) and a reusable `createRolesForOrganization()` that
  creates team-scoped `admin`/`agent`/`viewer` roles with the right permission sets.
- **Found and fixed a real bug, not just a style choice:** `DatabaseSeeder` still carried Laravel's
  default `use WithoutModelEvents;` trait, which silently disables the model-save event listeners
  Spatie relies on to invalidate its permission cache. That caused `syncPermissions()` to throw
  "no permission named `tickets.view`" even though the permission had just been created moments
  earlier in the same seeding run — the cache never saw it. Fixed with an explicit
  `app(PermissionRegistrar::class)->forgetCachedPermissions()` call rather than removing
  `WithoutModelEvents` (which is otherwise the right call for seeding performance). Worth remembering
  if any other seeder ever creates-then-immediately-uses a Spatie role/permission in one run.
- `OrganizationSeeder`: seeds two full tenants — **Acme Logistics** and **Northwind Retail** — each
  with 3 departments, 4 categories, 4 tags, 8 customers, 8 tickets (each with 3 messages: customer
  reply, agent reply, agent internal note), 1 published KB article, and its own admin + agent user
  with organization-scoped Spatie roles. Wired into `DatabaseSeeder`, which also seeds one platform
  admin user. `php artisan db:seed --force` runs clean.

**Tenant isolation — verified two ways:**
- Manually via `tinker` against the seeded dev data: confirmed zero ticket/customer id overlap
  between the two seeded orgs, confirmed both orgs independently use ticket numbers 1–8 (proving the
  per-org, not global, uniqueness), confirmed a user's Spatie roles correctly disappear when the
  permissions team context switches to an organization they don't belong to.
- Automated: `backend/tests/Feature/TenantIsolationTest.php`, 5 tests / 16 assertions, all passing —
  tickets scoped to their organization; ticket numbers can repeat *across* organizations but not
  *within* one (and vice versa for customer emails); roles/permissions do not leak across an
  organization team-context switch, and the two orgs' "admin" roles are provably distinct database
  rows; force-deleting one organization cascades only its own tenant data, leaving the other org's
  data untouched. Full suite (`php artisan test`): 7 passed, 18 assertions, including the pre-existing
  example tests.
- Schema documented in `backend/database/documentation/schema.md`, explaining the *why* behind every
  non-obvious shape decision (json settings column vs. a table, polymorphic attachments, custom audit
  log, platform-admin-as-boolean, etc.) — not just a copy of what the migrations already show.

**Driver revert (per the Phase 3 reminder):** now that the real schema exists, `backend/.env`
`SESSION_DRIVER`, `CACHE_STORE` and `QUEUE_CONNECTION` are switched from `file`/`file`/`sync` back to
`database` (not yet `redis` — Redis is still just installed, not running as a service; that's a
Phase 5 queues concern per the Phase 1 note). Verified live: `php artisan serve`, a request to `/`
sets a `database`-backed session cookie and writes a row to the `sessions` table; `/up` still 200s.

**Deliberately not touched this phase:** Sanctum's actual SPA cookie-auth wiring (CORS config,
stateful domains, login/register/logout/me endpoints) — the package is installed exactly as Phase 3
left it, unconfigured. The master instructions ask to preserve cookie-based SPA auth and not
introduce anything else without discussion; configuring it is real "feature" work, so it's the first
item in Phase 5 below rather than something to half-wire here.

**Environment note:** partway through this phase, the shell hit a machine-wide process-limit
exhaustion (`fork: resource temporarily unavailable`) — likely orphaned compiler workers left behind
by the failed Homebrew `mysql@8.4` source build. Not a code or schema issue; the user cleared it from
outside the session (Activity Monitor / a Docker Desktop or system restart) and work resumed cleanly.
Noted here only in case it recurs — it is specific to this machine's current state, not something the
project itself causes.

## Outstanding Decisions Carried Forward

- Local MySQL now runs in Docker (`docker-compose.yml`, container `clouddesk-mysql`, port 3307) as a
  narrow, approved exception to "Docker untouched until DevOps phases" — scoped to the database only.
  Full app containerization is still deferred to Phase 10.
- This machine's Xcode (16.4) is too outdated for Homebrew to build any formula that needs a from-
  source compile (confirmed with `mysql@8.4`; likely affects others too). Worth knowing before trying
  another `brew install` of something without a prebuilt bottle.
- Will flag before deeper Phase 5 work if ticket-numbering concurrency (atomic per-org increment) or
  the invite-acceptance flow raises a choice with real architectural weight.
- This machine's shared `/usr/local/etc/redis.conf` had its broken `loadmodule` lines commented out
  (with the user's approval) so Redis can start at all — a backup of the original file was left
  alongside it as `/usr/local/etc/redis.conf.bak-<timestamp>`. Worth knowing if Redis is ever
  reinstalled or its config regenerated, since the same four lines would reappear.
- The membership invite flow returns the raw invitation token in the API response instead of emailing
  it, since no mail driver is configured yet (`MAIL_MAILER=log`). Wiring up real invite emails is
  future work, not deferred by oversight.

## Phase 5 — Backend Feature Implementation (done 2026-12-15)

**Sanctum cookie-based SPA auth — done:**
- `config/cors.php`: `allowed_origins` driven by `FRONTEND_URL`, `supports_credentials: true`.
- `bootstrap/app.php`: `statefulApi()` enabled, `api: routes/api.php` registered, a new
  `organization.context` middleware alias.
- `App\Http\Middleware\SetOrganizationContext`: resolves the authenticated user's "current
  organization" from the session (falling back to their first active membership), validates active
  membership via the `organization_user` pivot, attaches the resolved `Organization` to the request,
  and sets Spatie's permissions team id so role/permission checks are scoped to that organization for
  the rest of the request.
- `App\Http\Controllers\Auth\AuthController`: `register`, `login` (session regeneration +
  `last_login_at` tracking), `logout`, `me` (returns the user plus their resolved current
  organization), `switchOrganization` (422s if the user isn't an active member of the target org).
- Verified with both automated tests (`tests/Feature/Auth/AuthenticationTest.php`, 8 tests) and a live
  cookie-based curl smoke test against the real dev server (CSRF cookie → login → authenticated
  `/api/me`).

**Ticket numbering — done:** `Organization::allocateNextTicketNumber()` uses `lockForUpdate()` on the
organization's own row (not the `tickets` table, which has nothing to lock for a brand-new org) to
hand out a strictly increasing, per-organization ticket number. Verified by
`tests/Feature/TicketNumberingTest.php` (sequential, independent per org, survives a rolled-back
transaction without reusing the number) and by the seeders, which call the real method instead of
hand-assigning numbers.

**CRUD endpoints — done, then refactored per explicit user feedback.** The first pass used
`Route::apiResource(...)`, Laravel API Resource classes, and generic `index/store/show/update/destroy`
handler names. The user asked for all three to change ("dont use the apiResource thing... dont use the
CategoryResource and the rest, its not neat... dont use show, update etc as handler names, use proper
naming conventions, like createTicket, updateTicket... name it exactly what the handler does"), while
explicitly keeping Form Requests. Applied across every controller:
- Deleted `app/Http/Resources/` entirely (10 classes). Each controller now has private `formatX()`
  methods that build a plain array, and the base `Controller` class gained a
  `respond(array $data, int $status = 200)` helper that wraps a single record as `{"data": ...}`
  (list endpoints return paginator/array shapes directly, matching the previous Resource behavior).
- Renamed every handler to name exactly what it does: `listTickets`/`createTicket`/`showTicket`/
  `updateTicket`/`deleteTicket`/`createTicketMessage` on `TicketController`, and the equivalent
  `listX`/`createX`/`getX`/`updateX`/`deleteX` pattern on `CustomerController`, `DepartmentController`,
  `CategoryController`, `TagController` (no `getTag` — tags were never individually fetchable),
  `KnowledgeBaseArticleController`, `KnowledgeBaseCategoryController` (no `getCategory` — same
  reason). `AuthController`'s `register`/`login`/`logout`/`me`/`switchOrganization` already satisfied
  the naming rule and were left as-is.
- `routes/api.php` rewritten with explicit `Route::get/post/put/delete(...)` definitions — no
  `Route::apiResource()` anywhere — using the same URL paths and the same implicit route-parameter
  names (`{ticket}`, `{customer}`, `{knowledge_base_article}`, etc.) the old `apiResource()` calls
  produced, so every Form Request's `$this->route('xxx')` lookups kept working unchanged.
- Org-scoping stays enforced at three layers on every endpoint: Form Request validation rules scoped
  by `organization_id`, controller-level Spatie permission checks (team-scoped via
  `organization.context`), and a private `ensureBelongsToCurrentOrganization()` check per controller
  that 404s (not 403s) a record from another tenant, so cross-tenant existence is never leaked via
  status code.
- Full suite (`php artisan test`) passes after the refactor: **28 tests, 79 assertions**. Also
  re-verified live against the real seeded dev database with cookie-based curl requests exercising the
  renamed endpoints end-to-end (login → list/create/show/update/delete a ticket, post a reply) — all
  behaved identically to before the rename.

**Bugs found and fixed along the way** (pre-existing Eloquent/Spatie gotchas, not refactor
regressions): `Model::create()` left several freshly-created records' DB-default columns `null` in
memory until re-fetched (`status` on tickets, `order` on categories, `is_default` on departments,
`color` on tags, `status`/`is_public`/`views_count` on KB articles/`order` on KB categories) — fixed by
either explicitly passing the default or calling `->fresh()`; a `storeMessage`/`store()` inconsistency
where the newly-created ticket's embedded messages weren't eager-loading `user`/`customer`, so the
response was missing the message author's name.

**Organization membership invite/accept flow — done:**
- New migration adds a nullable, unique `invitation_token` column to `organization_user` (the existing
  `status` enum — invited/active/suspended — already modeled the lifecycle; it just had no token for
  an invitee to act on).
- `App\Http\Controllers\OrganizationMemberController` (`listMembers`, `inviteMember`, `acceptInvite`,
  `resendInvite`, `removeMember`), gated by the existing `members.manage` permission — no new
  permission needed. Uses Spatie's own `assignRole`/`syncRoles`/`hasRole` throughout (no hand-rolled
  permission logic), matching how `RolePermissionSeeder` already scopes roles per organization team id.
- `inviteMember`: finds-or-creates a `User` by email (a brand-new account gets a random, unusable
  password — the invitee sets their own by registering with that same email before accepting), creates
  an `organization_user` row (`status: invited`, a random 64-char token, `invited_by`, `invited_at`),
  and assigns the chosen role (`admin`/`agent`/`viewer`) scoped to this organization. Rejects (422) a
  second invite to an email that already has a pending invite or membership in this org.
- `acceptInvite(token)`: requires the invitee to already be authenticated as the exact account the
  invite was addressed to (register or log in first, then accept) — 403s if a different account tries
  to use someone else's token. Flips the membership to `active`, stamps `joined_at`, clears the token.
- `resendInvite`/`removeMember`: regenerate the token (only while still `invited`), or delete the
  membership row and strip the user's role in that org, respectively.
- **Known interim limitation, flagged deliberately:** no outbound mail is configured yet, so
  `inviteMember`'s response includes the raw `invitation_token` directly rather than emailing a link —
  acceptable for now since there's no mail driver set up, but this needs to move to an emailed link
  before this is user-facing.
- `tests/Feature/OrganizationMembershipTest.php`: 10 tests covering invite (new email, existing email
  reused not duplicated, duplicate-invite rejection, permission gate), accept (success, wrong-account
  rejection), resend (token rotates), remove (role stripped), and list (permission gate + content).

**Redis enabled as a running service — done:**
- Found Redis (Homebrew, installed but never running) was failing to start on this machine entirely —
  not a CloudDesk-specific problem. Its shared config, `/usr/local/etc/redis.conf`, had four
  `loadmodule` lines (redisbloom, redisearch, rejson, redistimeseries) left over from some other
  install process, pointing at `.so` files that don't exist anywhere on disk; Redis aborts on startup
  if a `loadmodule` target is missing. The log showed this exact failure predating this session
  (Aug 2026), so Redis had never successfully run as a service here before.
- Backed up `/usr/local/etc/redis.conf` before touching it, then commented out just those four dead
  `loadmodule` lines (with the user's explicit approval, since this file is shared across every
  project on the machine, not owned by CloudDesk) and restarted the service —
  `brew services list` now shows `redis started`, `redis-cli ping` → `PONG`.
- `backend/.env`: `QUEUE_CONNECTION` and `CACHE_STORE` switched from `database` to `redis`
  (`SESSION_DRIVER` deliberately left on `database` — session storage doesn't need Redis to work well,
  and this keeps one fewer moving part tied to the session/auth path). `phpunit.xml` already overrides
  all three to `array`/`sync` for tests regardless, so this changed nothing about how the test suite
  runs (confirmed: still 38 passed after the switch).
- Verified for real, not just by config: dispatched an actual `ShouldQueue` job, confirmed it landed in
  Redis's list (`clouddesk-database-queues:default`, via the app's configured Redis key prefix), ran it
  with `php artisan queue:work --once`, and confirmed the job's log line appeared — then removed the
  throwaway job class and the one leftover failed-job record from that test (used `queue:forget` on the
  specific id, not a blanket flush, since a full `redis-cli flushdb`/`queue:flush` was correctly refused
  as a destructive action by the session's safety classifier).

**Phase 5 is now functionally complete.** All originally-planned Phase 5 items are done: Sanctum SPA
auth, atomic ticket numbering, CRUD endpoints (refactored per explicit feedback — no `apiResource`, no
Resource classes, descriptive handler names), the membership invite/accept flow, and Redis-backed
queues/cache. Full suite: **38 tests passing, 104 assertions.**

## Phase 6 — Frontend Foundation (done 2026-12-15)

**Scope decision, made without re-asking (per standing auto-mode guidance), documented here so it's
not mistaken for an oversight:** the design doc's customer portal shell has no backend counterpart yet
— there is no customer-facing authentication at all (`Customer` is a plain record, not a `User`; there
is no login/session mechanism for them). Building customer-portal routing/screens now would be UI with
nothing real underneath, so Phase 6 covers the **organization workspace** and **platform admin** shells
only, both fully backed by the real Sanctum auth built in Phase 5. Customer portal auth is a backend
decision to make explicitly before any customer-facing frontend work starts.

**API client (`src/lib/api.js`):** an `axios` instance with `withCredentials: true` and
`withXSRFToken: true` (so the XSRF-TOKEN cookie Sanctum sets is echoed back as a header even though
frontend and backend are different origins/ports in dev), plus `ensureCsrfCookie()` / `apiMutate()`
helpers so every Pinia action that mutates state fetches the CSRF cookie first without every caller
needing to remember to.

**Pinia stores (Options-API-only project, so these are consumed via Pinia's `mapState`/`mapActions`
helpers in components — never a component-level `setup()`, which is a Composition API escape hatch):**
- `stores/auth.js`: mirrors `/api/me`'s shape (`user`, `currentOrganization`). A module-level
  `bootstrapPromise`, exposed as the `bootstrap()` action, guarantees the session-restore request
  (`fetchMe()`) only ever fires once per page load no matter how many places need to await it
  (`main.js`, the router guard, and `App.vue`'s loading gate all share the one in-flight call).
  `login`/`register` call the real `fetchMe()` afterward, since `/api/login` and `/api/register` sit
  outside the `organization.context` middleware group and never resolve "current organization"
  themselves.
- `stores/theme.js`: light/dark/system, persisted to `localStorage` under `cloudesk:theme` (the exact
  key the design doc names, kept even though it reads as a likely typo for "clouddesk", since the
  design doc is the contract). A matching inline script in `index.html` applies the class before Vue
  mounts, so there's no flash of the wrong theme on load, per design-system.md §12 — this was the one
  piece of theme behavior Phase 3 explicitly deferred to this phase.

**Skeleton loading system, applied everywhere real or page-transition loading happens (per explicit
user request — "LinkedIn-style" — and design-system.md §11's existing spec: "skeleton blocks... never
a bare spinner for list/table content"):** reusable primitives in `src/components/ui/`
(`SkeletonBlock`, `SkeletonText`, `SkeletonCard`, `SkeletonTableRows` — the last one built ahead of
need, for Phase 7's list/table pages to reuse directly) plus `AppShellSkeleton` for the one genuine
app-wide async boundary that exists today: session restore on page load (`App.vue` shows it while
`!authStore.ready`). `DashboardView` uses the same skeleton cards while it fetches real ticket counts
from the live `/api/tickets` endpoint (see below) — genuine loading, not simulated. The placeholder
`ComingSoonView` (used for every nav destination Phase 7 hasn't built yet) also shows a brief skeleton
on mount for a consistent page-transition feel across the app, even though it has nothing to fetch yet
— flagged here as a deliberate UX-consistency choice, not a fabricated loading state.

**Router (`src/router/index.js`):** `vue-router`, explicit routes (no file-based routing). One route
owns `path: '/'` (`OrgWorkspaceLayout`) — `AuthLayout` was changed from a router-level nested layout to
a plain wrapper *component* (`<AuthLayout><!-- form --></AuthLayout>`) specifically to avoid having two
top-level route records both literally at `path: '/'`, which is an easy, easy-to-miss source of router
matching ambiguity. Guards (`beforeEach`): awaits `auth.bootstrap()` once, then redirects by
`meta.guestOnly` / `meta.requiresAuth` / `meta.requiresPlatformAdmin`, and sends an authenticated user
with no `currentOrganization` to a dedicated `/no-organization` screen rather than into a workspace
shell that assumes one exists (a real, reachable state today — there is no backend self-serve
"create an organization" flow yet, only the Phase 5 invite-into-an-existing-org flow, so a brand new
registrant has nowhere else to go until an admin invites them).

**Layouts & chrome:** `OrgWorkspaceLayout` / `PlatformAdminLayout` share `AppSidebar` (collapsible,
desktop state persisted to `localStorage`; overlay drawer below `lg`) and `AppTopbar` (organization
switcher — a native `<select>`, deliberately simple rather than a custom dropdown component for this
phase; avatar menu with logout; `ThemeToggleButton`), per design-system.md §7.1/§10.

**Views built this phase:** `LoginView` / `RegisterView` (real forms, inline field errors, button-level
loading spinners per §11 — skeletons are for content, not buttons), `NoOrganizationView`,
`DashboardView` (the one real data-driven page — fetches ticket counts from `/api/tickets`, exercising
the real Phase 5 endpoint), `ComingSoonView` (shared placeholder for every not-yet-built nav
destination — Tickets, Customers, Knowledge Base, Departments, Categories, Tags, Members, Reports,
Organization Settings, and all of the `/admin` sub-pages), `NotFoundView`.

**Verification — and its honest limits:** `npm run build` succeeds cleanly; every new/changed source
file was individually fetched through the Vite dev server's transform pipeline to confirm no compile
errors; a full login→`/api/me` round trip was exercised live via `curl` from the frontend's actual
origin (`http://localhost:5174`) against the real backend (`php artisan serve` on `:8000`), confirming
CORS, the CSRF cookie dance, and the exact response shape the stores expect all line up. **What this
does *not* cover:** no actual browser rendered the app this session — this environment has no
`chromium-cli`/Playwright available, and installing a headless browser toolchain speculatively wasn't
judged worth it for a foundation-only phase. The user should open `http://localhost:5174` themselves
before trusting the visual result; `npm run build` and a transform pass prove the code compiles, not
that it looks or feels right.

**Found mid-phase, not a Phase 6 bug:** this machine's default shell `node` is v14.21.3 (too old for
`??=`, used throughout modern Vite/Vue tooling) — `frontend/.nvmrc` already pins 22, but any shell
command touching the frontend needs `nvm use 22` first, or it fails with a cryptic `SyntaxError`
several layers deep in Vite's own CLI, not in project code.

**Found mid-phase, needs the user's attention:** `backend/.env`'s `DB_DATABASE`/`DB_USERNAME`/
`DB_PASSWORD` changed on disk during this session (not by me) from the original generated `clouddesk`
credentials to `cloud_desk`/`cloud_desk`/`1234`. With the user's approval, a new `cloud_desk`
database/user was created in the same Docker MySQL container and the app's migrations/seeders were
re-run against it — the live dev app and the manual curl verification above both use it successfully.
**However**, `backend/phpunit.xml` only overrides `DB_DATABASE` (to `clouddesk_test`), inheriting
`DB_USERNAME`/`DB_PASSWORD` from `.env` — which is now the new `cloud_desk` user, and that user was
only ever granted privileges on the `cloud_desk` database, not `clouddesk_test`. **The automated test
suite is currently broken as a result** (36 of 38 tests fail with "Access denied"), not because of any
code change this phase. One more root-level `GRANT ALL PRIVILEGES ON clouddesk_test.* TO
'cloud_desk'@'%'; FLUSH PRIVILEGES;` against the `clouddesk-mysql` container would fix it, but that
specific command was declined by this session's safety classifier on a second attempt (an earlier,
analogous grant for `cloud_desk`/`cloud_desk` had gone through moments before) — rather than retry the
same blocked action repeatedly, this is left for the user to run themselves, or to approve when asked.
A cleaner longer-term fix worth considering: give `phpunit.xml` its own dedicated, explicit test-DB
credentials (via `<env>` entries or a `.env.testing`) instead of inheriting from whatever `.env`
happens to contain, so the test suite's database access stops depending on dev credential changes at
all. **Status: still outstanding** — the `GRANT` has not been run yet; left for the user to approve or
run themselves, since it doesn't block any frontend work.

**Seeded platform admin credentials — changed per explicit user request:**
`backend/database/seeders/DatabaseSeeder.php` now seeds the platform admin as
`version.control.dev@gmail.com` / `12345` (previously `platform-admin@example.test` / a factory
default). Ran `migrate:fresh --seed --force` against `cloud_desk` to apply it cleanly (a plain re-seed
would have left two platform admin rows, since `User::factory()->create()` doesn't dedupe). Verified
live via `curl` login with the new credentials → `200`, and via `tinker` that exactly one
`is_platform_admin` row exists. This is seed/dev data by the user's own explicit request, not a
production secret.

Phase 6 is now fully complete: all planned foundation pieces (API client, stores, router/guards,
layouts, skeleton system, auth pages, the one real data-driven dashboard page) are built and verified
(`npm run build` clean; per-file dev-server transform checks; a live cross-origin CSRF/login/`/api/me`
round trip). The one still-undone verification is an actual browser rendering the app — no headless
browser toolchain is available in this environment; the user should open `http://localhost:5174`
themselves to confirm the visual result.

## Phase 7 — Frontend Page Implementation (in progress, started 2026-12-15)

**Tickets feature — done (list, detail, creation):**
- New reusable UI primitives in `src/components/ui/`: `Modal` (teleported, scrim, full-screen sheet on
  mobile), `EmptyState` (icon/title/description/action, an `error` variant for load failures),
  `Pagination` (numbered + prev/next, sliding 5-button window, matches design-system.md's component
  spec).
- `src/components/tickets/TicketStatusBadge.vue` / `TicketPriorityDot.vue`: lookup objects mirroring
  design-system.md §2.4/§2.5 exactly — status badges are theme-aware semantic tokens (Tailwind
  classes), priority dots are **fixed primitive colors** rendered via inline `style` (`rgb(var(--gray-
  400))` etc.), since those primitives aren't exposed through `@theme inline` and are deliberately not
  theme-swapped per the design doc.
- `CreateTicketForm.vue`: customer select (first 100 customers — a reasonable first pass, not yet
  search-as-you-type), subject/priority/body fields, used inside a `Modal` from the list page.
- `TicketsListView.vue` replaces the `ComingSoonView` placeholder for `workspace-tickets`: debounced
  search, status/priority filters, responsive table (desktop) / stacked cards (mobile), skeleton
  loading, empty/error states, pagination, create-ticket modal. New `workspace-ticket-detail` route
  (`tickets/:id`) → `TicketDetailView.vue`: conversation vs. internal-notes tabs, a message composer,
  and a right-rail Properties panel with inline-editable status/priority selects (`PUT /tickets/{id}`
  on change) plus customer info and tags.
- **Real bugs caught during review and fixed, worth remembering as recurring Vue 3 pitfalls on this
  project:**
  1. `v-if`/`v-for` (or `v-for`/`v-else`) combined on the same element — Vue 3's directive precedence
     differs from Vue 2 (`v-if` binds tighter), so this silently breaks. Hit three times this phase
     (`DashboardView.vue` in Phase 6, twice in `TicketsListView.vue`'s mobile card list) — fixed each
     time by wrapping one directive's content in its own `<template>`.
  2. A bare `@change="methodName"` (no parens) passes the native DOM `Event` as the method's first
     argument — breaks any handler whose first parameter means something else. Hit on
     `TicketsListView.vue`'s filter `<select>`s (`reload(page = 1)` was receiving an `Event` as `page`)
     — fixed to `@change="reload()"`.
  3. In this Options-API-only project, a plain icon import isn't reachable from a template as a
     `:icon="SomeIcon"` *prop value* unless it's also exposed via `data()` (component-tag usage like
     `<SomeIcon/>` is fine without this — only value bindings need it). Hit in both
     `TicketsListView.vue` and `TicketDetailView.vue`.
  4. `TicketDetailView.vue`'s status/priority selects were originally built with `v-model` plus a
     manual "capture `previous`, revert on error" rollback — but `v-model` mutates the bound value
     *before* the `@change` handler runs, so `previous` was already the new value by the time it was
     read, making the rollback a no-op. Fixed by switching to `:value="ticket.status"` (display-only,
     driven by the already-loaded ticket) + `@change="updateField('status', $event.target.value)"`, so
     the field only ever changes once the server confirms the update; a failed request now correctly
     leaves the select showing the original value with no manual rollback needed.
- Verified: `npm run build` succeeds cleanly (`TicketsListView`, `TicketDetailView`, and all new shared
  components compile and code-split as separate chunks). Not yet verified in an actual browser — same
  limitation as Phase 6.

**Environment note:** the machine-wide fork-exhaustion issue from earlier in the project (`fork:
resource temporarily unavailable`, process count exceeding the 7500 `ulimit -u` cap) recurred briefly
during this phase, blocking `nvm`'s own shell functions specifically. Worked around without the user's
intervention this time by adding node 22's `bin/` directory straight to `PATH` instead of sourcing
`nvm.sh` (which forks several subprocesses on every invocation) — `npm run build` then succeeded
normally. Worth reusing if this recurs again: `export PATH="$HOME/.nvm/versions/node/v22.21.1/bin:$PATH"`
needs no `nvm use` at all.

**Customers, Departments, Categories, Tags — done:** each follows the same shape (list view + a
reusable `*Form.vue` used for both create and edit, `ConfirmDialog` for delete) built around their
existing CRUD endpoints. Customers is paginated/searchable like Tickets; Departments/Categories/Tags
are small organization-wide lists with no pagination (matching what their endpoints actually return —
a plain array, not a paginator). Categories' and Knowledge Base articles' slug fields auto-fill from
the name as the user types, only until they manually edit the slug themselves. New shared
`src/components/ui/ConfirmDialog.vue` (built on top of `Modal`) for destructive-action confirmation —
used by every delete/remove action introduced this phase.

**Members management — done, with one flagged gap:** `MembersListView.vue` lists memberships (status,
invited-by), an `InviteMemberForm` (email + role) posts to `/members/invite`, and resend/remove actions
call the matching Phase 5 endpoints. Since no mail is configured, a successful invite (or resend) shows
the raw invite link in a dismissible banner with a copy button, rather than silently assuming an email
went out. New `AcceptInviteView.vue` (`/accept-invite/:token`, `requiresAuth` + `skipOrganizationCheck`)
auto-submits `POST /members/accept-invite/{token}` once the invitee is logged in and redirects them
into their new organization. **Known gap, not fixed here:** `inviteMember` pre-creates a `User` row
(with a random, unusable password) for a brand-new invitee's email, but `RegisterRequest` requires the
email to be unique — so a genuinely new invitee cannot actually register to claim that account today.
This only affects brand-new emails; an invite to an existing account's email works end-to-end right
now (they just log in normally and the invite link accepts automatically). Flagging this rather than
quietly building a password-set-via-token flow, since that's a real backend auth decision worth
discussing first, not a frontend-only fix.

**Knowledge Base — done, with one noted simplification:** `KnowledgeBaseListView.vue` combines article
management (paginated, status filter, create/edit modal via `ArticleForm`) with lightweight category
management (chips to filter by category, a small modal to add one via `KnowledgeBaseCategoryForm` —
editing/deleting KB categories wasn't built, since the backend only needed creation to make the filter
chips useful this pass). **Known simplification:** the backend's `listArticles` endpoint doesn't support
filtering by category, so the category-chip filter is applied client-side *after* the server's paginated
response — meaning the pagination total/page count shown reflects the unfiltered set while a category
filter is active. Acceptable for now given typical KB sizes; worth a real `knowledge_base_category_id`
query param on the backend if this becomes a problem.

**Verification:** `npm run build` succeeds cleanly (all new views/components compile and code-split).
The machine's fork-exhaustion issue (see below) made `npm run build` itself intermittently fail to even
spawn during this phase; invoking Vite directly (`node node_modules/vite/bin/vite.js build`, skipping
npm's extra shell-spawn layer) succeeded when the wrapped `npm run build` could not — worth trying first
if `npm run build` fails with `EAGAIN`/`fork failed` again. As with the rest of Phase 6–7, no actual
browser has rendered any of this yet.

**Environment note, recurrence:** the fork-exhaustion issue (`fork: resource temporarily unavailable`,
and at one point *all* shell commands — even `true` — returning nothing) recurred twice more during this
phase, each time clearing on its own after a short pause rather than needing external intervention.
Mentioned again here since it's now recurred three times across two sessions; if it keeps happening, it
may be worth the user checking what's actually accumulating processes on this machine rather than
continuing to wait it out each time.

## Phase 7 — closed out: Reports, Organization Settings, Account Settings, invite-flow fix

Per the user's explicit request to "implement everything" and add account settings + a password
visibility toggle, the remaining gaps from the section above are now closed:

**Password visibility toggle — done.** New `frontend/src/components/ui/PasswordInput.vue` (an
eye/eye-off icon button inside the field, `type` toggles between `password`/`text`). Used on every
password field in the app: Login, Register (both fields), Account Settings (all three), and the
new invite-password-setting form — not just the one screen asked for, since leaving the others
inconsistent would read as broken.

**Account Settings — done, new, reachable from the avatar menu regardless of org.** New backend
`AccountController` (`PUT /account` for name/email, `PUT /account/password` for a current-password-
verified change — uses Laravel's built-in `current_password` validation rule) plus
`UpdateAccountRequest`/`UpdateAccountPasswordRequest`. New `AccountSettingsView.vue`, routed as both
`workspace-account` and `admin-account` (same component, two route names) so platform admins — who
have no organization — can still reach it. `stores/auth.js` gained an `updateUser(partial)` action
that merges into the loaded user rather than replacing it, since `/account`'s response deliberately
doesn't re-include `organizations` (only `/me` does).

**Organization Settings — done.** New `OrganizationSettingsController` (`GET`/`PUT
/organization-settings` — name, domain, timezone; gated by `settings.manage` via the Form Request's
`authorize()`) and a real `OrganizationSettingsView.vue` replacing the `ComingSoonView` placeholder.

**Reports — done.** New `ReportController::getOverview` (`GET /reports/overview`, needs
`reports.view`, which every role including `viewer` already has): ticket counts by status/priority,
top 5 categories by volume (with each category's own stored color), a 14-day daily creation trend
computed in PHP (ticket volumes don't justify DB-specific date-truncation SQL), and average
first-response/resolution times computed only from tickets that actually have those timestamps set
(`null`/"—" otherwise, never a fabricated number). `ReportsView.vue` renders this as plain HTML
progress bars using the same status/priority color tokens as `TicketStatusBadge`/`TicketPriorityDot`
— not a charting library, since every bar already carries a direct numeric label.

**Invite-flow gap, fixed.** This was flagged (not silently patched) in the section above: a
brand-new invitee's account was pre-created with an unusable random password, but `RegisterRequest`
requires a unique email, so they had no way to ever authenticate as it. Fixed by moving
`acceptInvite` to a **public** route (`POST /api/accept-invite/{token}`, outside `auth:sanctum`) and
branching on whether the requester is logged in:
- Logged in → unchanged behavior (must match the invited account exactly, 403 otherwise).
- Logged out → the endpoint returns `{ needs_password: true, email }` instead of erroring; the
  frontend (`AcceptInviteView.vue`, now reachable without being authenticated first) shows a
  "set a password to continue" form, and submitting it sets that password, logs the user in
  (`Auth::login` + session regenerate), and accepts in the same request.

The reasoning, documented in code and in `docs/HOW_IT_WORKS.md` §10: possessing the token is the
same proof-of-identity a password-reset-by-link flow already relies on, so letting a logged-out
holder of a valid token set that account's password is not a new trust assumption. Full flow
documented end-to-end in `docs/HOW_IT_WORKS.md`.

**Verification:** `php -l` on every new/changed backend file (clean), `php artisan route:list`
confirms all new routes registered at the expected paths, `npm run build` (via the direct-Vite
workaround noted above) compiles cleanly including every new screen. **Not verified this pass:**
the backend automated test suite — Docker Desktop was not running when this work was verified
(`Cannot connect to the Docker daemon`), so the `clouddesk-mysql` container was unreachable; the
already-known `clouddesk_test` GRANT issue from Phase 6 (see above) is also still outstanding on
top of that. Starting Docker was deliberately not done without asking, given this machine's
repeated resource-exhaustion issues this session — flagged to the user rather than acted on
silently.

**New comprehensive doc:** `docs/HOW_IT_WORKS.md` — a full technical walkthrough (architecture,
multi-tenancy enforcement, the auth/session request lifecycle, roles and permissions, the domain
model, ticket lifecycle, the invite flow above in full, every screen's backend calls, the reports
computation, how to run it locally, and an honest "not built yet" section).

## Permission-driven sidebar + landlord/tenant subdomains

Two related gaps, both raised directly by the user: the sidebar was a hardcoded list in
`OrgWorkspaceLayout.vue` (so an agent/viewer without a permission still *saw* the menu item, even
though the action behind it would 403), and seeded users were generic `"{Org} Admin"`/`"{Org}
Agent"` factory rows rather than real named people — and separately, a request to properly
support landlord/tenant multi-tenancy with each organization reachable at its own subdomain.

**Permission-driven sidebar.** New `modules` table (`Module` model: `parent_id`, `name`, `icon`,
`route_name`, `permission`, `order`) seeded by `ModuleSeeder` — the exact tree that used to be
hardcoded, now data. `GET /api/sidebar` (`NavigationController`) returns it pruned to what the
caller's permissions actually allow: a leaf is dropped if its `permission` isn't in
`$user->getAllPermissions()`, and a section is dropped once all its children are. `OrgWorkspaceLayout.vue`
fetches this once on mount and maps each `icon` string to its Lucide component — nothing about the
menu's structure or visibility is hardcoded in Vue anymore.

**Real seeded users.** `OrganizationSeeder` now creates 7 named people per organization (14
total: Sarah Chen, Marcus Webb, Priya Patel, Diego Ramirez, Amara Okafor, Liam Sullivan, Noor
Haddad for Acme Logistics; a matching Northwind Retail roster), each with the role they actually
hold (1 admin, 4 agents, 2 viewers per org) and a real-looking `name@{org-domain}` email. Every
seeded person's password is `password` — intentionally a known, documented dev-only credential
(see `docs/HOW_IT_WORKS.md`), so permission-based UI behavior can be checked by actually logging
in as each role, not just inferred from code.

**Landlord/tenant subdomains.** Rather than a full database-per-tenant rewrite (considered and
explicitly rejected — see reasoning in chat: CloudDesk's existing `organization_id` row-level
scoping is already a legitimate multi-tenancy pattern, and switching to database-per-tenant would
mean rewriting every controller/model/migration for a problem — data-residency-grade isolation —
this project doesn't have), each organization now also resolves from its own subdomain:
- `Organization::resolveFromHost($host)` — strips `config('app.central_domain')` (env
  `CENTRAL_DOMAIN`) off the host; `{slug}.{central domain}` resolves that org, reserved labels
  (`app`/`api`/`www`) and anything off the central domain return null.
- `SetOrganizationContext` calls this first: a tenant subdomain is authoritative over the session
  (visiting `acme.…` always means "act as Acme," even if the session remembers a different org),
  and a non-member visiting a real tenant's subdomain gets 403 rather than silently falling back
  to one of their other orgs. Off the central domain, the original session-based pick is unchanged.
- `AuthController::login` rejects credentials valid for a *different* organization than the one
  the request's subdomain names — a clear 422 at login rather than a confusing 403 on the very
  next request.
- New landlord-only area: `EnsurePlatformAdmin` middleware (alias `platform.admin`), `GET`/`POST
  /api/admin/organizations` (`OrganizationController`) — creates the tenant shell and seeds its
  admin/agent/viewer roles; inviting its first real admin is the existing `members.invite` flow,
  unchanged. Frontend: `OrganizationsListView.vue` (replaces the `ComingSoonView` placeholder at
  `admin-organizations`) lists orgs with a copy-able login URL and a create form.
- The org-switcher dropdown (`AppTopbar.vue`) now does a full-page navigation to the target org's
  subdomain (`buildTenantUrl()` in `src/lib/tenant.js`, swaps the current host's first label)
  instead of calling an API and re-rendering in place — matches the "you are now acting as a
  different tenant" model. The old `POST /organizations/{id}/switch` endpoint/store action is
  removed from the frontend (dead code) but the backend route and test coverage for the
  session-based fallback remain, since the central domain still uses it.
- `SANCTUM_STATEFUL_DOMAINS`/CORS `allowed_origins_patterns` widened to a wildcard
  (`*.{central domain}`) so every tenant subdomain's cookie/CSRF/CORS handling works without
  listing organizations individually — they're created at runtime, so a fixed list was never
  workable. Confirmed this doesn't require any DNS/hosts setup locally: Laravel Valet's `*.test`
  wildcard (`/etc/resolver/test` → `127.0.0.1`) already resolves arbitrary subdomains.

**New test coverage:** `tests/Feature/TenancySubdomainTest.php` — subdomain resolution wins over
session, a non-member is 403'd, login is rejected/accepted correctly per-subdomain, platform-admin
gating on org creation, and the sidebar permission filter. One real bug caught by these tests
before they were trusted: the first version used `withServerVariables(['HTTP_HOST' => ...])` on a
*relative* test URL, which never actually reached `getHost()` — two of the tests were silently
passing by accident (session fallback happened to agree with the expected tenant). Fixed by
requesting an absolute tenant URL instead (`http://{slug}.cloud_desk.test/...`), which Symfony's
`Request::create()` reliably derives the host from.

**Also fixed in passing:** `SANCTUM_STATEFUL_DOMAINS` no longer including `localhost:5173` (after
the custom-hostname switch earlier this session) had silently broken session attachment for every
test using the `Origin: http://localhost:5173` convention — added back alongside the new wildcard.
Two pre-existing stale tests in `OrganizationMembershipTest.php` still hit the old
`/api/members/accept-invite/{token}` path from before this session's invite-flow fix moved it to
`/api/accept-invite/{token}`; updated to the current path. `OrganizationController::createOrganization`
initially returned `status`/`timezone`/`members_count` as `null` right after creation, since
Eloquent doesn't know a column's DB-level default until the model is refreshed — fixed with
`->refresh()->loadCount('users')`.

**Verification:** full backend suite — `php artisan test` — **45/45 passing** (first time this
project's test suite has been confirmed green end-to-end; the previously-outstanding
`clouddesk_test` GRANT issue is resolved as a side effect of the `migrate:fresh --seed` the user
ran). `npm run build` clean. Manual `curl`-based smoke test of the full subdomain flow: tenant
login, cross-tenant login rejection, permission-filtered `/sidebar` response for a viewer,
landlord org creation.

## Toast notifications, real mail, customer portal (done 2026-12-16)

- **Toast notifications:** `useToastStore` (push/dismiss, auto-dismiss after 4s) +
  `ToastContainer.vue` (fixed top-right, mounted globally in `App.vue`). A generic axios response
  interceptor in `src/lib/api.js` fires a toast for every successful mutating request, except a
  `SKIP_GENERIC_TOAST` list of auth/portal paths that already show their own specific toast
  (login/logout/register/verify) wired directly into the relevant store actions.
- **Clipboard fix:** `navigator.clipboard` is `undefined` outside a secure context, and this app
  runs on plain `http://*.cloud_desk.test` — the existing invite/org-login copy buttons were
  silently failing. `src/lib/clipboard.js` falls back to a hidden-textarea + `execCommand('copy')`.
  The copy-link banners themselves are unchanged (deliberately kept as the permanent fallback
  alongside email, not replaced by it).
- **Real mail driver:** `mailpit` service added to `docker-compose.yml` (SMTP :1025, web UI
  :8025). `MAIL_MAILER=smtp` against it in dev. `Organization::tenantUrl()` builds invite/login
  links on the org's own subdomain. `OrganizationInviteMail` and `CustomerLoginLinkMail` implement
  `ShouldQueue` and are dispatched with `->queue()` — backed by the **already-running local Redis**
  (Homebrew `redis-server` on 6379; a `redis:7` container was tried first but hit a port conflict,
  so there's no redis service in `docker-compose.yml`). Verified end-to-end by hand: queuing a
  login-link mail landed it in Redis's `clouddesk-database-queues:default` list, `php artisan
  queue:work --once` drained it, and Mailpit received the real SMTP message. A worker process
  must be running (`php artisan queue:work`) for this mail to ever send — that's the first real
  background process this app needs, and a natural first thing to containerize/manage via k8s.
- **Customer portal, backend:** passwordless magic-link auth via a new `customer` Sanctum/session
  guard (`config/auth.php`) — `Customer` now implements `Authenticatable`. New
  `EnsureCustomerPortalTenant` middleware (alias `customer.tenant`) resolves the tenant from host
  for every portal route. `PortalAuthController` (`requestLink`/`verify`/`logout`/`me`) never
  reveals whether an email matched a customer, issues a 15-minute single-use token.
  `PortalTicketController` scopes everything to `$customer->tickets()` and filters messages to
  `type = 'reply'` only — `internal_note` rows never reach a customer. New
  `tests/Feature/CustomerPortalTest.php` (4 tests: no-enumeration, full verify→list→create flow +
  single-use token, cross-customer ticket/note isolation, cross-tenant session rejection).
- **Customer portal, frontend:** separate `usePortalAuthStore` (own identity, same session-cookie
  mechanism, never touches staff auth) + `PortalLoginView`, `PortalVerifyView`, `PortalLayout`,
  `PortalTicketsListView` (list + new-ticket modal), `PortalTicketDetailView` (detail + reply
  form) — reusing `Pagination`/`TicketStatusBadge`/`EmptyState`/`Modal` from the staff UI. Router's
  `beforeEach` exits immediately for `meta.portal` routes, same pattern as `AcceptInviteView`'s ad
  hoc flow.
- **Platform-admin placeholders replaced with real pages:** `PlatformAdminController`
  (`dashboard`, `settings`, `listUsers`/`promoteUser`/`revokeUser`) + `GET /admin/dashboard`,
  `GET /admin/settings`, `GET|POST /admin/users`, `DELETE /admin/users/{user}`.
  `AdminDashboardView.vue` (org/ticket/admin counts + recent organizations),
  `PlatformUsersView.vue` (grant/revoke platform-admin access by email, self-revoke blocked),
  `PlatformSettingsView.vue` (read-only system info: central domain, mail/queue driver, PHP/Laravel
  version). New `tests/Feature/PlatformAdminTest.php` (7 tests).

**Verification:** full backend suite — `php artisan test` — **56/56 passing**. `vite build` clean
for both the portal views and the new admin views. Queue→mail flow confirmed by hand per above.

## Next Steps

- Do a real visual smoke test of the whole application in an actual browser — every verification
  so far has been `curl`/build/test-based, never an actual rendered page.
- No frontend test suite exists yet (backend has 56 passing tests; frontend has none).
- **Nothing else on the application side is outstanding.** From here the open work is
  infrastructure: containerizing the backend/frontend/queue-worker, CI, a deployment target,
  reverse proxy + TLS for real domains, logging/monitoring, and backups — none of which exist yet.

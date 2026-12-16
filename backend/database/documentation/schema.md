# CloudDesk — Database Schema (Phase 4)

Status: Phase 4 deliverable. Describes the schema as implemented in `database/migrations/`.
Source of truth is the migrations themselves; this document explains the *why* behind the shape,
not just the *what* (which `php artisan schema:dump` or reading the migrations already shows).

## Engine

MySQL 8.4 LTS (Homebrew `mysql@8.4`, local dev instance on port 3307 to avoid colliding with the
MariaDB 11.7 instance other `~/Sites` projects use on 3306 — see `docs/PROGRESS.md` Phase 4 notes).
Migrations avoid MySQL-8-only syntax where a MariaDB-compatible equivalent exists (e.g. no native
`SEQUENCE` objects, no `INSERT ... RETURNING`), so the schema would still run on MariaDB if the
local dev engine ever needs to change back.

## Multi-tenancy model

CloudDesk is multi-tenant at the **organization** level. Every tenant-owned table carries an
`organization_id` foreign key (`cascadeOnDelete`), and every query in application code must be
scoped to the current organization — enforced in Phase 5 via a global Eloquent scope, verified here
in Phase 4 via migration-level isolation tests (two seeded organizations, assert no cross-tenant
leakage at the query level).

Two kinds of identity exist on top of the single `users` table:

- **Platform admin** (`users.is_platform_admin`): CloudDesk's own staff, operating the Platform
  Admin screens (Organizations list, Platform Users, Platform Settings). Not organization-scoped.
  Kept as a plain boolean rather than a Spatie role, because Spatie's teams feature expects a
  non-null team id for scoped roles — mixing a "no team" global role into that same system adds
  complexity Phase 4 doesn't need. Revisit only if platform-admin permissions need to become
  granular (e.g. read-only vs. full platform admin).
- **Organization member** (`organization_user` pivot + Spatie roles scoped by `organization_id`):
  a user can belong to multiple organizations with a different role in each. Spatie
  `laravel-permission` is configured with `teams => true` and `team_foreign_key => organization_id`
  (see `config/permission.php`), so `model_has_roles` / `model_has_permissions` carry an
  `organization_id` column and the same `User` row can be `admin` in one org and `agent` in another.

## Tables

### `users` (extends Laravel's default)
Added columns: `is_platform_admin` (bool, default false), `avatar_path` (nullable string),
`timezone` (string, default `UTC`), `locale` (string, default `en`), `last_login_at` (nullable
timestamp). Laravel's own `name`/`email`/`password` columns are unchanged.

### `organizations`
`id`, `name`, `slug` (unique), `domain` (nullable, unique — for future email-domain-based
auto-join), `logo_path` (nullable), `status` (enum: `active`, `suspended`, default `active`),
`timezone`, `settings` (json, nullable), `created_at`/`updated_at`, `deleted_at` (soft delete —
platform admins suspend/restore an org rather than hard-deleting tenant data by accident).

`settings` is a single json column, not a separate key-value table: the settings surfaced in the
design system (branding, business hours, notification toggles) are per-org singleton config, read
and written as a whole on the Organization Settings screen, not queried individually at scale. A
dedicated table would be premature structure for data that's always read/written together.

### `organization_user` (membership pivot)
`organization_id`, `user_id`, `status` (enum: `invited`, `active`, `suspended`), `invited_by`
(nullable FK to `users`), `invited_at`, `joined_at` (nullable — set when an invite is accepted).
Unique on `(organization_id, user_id)`. Role assignment itself lives in Spatie's tables, not here —
this pivot only tracks *membership lifecycle*, which Spatie has no concept of.

### `departments`
`organization_id`, `name`, `description` (nullable), `is_default` (bool) — the department new
tickets fall into when none is chosen. Unique `(organization_id, name)`.

### `department_user` (agent ↔ department pivot)
`department_id`, `user_id`. Which departments an agent can be assigned tickets from.

### `customers`
`organization_id`, `name`, `email`, `phone` (nullable), `company` (nullable), `avatar_path`
(nullable), `metadata` (json, nullable — free-form CRM-ish fields support staff add ad hoc),
timestamps. Unique `(organization_id, email)` — a customer is scoped to one organization; the same
email can be a customer of two different CloudDesk tenants independently.

### `categories` (ticket categories)
`organization_id`, `parent_id` (nullable, self-referencing, `nullOnDelete` — one level of nesting
is all the design calls for, but self-reference costs nothing extra to support deeper nesting later),
`name`, `slug`, `color` (hex string, for the badge dot), `order` (unsigned int, manual sort).

### `tags`
`organization_id`, `name`, `color`. Unique `(organization_id, name)`.

### `tickets`
`organization_id`, `number` (unsigned int — per-organization sequential display id, e.g. "#142";
unique `(organization_id, number)`; assigned by application logic in Phase 5, column defined now),
`customer_id`, `department_id` (nullable), `category_id` (nullable), `assigned_to` (nullable FK to
`users` — the agent), `subject`, `status` (enum: `open`, `in_progress`, `waiting_customer`,
`resolved`, `closed`; matches the design system's five ticket-status colors exactly), `priority`
(enum: `low`, `medium`, `high`, `urgent`; matches the design system's priority dots), `source` (enum:
`portal`, `email`, `api`), `first_response_at`, `resolved_at`, `closed_at`, `due_at` (all nullable
timestamps, drive SLA/reporting in later phases), timestamps, `deleted_at` (soft delete — tickets
are never hard-deleted, only closed, for audit/compliance reasons typical of a support product).

### `ticket_tag` (pivot)
`ticket_id`, `tag_id`.

### `ticket_messages`
`ticket_id`, `user_id` (nullable — set when an agent authored it), `customer_id` (nullable — set
when the customer authored it; exactly one of `user_id`/`customer_id` is set, enforced in Phase 5
model logic, not a DB constraint MySQL can express cleanly), `type` (enum: `reply`, `internal_note` —
internal notes are never shown on the customer portal, per the design system's ticket-detail tab
split), `body` (longtext), timestamps.

### `attachments` (polymorphic)
`attachable_type`, `attachable_id` (morph pair — currently only attached to `ticket_messages`, kept
polymorphic so Knowledge Base articles can reuse the same table in a later phase instead of growing
a second near-identical one), `original_name`, `disk`, `path`, `mime_type`, `size` (bytes),
timestamps.

### `knowledge_base_categories`
`organization_id`, `parent_id` (nullable, self-referencing), `name`, `slug`, `order`.

### `knowledge_base_articles`
`organization_id`, `knowledge_base_category_id` (nullable), `author_id` (FK to `users`), `title`,
`slug`, `content` (longtext), `status` (enum: `draft`, `published`), `is_public` (bool — visible on
the unauthenticated help-center surface vs. agent-only internal KB), `views_count` (unsigned int,
default 0), `published_at` (nullable), timestamps. Unique `(organization_id, slug)`.

### `audit_logs`
`organization_id` (nullable — platform-level actions have no org), `user_id` (nullable — system
actions have no user), `action` (string, e.g. `ticket.status_changed`), `subject_type`,
`subject_id` (morph pair), `changes` (json, nullable — before/after diff), `ip_address` (nullable),
`user_agent` (nullable), `created_at` only (no `updated_at` — audit rows are immutable by
definition; nothing should ever update one).

A custom table rather than a package (e.g. `spatie/laravel-activitylog`) because the shape needed
here is narrow and specific (org-scoped, two nullable actor types); pulling in a package for a
handful of columns would be the heavier choice, not the lighter one.

### `platform_settings`
`key` (string, primary), `value` (json, nullable). A genuine global key-value table — unlike
per-organization settings, there is no single "owner" row to hang a json column off; this is
CloudDesk's own instance-wide config (e.g. default trial plan, maintenance mode), read by platform
admin screens only.

### Spatie `laravel-permission` tables (published, teams enabled)
`permissions`, `roles` (+ `organization_id` team column), `model_has_permissions`,
`model_has_roles` (+ `organization_id`), `role_has_permissions` — standard package tables, see
`config/permission.php` for the team configuration. Seeded roles per organization: `admin`,
`agent`, `viewer` (seeder in `database/seeders/RolePermissionSeeder.php`).

### `notifications`
Laravel's standard polymorphic notifications table (`php artisan notifications:table`), used as-is
for in-app notification bell entries. No CloudDesk-specific columns needed — `notifiable` already
scopes to a `User`, and a user's organization membership scopes which notifications are relevant.

## What Phase 4 deliberately does not implement

- SLA/business-hours calculation logic — columns (`due_at`, `first_response_at`) exist; the logic
  that populates them is Phase 5 (backend feature implementation).
- Ticket numbering assignment logic — the `number` column and its unique-per-org constraint exist;
  the atomic increment-and-assign logic is Phase 5, since it's business logic, not schema.
- Full-text search indexes on ticket/message bodies — will be added once Phase 5 defines the actual
  search feature's requirements (MySQL fulltext vs. a dedicated search service), to avoid indexing
  for a query shape that doesn't exist yet.

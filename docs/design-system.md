# CloudDesk — Design System

Status: Phase 2 deliverable. This document is the single source of truth for CloudDesk's visual
language. All frontend work in later phases must conform to it. Changes to this document after
Phase 7 begins should be treated as a design-direction change and flagged explicitly, not made
silently inside a page's implementation.

## 1. Product Visual Identity

CloudDesk is a multi-tenant customer support platform. The visual identity needs to communicate:

- **Calm competence** — support agents live in this UI for 8 hours a day. Nothing should vibrate,
  nothing should beg for attention unless it genuinely needs it (an urgent ticket, a failed action).
- **Density without clutter** — ticket lists, tables and inboxes are the core surface. Favor compact,
  legible rows over generous whitespace in data-heavy views; favor generous whitespace in settings,
  onboarding and empty states.
- **Trustworthy neutrality** — CloudDesk is infrastructure for other companies' customer
  relationships. The chrome (nav, shell, tables) stays quiet and neutral; color is reserved for
  status, priority, and a single brand accent, not decoration.

Reference points (mood, not pixels): Linear's restraint and speed, Stripe's typographic precision,
Attio's data-dense tables, Intercom's conversational warmth in the ticket thread, Crisp/Zendesk's
clear status affordances. Nothing here is copied — no component, icon set or layout is lifted
directly from any of them.

### Tone in UI copy

- Buttons: verbs, not nouns. "Create ticket", not "New".
- Empty states: one sentence describing what will appear, one action to produce it.
- Errors: state what failed and what to do next. Never a bare "Something went wrong."

## 2. Design Tokens — Color

Colors are defined as CSS custom properties on `:root` (light theme) and overridden under
`:root.dark` (dark theme, toggled by adding/removing the `dark` class on `<html>`). Tailwind is
configured to read these variables via `rgb(var(--...) / <alpha-value>)` so Tailwind's opacity
modifiers (`bg-surface/50`) keep working.

### 2.1 Primitive palette

A neutral gray scale (slate-leaning, slightly cool) plus one brand accent (indigo) and four
semantic hues (success/green, warning/amber, danger/red, info/blue). Values are plain RGB triples
for use inside `rgb(var(--x) / <alpha-value>)`.

```css
:root {
  /* Neutral scale (cool slate) */
  --gray-0:   255 255 255;
  --gray-50:  248 249 251;
  --gray-100: 241 243 246;
  --gray-200: 229 232 238;
  --gray-300: 209 213 222;
  --gray-400: 165 171 184;
  --gray-500: 124 131 147;
  --gray-600: 92 99 115;
  --gray-700: 66 72 87;
  --gray-800: 42 46 58;
  --gray-900: 24 27 36;
  --gray-950: 14 16 22;

  /* Brand accent — indigo */
  --brand-50:  238 239 255;
  --brand-100: 224 226 255;
  --brand-200: 195 199 255;
  --brand-300: 157 160 255;
  --brand-400: 122 118 255;
  --brand-500:  91  82 247;  /* primary */
  --brand-600:  73  61 219;
  --brand-700:  58  47 181;
  --brand-800:  45  37 140;
  --brand-900:  36  31 104;

  /* Semantic hues */
  --green-500:  34 173 110;
  --green-600:  25 143  92;
  --green-50:  234 250 242;

  --amber-500: 217 143  22;
  --amber-600: 180 113  12;
  --amber-50:  253 244 227;

  --red-500:   222  70  70;
  --red-600:   190  47  47;
  --red-50:    253 236 236;

  --blue-500:   43 127 226;
  --blue-600:   29 103 194;
  --blue-50:   231 243 253;
}
```

### 2.2 Semantic tokens (light theme — default on `:root`)

```css
:root {
  --bg-app:        var(--gray-50);
  --bg-surface:    var(--gray-0);     /* cards, panels, modals */
  --bg-surface-2:  var(--gray-100);   /* nested surface, table header, hover row */
  --bg-inset:      var(--gray-100);   /* input backgrounds */
  --bg-overlay:    0 0 0;             /* used at low alpha for scrims */

  --border-subtle: var(--gray-200);
  --border-default:var(--gray-300);
  --border-strong: var(--gray-400);

  --text-primary:  var(--gray-900);
  --text-secondary:var(--gray-600);
  --text-tertiary: var(--gray-500);
  --text-disabled: var(--gray-400);
  --text-on-brand: var(--gray-0);

  --brand:         var(--brand-500);
  --brand-hover:   var(--brand-600);
  --brand-active:  var(--brand-700);
  --brand-subtle:  var(--brand-50);
  --brand-ring:    var(--brand-400);

  --success:       var(--green-600);
  --success-subtle:var(--green-50);
  --warning:       var(--amber-600);
  --warning-subtle:var(--amber-50);
  --danger:        var(--red-600);
  --danger-subtle: var(--red-50);
  --info:          var(--blue-600);
  --info-subtle:   var(--blue-50);

  --focus-ring:    var(--brand-400);
}
```

### 2.3 Semantic tokens (dark theme — `:root.dark` override)

```css
:root.dark {
  --bg-app:        var(--gray-950);
  --bg-surface:    var(--gray-900);
  --bg-surface-2:  var(--gray-800);
  --bg-inset:      var(--gray-800);
  --bg-overlay:    0 0 0;

  --border-subtle: var(--gray-800);
  --border-default:var(--gray-700);
  --border-strong: var(--gray-600);

  --text-primary:  var(--gray-50);
  --text-secondary:var(--gray-400);
  --text-tertiary: var(--gray-500);
  --text-disabled: var(--gray-600);
  --text-on-brand: var(--gray-0);

  --brand:         var(--brand-400);
  --brand-hover:   var(--brand-300);
  --brand-active:  var(--brand-200);
  --brand-subtle:  38 35 69;   /* custom dark-mode brand wash, not a primitive */
  --brand-ring:    var(--brand-400);

  --success:       var(--green-500);
  --success-subtle:20 42 34;
  --warning:       var(--amber-500);
  --warning-subtle:46 36 16;
  --danger:        var(--red-500);
  --danger-subtle: 48 24 24;
  --info:          var(--blue-500);
  --info-subtle:   18 34 54;

  --focus-ring:    var(--brand-400);
}
```

### 2.4 Ticket status colors (semantic, theme-aware via the tokens above)

| Status | Token | Badge bg | Badge text |
|---|---|---|---|
| Open | `--info` | `--info-subtle` | `--info` |
| In Progress | `--brand` | `--brand-subtle` | `--brand` |
| Waiting for Customer | `--warning` | `--warning-subtle` | `--warning` |
| Resolved | `--success` | `--success-subtle` | `--success` |
| Closed | `--text-tertiary` | `--bg-surface-2` | `--text-secondary` |

### 2.5 Ticket priority colors

| Priority | Indicator |
|---|---|
| Low | `--gray-400` dot |
| Medium | `--blue-500` dot |
| High | `--amber-500` dot |
| Urgent | `--red-500` dot, bold label, used sparingly — this is the one place color may feel "loud" |

## 3. Typography

- **Font family:** `Inter` (variable font), loaded via self-hosted woff2 (no third-party CDN
  dependency for a product handling customer data). Fallback stack:
  `Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif`.
- **Monospace** (ticket IDs, API keys, code blocks): `"JetBrains Mono", ui-monospace, SFMono-Regular, monospace`.

### Type scale (rem, 1rem = 16px base)

| Token | Size | Line height | Weight | Use |
|---|---|---|---|---|
| `text-xs` | 0.75rem / 12px | 1rem | 500 | Badges, table meta, timestamps |
| `text-sm` | 0.8125rem / 13px | 1.25rem | 400/500 | Table body, form labels, secondary UI text |
| `text-base` | 0.875rem / 14px | 1.5rem | 400 | Default body text, this is the app's base size |
| `text-md` | 1rem / 16px | 1.5rem | 400/500 | Card titles, modal body |
| `text-lg` | 1.125rem / 18px | 1.75rem | 600 | Section headings |
| `text-xl` | 1.375rem / 22px | 1.75rem | 600 | Page titles |
| `text-2xl` | 1.75rem / 28px | 2.25rem | 700 | Dashboard hero numbers, auth page headings |

Note the base UI size is 14px, not the Tailwind default 16px — this is deliberate for a dense,
data-heavy SaaS product (matches the density of Linear/Attio). Marketing/auth pages may use larger
scale steps for headings.

- **Font weights used:** 400 (regular), 500 (medium — labels, nav items, table headers), 600
  (semibold — headings, emphasis), 700 (bold — large numbers only). Never go below 400 or use 300;
  thin weights fail contrast at small sizes.

## 4. Spacing System

4px base unit, Tailwind's default scale is used as-is (`p-1` = 4px ... `p-4` = 16px ...). Documented
here only to standardize *conventions*, not to redefine the scale:

- Component internal padding: `p-3` (12px) for compact controls (table cells, inputs), `p-4` (16px)
  for cards, `p-6` (24px) for modal bodies and settings panels.
- Stack spacing between form fields: `space-y-4` (16px).
- Section spacing on a page (between cards/groups): `space-y-6` (24px) on mobile, `space-y-8` (32px)
  from `lg` up.
- Page container padding: `px-4` mobile, `px-6` tablet, `px-8` desktop.

## 5. Border Radii

| Token | Value | Use |
|---|---|---|
| `rounded-sm` | 4px | Checkboxes, small badges |
| `rounded-md` | 6px | Inputs, buttons, dropdown items |
| `rounded-lg` | 8px | Cards, table containers |
| `rounded-xl` | 12px | Modals, drawers, popovers |
| `rounded-full` | 9999px | Avatars, pills/badges, toggle switches |

No sharp (0px) corners anywhere in the product — it's the one deliberate "never do this."

## 6. Shadows / Elevation

Shadows are intentionally soft and low-contrast (dark mode uses a border instead of a shadow, since
box-shadows read poorly on dark backgrounds).

```css
--shadow-sm: 0 1px 2px rgb(0 0 0 / 0.04);                                  /* input focus, buttons */
--shadow-md: 0 2px 8px rgb(0 0 0 / 0.06), 0 1px 2px rgb(0 0 0 / 0.04);     /* dropdowns, popovers */
--shadow-lg: 0 8px 24px rgb(0 0 0 / 0.10), 0 2px 6px rgb(0 0 0 / 0.06);    /* modals, drawers */
```

Dark theme: replace `--shadow-lg`/`--shadow-md` usage on floating surfaces with
`0 0 0 1px rgb(var(--border-default))` plus a cheaper shadow, so panels read as "lifted" via
contrast and border rather than a glow.

## 7. Layout Rules

### 7.1 Shell structure (organization workspace & platform admin)

```
┌─────────────────────────────────────────────┐
│ Top bar (56px): logo/org switcher · search · notif bell · avatar menu │
├───────────┬─────────────────────────────────┤
│ Sidebar   │ Page header (title, actions)    │
│ 240px     ├─────────────────────────────────┤
│ (64px     │ Page content (scrolls           │
│ collapsed)│ independently of sidebar)        │
└───────────┴─────────────────────────────────┘
```

- Sidebar: fixed width 240px expanded, 64px collapsed (icon-only, tooltip on hover). Collapses
  automatically below the `lg` breakpoint into an overlay drawer triggered by a hamburger in the
  top bar.
- Top bar is fixed/sticky, 56px tall, same on every authenticated screen.
- Max content width inside the page content area: none for tables/lists (they use full available
  width); `max-w-3xl` for single-column forms (settings, profile) centered in the available space.

### 7.2 Customer portal shell

Lighter shell than the agent workspace: top bar only (no persistent sidebar), with a simple
horizontal nav (Dashboard / My Tickets / Knowledge Base / Profile) that collapses into a mobile
menu below `md`. The customer portal should feel like a help center, not an admin panel.

### 7.3 Auth screens

Centered single card, `max-w-md`, on a plain `--bg-app` background. No sidebar, no top bar except a
small logo top-left.

## 8. Responsive Breakpoints

Matches Tailwind defaults, used consistently rather than introducing custom breakpoints:

| Name | Min width | Notes |
|---|---|---|
| (default) | 375px | Base mobile styles are the default, unprefixed classes |
| `sm` | 640px | Rarely used as a distinct step; mostly mobile→md jump matters |
| `md` | 768px | Tablet: sidebar still overlay, 2-column forms allowed |
| `lg` | 1024px | Persistent sidebar appears; tables show full column sets |
| `xl` | 1280px | "Laptop" per spec; comfortable multi-pane layouts (e.g. ticket list + preview) |
| `2xl` | 1440px | "Desktop"; content max-widths engage so lines don't over-stretch |

Design mobile-first: base Tailwind classes target 375px, then add `md:`/`lg:`/`xl:` overrides.
Tables convert to stacked card lists below `md`. Dialogs become full-screen sheets below `md` rather
than centered modals.

## 9. Icon Usage

- **Library:** `lucide-vue-next` exclusively. No other icon set, no inline hand-drawn SVGs except
  for the CloudDesk logomark itself.
- **Sizes:** 16px (`size="16"`) inside buttons/inputs/table rows and inline with `text-sm`/`text-base`
  text; 20px in nav items and page headers; 24px for empty-state illust<br>-adjacent icons and modal
  header icons.
- **Stroke width:** default Lucide stroke (2px) everywhere — never mix stroke widths on the same
  screen.
- **Color:** icons inherit `currentColor`; they take `--text-secondary` by default, `--text-primary`
  when active/selected, and the relevant semantic color only when the icon *is* the status indicator
  (e.g. a red alert-circle next to "Urgent").

## 10. Navigation Patterns

- **Primary nav (sidebar):** grouped into sections with small uppercase `text-xs` `--text-tertiary`
  group labels (Workspace / Manage / Settings). Active item: `--brand-subtle` background, `--brand`
  text and icon, left 2px accent bar.
- **Secondary nav (tabs):** underline-style tabs for switching sub-views within a page (e.g. ticket
  detail: Conversation / Internal Notes / Activity). Active tab: `--text-primary` + `--brand`
  underline.
- **Breadcrumbs:** used only two levels deep max (e.g. Customers / Jane Doe), `text-sm`
  `--text-secondary` with `--text-primary` on the final (current) crumb.
- **Command/search:** a top-bar search input that expands into a command palette (`⌘K`) for jumping
  to tickets/customers — planned for a later phase, reserve the top-bar space for it now.

## 11. Component Styles & Interaction States

General state rules applied to all interactive components:

- **Default → Hover:** background shifts one step toward `--bg-surface-2`/`--brand-hover`; cursor
  pointer; transition `150ms ease`.
- **Focus-visible:** every focusable element gets a 2px `--focus-ring` outline with 2px offset —
  never removed, only restyled. Keyboard accessibility is not optional.
- **Active/pressed:** background shifts a further step (`--brand-active`), no layout shift (no
  scale transforms on press).
- **Disabled:** `opacity-50`, `cursor-not-allowed`, no hover/focus state changes, `text-disabled`
  token for any label text.
- **Loading:** buttons show an inline spinner replacing the leading icon and keep their width
  (no layout jump); the label stays visible or switches to a short "-ing" form ("Saving…").
- **Error (forms):** input border → `--danger`, a `text-xs` `--danger` message below the field, and
  an `alert-circle` icon at the field's trailing edge.

### Component reference

| Component | Key spec |
|---|---|
| **Button — primary** | `bg-brand text-on-brand`, `rounded-md`, `h-9 px-4 text-sm font-medium`, hover `bg-brand-hover`, focus ring |
| **Button — secondary** | `bg-surface border border-default text-primary`, same sizing, hover `bg-surface-2` |
| **Button — ghost** | transparent bg, `text-secondary`, hover `bg-surface-2` + `text-primary` |
| **Button — destructive** | `bg-danger text-on-brand`, used only behind a confirm step |
| **Input / Textarea** | `bg-inset border border-default rounded-md h-9 px-3 text-sm`, focus: border `--brand` + ring |
| **Select / Dropdown** | Same shell as Input; menu panel `bg-surface shadow-md rounded-lg border-subtle`, items `h-8 px-2 rounded-md`, hover `bg-surface-2` |
| **Card** | `bg-surface border border-subtle rounded-lg shadow-sm`, `p-4` or `p-6` |
| **Badge** | `rounded-full px-2 py-0.5 text-xs font-medium`, uses the semantic subtle/bg + text pair |
| **Table** | Sticky header `bg-surface-2 text-xs uppercase text-tertiary`, rows `border-b border-subtle`, hover row `bg-surface-2`, `text-sm` cells, row height 44px desktop / card layout below `md` |
| **Modal** | Centered, `max-w-lg` default, `rounded-xl shadow-lg`, scrim `bg-overlay/50`, full-screen sheet below `md` |
| **Drawer** | Slides from right, `w-full max-w-md`, used for ticket quick-view and filters panel |
| **Tooltip** | `bg-gray-900 text-gray-0` (always dark regardless of theme, for contrast), `text-xs rounded-md px-2 py-1` |
| **Tabs** | Underline style described in §10 |
| **Pagination** | Numbered + prev/next, current page `bg-brand-subtle text-brand rounded-md` |
| **Avatar** | `rounded-full`, initials fallback on `--brand-subtle`/`--brand`, sizes 24/32/40px |
| **Toast** | Bottom-right stack, `bg-surface shadow-lg border-subtle rounded-lg`, left accent bar in semantic color, auto-dismiss 5s with hover-pause |
| **Empty state** | Centered icon (24px, `--text-tertiary`) + `text-md` heading + `text-sm` secondary copy + one primary action |
| **Error state** | Same layout as empty state but icon/heading in `--danger`, includes a retry action |
| **Loading state** | Skeleton blocks (`bg-surface-2` pulsing) matching the real content's shape — never a bare spinner for list/table content; a spinner is fine for button-level/inline loading |

## 12. Theme Toggle Behavior

- Three states exposed to the user: **Light**, **Dark**, **System**.
- Stored in `localStorage` under `cloudesk:theme`; on load, a tiny inline script (before Vue mounts)
  reads this and applies the `dark` class to `<html>` immediately, to avoid a flash of the wrong
  theme.
- "System" subscribes to `window.matchMedia('(prefers-color-scheme: dark)')` and updates live if the
  OS theme changes while the app is open.
- Toggle lives in the top bar (icon button, sun/moon/monitor cycling) and in Settings as an explicit
  three-way control.

## 13. Screen Inventory (planned before implementation)

**Auth:** Login · Register · Forgot Password · Reset Password · Organization Onboarding (create org
or accept invite).

**Platform admin** (Super Admin only): Dashboard · Organizations (list) · Organization Detail ·
Platform Users · Platform Settings.

**Organization workspace:** Dashboard · Tickets (list) · Ticket Detail · Customers (list) · Customer
Detail · Departments · Teams · Categories · Tags · Knowledge Base (list/categories) · KB Article
Editor · Notifications · Reports · Analytics · Members · Roles & Permissions · Organization Settings
(general, billing, departments shortcuts).

**Customer portal:** Dashboard · Submit Ticket · My Tickets · Ticket Detail (customer view, no
internal notes) · Knowledge Base · Profile.

Each screen above will get its own short layout note in `docs/architecture.md` once Phase 7 begins;
this document defines the *system* they're all built from, not a mock of every screen.

## 14. What This Document Deliberately Leaves Out

- Pixel-exact Figma mockups — none exist; this spec plus the component table is the contract for
  implementation.
- Marketing/landing page design — out of scope until the product itself is functional.
- Illustration style for empty states — placeholder: a single-color Lucide icon until/unless a
  custom illustration set is commissioned later.

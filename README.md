# Cauce — Fase 0 / inicio

Foundation + design system for the notary workflow platform, derived from the approved **panel** and **monitor** mockups. This bundle is the **application layer** (design system, Blade, controllers, routes, enums, frontend build) meant to drop onto a fresh Laravel 13 install.

> It is delivered as source, not a running app: the sandbox that generated it can't reach Packagist, so you run `composer install` locally.

## What's in here

```
app/Enums/StepStatus.php          Traffic-light logic + thresholds (spec §5.7) — single source of truth
app/Enums/UserRole.php            The 5 roles (spec §4)
app/Http/Controllers/            DashboardController, MonitorController, Api/MonitorDataController
routes/web.php                    /  ·  /monitor  ·  /monitor/datos (AJAX feed)
resources/scss/                   Cauce design system (tokens → Bootstrap → Cauce layer) + monitor theme
resources/js/                     app.js (Alpine + nav drawer), monitor.js (polling, clock, stale recovery)
resources/views/                  layouts, partials (sidebar/topbar), traffic-pill component, dashboard, monitor
composer.json · package.json · vite.config.js · .env.example
```

Both screens are real MVC: controllers pass **placeholder data** (clearly marked) that you swap for queries once the document/workflow models land (roadmap Phase 4–5).

## Setup

```bash
# 1. Create a fresh Laravel 13 skeleton in a new folder
composer create-project laravel/laravel:^13.0 cauce-app
cd cauce-app

# 2. Copy this bundle over the skeleton (merge app/, resources/, routes/, etc.)
#    then merge the dependency lists from this composer.json / package.json

# 3. Dependencies
composer require spatie/laravel-permission minishlink/web-push
composer require --dev pestphp/pest pestphp/pest-plugin-laravel
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
npm install

# 4. Environment
cp .env.example .env         # already set to es / America/Mexico_City / MySQL
php artisan key:generate

# 5. Migrate + seed (roles, departments, demo users)
php artisan migrate --seed

# 6. Build assets and run
npm run build                 # or: npm run dev
php artisan serve
```

> **Two skeleton files are replaced, not merged:** `app/Models/User.php`
> (adds Spatie `HasRoles` + department relations + the `role` accessor) and
> `app/Providers/AppServiceProvider.php` (adds the Carbon locale, the
> admin `Gate::before`, the `ver-monitor` gate and the Department policy).
> If you've already customized either, merge the Cauce blocks instead.

Open `http://localhost:8000` for the dashboard and `/monitor` for the TV board (`/monitor?tema=oscuro` for the dark variant).

## Design-system notes

- **Tokens first.** `resources/scss/_tokens.scss` is the palette + type + the Bootstrap variable overrides. Change brand values there; everything downstream follows.
- **Traffic light is centralized.** Colors live once in `_tokens.scss` and once in `StepStatus.php` — keep those two in sync. The `<x-traffic-pill :status="..."/>` component always renders dot **+ label** (never color alone, for accessibility, spec §5.7 / §8).
- **Bootstrap is loaded à la carte** (grid, forms, buttons, a few components) to avoid the generic admin-template look.
- **Monitor theme:** defaults to **light** to match your mockup; the spec's **dark** variant is built and available via `?tema=oscuro` or `data-theme="dark"`.

## Hostinger / deploy reminders (full runbook = roadmap Phase 10)

- Point the domain's document root at `public/` only.
- `npm run build` runs **locally or in CI** — no Node at runtime.
- Queues are database-backed; drive short-lived workers from cron (`queue:work --stop-when-empty --max-time=...`) with overlap prevention. Validate the cron cadence on the actual plan early (roadmap Phase 0 spike).

## Phase 1 — RBAC & departments (included)

- **Migrations:** Spatie permission tables, `departments`, `department_user`, user profile fields (`primary_department_id`, `active`), `settings` (key→value).
- **Models:** `User` (Spatie `HasRoles` + `role` accessor → `UserRole` enum + department relations), `Department`, `Setting` (cached `get`/`set`).
- **Authorization:** admin `Gate::before` bypass, the restricted **`ver-monitor`** ability, and `DepartmentPolicy`.
- **Seeders:** 5 roles + 17 permissions mapped to them; 7 example departments; demo accounts (one per role).

**Demo accounts** (password `password` — change before non-local use):

| Rol | Correo |
|-----|--------|
| Administrador | `admin@cauce.mx` |
| Notario / Director | `notario@cauce.mx` |
| Supervisor de área | `supervisor.juridica@cauce.mx`, `supervisor.proyectistas@cauce.mx` |
| Colaborador | `colaborador1@cauce.mx` … `3` |
| Monitor | `monitor@cauce.mx` |

Authentication is wired (see below) — log in with any demo account to exercise role-based access.

## Authentication (included)

Session-based login (spec §2/§9), styled to Cauce — no Breeze/Tailwind.

- `LoginController` — rate-limited (`throttle:6,1`), checks the account is active, regenerates the session on login.
- All application routes are behind `auth`; `/monitor` additionally requires the restricted **`can:ver-monitor`** ability, so a Monitor display account reaches only the TV board. `/flujos` requires `can:configurar-flujos`.
- Guests are redirected to `/login`; logout is in the sidebar.
- Log in with a demo account (password `password`), e.g. `admin@cauce.mx`. The `monitor@cauce.mx` account can open `/monitor` and nothing else.

Password reset is not included yet (add Laravel's `Password` broker when SMTP is configured).

## Phase 2 — deadline engine (included)

The isolated, high-risk core (spec §5.6), built framework-free so it's fully unit-testable — and already verified here (**22 assertions passing**), including the spec's 5pm→6pm spillover example.

- **`app/Support/Deadlines/`** — pure, no-framework value objects:
  - `BusinessCalendar` — working periods per weekday (multi-period / lunch), holidays, timezone.
  - `BusinessHoursCalculator` — `addBusinessSeconds`, `businessSecondsBetween`, `isOpen`, `nextOpen`. Accepts any `DateTimeInterface`, so Laravel's Carbon works unchanged.
  - `DeadlineStatus` — DTO (consumed/remaining/elapsed %, resolved traffic light, projected deadline).
- **`app/Services/DeadlineCalculationService`** — single entry point for all deadline math: both modes (hábiles/naturales), authorized pauses, extensions, and traffic-light resolution.
- **`app/Services/BusinessCalendarFactory`** — builds the engine from the DB (cached); department calendar overrides the office default.
- **Persistence:** `work_calendars`, `working_hours`, `holidays` migrations + models.
- **Seeders:** default calendar (Mon–Fri 09:00–14:00 / 15:00–18:00) + Mexican statutory holidays, **computed** per year (not hard-coded).
- **Tests:** `tests/Unit/DeadlineEngineTest.php` — spillover, lunch, weekends, holidays, multi-day, calendar mode, pauses, traffic light. Run with `./vendor/bin/pest`.

```php
// Usage
$svc = app(App\Services\BusinessCalendarFactory::class)->serviceFor($departmentId);
$deadline = $svc->deadline($start, $maxSeconds, DeadlineMode::Business);
$status   = $svc->evaluate($start, $maxSeconds, DeadlineMode::Business, now(), $pauses);
$status->status;  // StepStatus::Amber, etc.
```

## Phase 3 — workflow templates + versioning (included)

The reusable workflow engine's definition layer (spec §5.3), built so **template edits never touch in-flight documents**.

- **Schema:** `workflow_templates` → `workflow_template_versions` → `workflow_template_steps` → `workflow_step_checklists`. Steps belong to a **version**, not the template — that's what makes versions immutable.
- **`WorkflowTemplateService`** — the versioning core: `createTemplate`, `newDraftVersion` (deep-clones the latest version's steps + checklists into a fresh draft), `publish` (promotes a draft, archives the prior published version, sets `current_version_id`), `duplicate`, `setActive`.
- **Enums:** `TimeUnit` (minutes/hours/days → seconds; a "day" = 8 working hours, feeding the Phase 2 engine via `WorkflowTemplateStep::maxSeconds()`), `TemplateVersionStatus` (draft/published/archived).
- **Builder UI** (`/flujos`): template list + create; a builder page with **SortableJS** drag-and-drop step ordering that persists, an add-step form (department, max time + unit, deadline mode, warning override, approval/attachment flags, checklist), and publish. The draft is always the editable surface.
- **Seeder:** example "Escritura pública" template, published as v1, with 5 steps across departments + checklists.

Sequential workflows only, per spec; the step schema leaves room for parallel/conditional branching later without a rewrite.

## Phase 4 — documents + workflow execution engine (included)

The system's core (spec §5.4/§5.5/§5.13).

- **Schema (8 tables):** `documents`, `document_workflow_steps` (instances), `document_step_checklists`, `document_step_assignments`, `document_step_pauses`, `document_comments`, `document_attachments`, `document_activity_logs` (audit).
- **`WorkflowEngineService`** — every transition runs in a DB transaction and **locks the document row** (`lockForUpdate`) first, so concurrent actions can't double-advance or corrupt an expediente:
  - `register` — snapshots step instances (and checklists) from the published version, activates the first step, computes each deadline via the Phase 2 engine, and projects the completion date.
  - `submit` / `approve` / `requestCorrections` / `returnTo` / `reassign` / `pause` / `resume` / `cancel` — all validated backend-side; future steps stay `Pending` until their predecessor completes; completing the last step closes the document.
- **Immutability:** instances are snapshots — editing the template later never touches in-flight expedientes (asserted in the test).
- **Audit:** `AuditLogService` writes an append-only entry on every transition.
- **Supporting:** `FolioGenerator` (EXP-YYYY-NNNN), `DocumentStatusService` (live traffic-light per step, folding in pauses).
- **UI:** `/expedientes` — list, register, and a detail page with the step timeline, current-step actions (submit + checklist, approve/corrections, pause/resume, reassign, return) and the audit history.
- **Tests:** `tests/Feature/WorkflowEngineTest.php` — snapshot, advancement, approval→close, audit trail, and template-edit immutability. **Needs a test DB** (sqlite `:memory:` is fine); not run in the build sandbox.

> Transition actions act as the logged-in user (auth is now wired — see the Authentication section).

## Phase 5 — live dashboard, monitor & "Mis pendientes" (included)

The placeholder arrays are gone — the dashboard, monitor and task list now read live state (spec §5.1/§5.8/§5.11).

- **`DocumentStatusService` aggregations:** `summary()` (KPI counts), `prioritized()` (open documents by urgency), `workloadByDepartment()`, `pendientesFor($user)` — all resolving the live traffic light per step via the Phase 2 engine, folding in pauses.
- **`DeadlineStatus::humanRemaining()`** — "35 min", "2 h 10 m", "+5 h 20 m" (overdue).
- **Dashboard** (`/`) — KPIs, the priority table, "Mis pendientes" preview, per-department workload bars, and recent activity from the audit log, all live.
- **Monitor feed** (`/monitor/datos`) — live overdue / por-vencer boards, still carrying only folio + step + department + time (no confidential data).
- **"Mis pendientes"** (`/pendientes`) — the viewer's open assigned steps, sorted by urgency, linking into each expediente.

Scale note: counts resolve each open step's deadline live (fine at notary volume). If the document count grows large, cache `summary()`/`prioritized()` for a few seconds or precompute `due_at`-based buckets.

## Phase 6 — notifications + escalation (included)

Three channels, idempotent fan-out, and scheduler-driven deadline + escalation detection (spec §5.9/§5.10) — all on the Hostinger cron + database-queue model (spec §3).

- **Schema:** `notifications` (in-app), `push_subscriptions`, `notification_deliveries` (ledger), `notification_rules`, `escalation_rules`.
- **`NotificationService`** — resolves channels per user+event (org default → user override → mandatory), then fans out. **Idempotency** is the unique `(event_key, user, channel)` on the delivery ledger: a repeated scan never re-sends. In-app writes sync; email + web-push are queued.
- **Channels:** in-app rows; `NotificationMail` (SMTP); `WebPushSender` (VAPID via minishlink/web-push, prunes dead subscriptions). Push bodies carry only folio + step — no confidential content (spec §5.9).
- **Events → notifications:** the engine emits domain events; `WorkflowNotificationSubscriber` maps them to recipients (assigned, reassigned, approval, corrections, step/doc completed). Kept out of the engine so the Phase 4 tests stay side-effect-free.
- **Scheduler** (`routes/console.php`, all off one `schedule:run` cron): `cauce:scan-deadlines` (upcoming/overdue), `cauce:process-escalations` (the configurable ladder), and a bounded `queue:work --stop-when-empty --max-time=50` burst — no permanent worker.
- **Web Push opt-in:** `/push/suscribir` + `resources/js/push.js` (explicit opt-in) + `public/sw.js`. Generate keys with `php artisan cauce:vapid` → `.env`.
- **Seeders:** org default rules (in-app mandatory, email on key events, push opt-in) + the example escalation ladder (75% → 100% → +2h supervisor → +1 day notario).

> **Validate before relying on it:** the whole timing model assumes the Phase 0 cron spike holds on your Hostinger plan (1-min cron, PHP time limit ≥ ~50s for the queue burst). Confirm that first.

## Phase 7 — Progressive Web App (included)

Installable PWA on top of the push service worker (spec §7).

- **`public/manifest.webmanifest`** — standalone display, es-MX, brand theme, with real PNG icons (`public/icons/`: 192, 512, maskable-512, badge-72), generated from an SVG of the Cauce mark.
- **Service worker** (`public/sw.js`) — now handles both push and the PWA shell. Caching is deliberately conservative: only the offline fallback and non-confidential static assets (`/build/`, `/icons/`, manifest) are cached. **Navigations and any other request go to the network and are never stored**, so authenticated pages and expediente data never persist offline (spec §7).
- **Offline fallback** (`public/offline.html`) — shown on a failed navigation.
- **Install flow** (`resources/js/pwa.js`) — captures `beforeinstallprompt`; an "Instalar app" button appears in the sidebar only when installable.
- **Head wiring** — manifest link, `theme-color`, apple-touch-icon in the app layout.

No native apps; works on compatible desktop and mobile browsers. HTTPS is required for service workers + push in production (spec §3).

## Phase 8 — TV monitor polish (included)

Final refinements to the `/monitor` board (spec §5.11), on top of the live feed from Phase 5.

- **Auto-pagination / rotation** — each group (vencidos, por-vencer) pages through its items `pageSize` at a time, rotating every `monitor_rotate_seconds`; the note shows "a–b de N". The feed now returns up to 50 per group.
- **Full-screen** control + a **per-screen dark/light toggle** that persists in that display's `localStorage`; the office default comes from the `monitor_theme` setting (spec asked dark; your mockup chose light — light is the default).
- **Empty states** — "Sin pendientes / Todo en orden" when a group clears.
- **Stale-data recovery** — unchanged from Phase 5: the board keeps showing the last good data, flags staleness after ~3 missed polls, and recovers automatically.
- **Access** — `/monitor` is gated on `can:ver-monitor` (Auth section), so the `monitor@cauce.mx` display account sees only the board, with no confidential data in the feed.

Display tuning lives in settings (`monitor_theme`, `monitor_poll_seconds`, `monitor_page_size`, `monitor_rotate_seconds`), editable in Configuración later.

## Phase 9 — reports + bottleneck analysis (included)

The analytical payoff (spec §5.12), gated on `can:ver-reportes`.

- **`WorkflowReportService`** — computes the metrics honestly: **actual time is the working time consumed** between a step's start and completion (minus pauses), via the same Phase 2 deadline engine that set the deadline, so "actual vs expected" is apples-to-apples. Methods: `summary` (completed count, on-time %, avg completion, avg delay), `stepPerformance` / `mostDelayed`, `overdueByDepartment` / `overdueByEmployee`, `employeeWorkload`, `completionTrend` (weekly), `delayReasons` (from pause reasons).
- **UI** (`/reportes`) — filter bar (date range, área, empleado, plantilla), KPI tiles, three **Chart.js** charts (real-vs-esperado por paso, conclusiones por semana, vencidos por área), and tables for most-delayed steps, overdue-by-employee and delay reasons.
- **Export** — CSV (UTF-8 BOM, opens cleanly in Excel) per table via `/reportes/exportar/{report}`, carrying the active filters.

> xlsx isn't included (keeps it dependency-free for shared hosting). If the office wants native `.xlsx`, add `maatwebsite/excel` or `phpoffice/phpspreadsheet` and swap the export method.

## Phase 10 — hardening & deployment (included)

- **Private attachments** — upload + authorized download (`AttachmentController`): files land on the non-public `local` disk (`storage/app/private`) under a non-guessable path and are **streamed only through the authorized route** — never a public URL. Monitor accounts are blocked. The upload UI is on the expediente page; this also makes the `requires_attachment` completion check usable.
- **HTTPS** forced for generated URLs in production (`AppServiceProvider`).
- **Deployment** — see **`DEPLOY.md`**: docroot→`public/`, the single cron entry, CI asset build, `.env`, migrate/seed, caches, backups, go-live checklist, and the VPS-migration path.

### Security status (spec §9)

| Control | Status |
|---|---|
| Secure authentication | ✓ session login, rate-limited, active-account check |
| Role-based authorization | ✓ Spatie + policies + gates (`ver-monitor`, `configurar-flujos`, `ver-reportes`) |
| Server-side validation | ✓ on every write (controllers `validate()`) |
| CSRF / XSS protection | ✓ Laravel CSRF + Blade escaping throughout |
| Rate limiting | ✓ login (`throttle:6,1`); add to other sensitive routes as needed |
| Private attachment storage + authorized downloads | ✓ private disk, streamed, monitor-blocked |
| Secure password hashing | ✓ bcrypt (`password` cast) |
| HTTPS enforcement | ✓ production `forceScheme` + `.htaccess` redirect (DEPLOY) |
| Audit logging | ✓ append-only `document_activity_logs` |
| Restricted monitoring accounts | ✓ Monitor role → board only, no confidential data |
| Least-privilege / secure sessions / backups | ✓ policies; DB sessions; backup cron in DEPLOY |

Remaining before production: change seeded passwords, run `migrate --force` + the Phase 0 cron spike on the real plan, and get the test suite green (`./vendor/bin/pest` — needs a test DB).

---

## Build status

All ten roadmap phases + authentication are implemented. The build is delivered as source to drop onto a fresh Laravel 13 install (setup at the top). PHP across the project lints clean; the deadline engine is verified (22/22); DB-backed suites (`tests/`) need a live test DB to run. Next real-world step is the first deploy per `DEPLOY.md`, starting with the cron spike.
# cauce

# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this repo is

A Laravel 12 app for Biocor, a cardiology clinic in Santa Cruz de la Sierra, Bolivia. It contains **two independent frontends in one codebase**:

1. **Public marketing site** — a single route (`routes/web.php`) rendering `resources/views/welcome.blade.php`. Plain Tailwind + vanilla JS, no Livewire.
2. **Staff panel** (`/panel`) — a Blade + Livewire admin app for appointment/patient management, gated by role-based auth. This is the actively developed part of the system.

The two are deliberately kept separate: different Vite entry points, different CSS bundles, different layout files. Never mix panel components into the public site's bundle or vice versa.

## Commands

```bash
composer run dev          # runs php artisan serve + queue:listen + vite dev concurrently
npm run dev                # vite dev server only
npm run build               # production asset build (must succeed after any resources/ change)

php artisan test                                  # full suite
php artisan test --filter=TestClassName           # single test class
php artisan test --filter=test_method_name        # single test method
composer run test                                  # config:clear + php artisan test

php artisan migrate:fresh --seed   # rebuild dev DB (sqlite) with roles/admin/services/doctors
```

There is no separate lint command configured (no Pint/ESLint script wired into composer.json/package.json).

## Architecture

### Two apps, one repo
- `routes/web.php` — marketing route + `dashboard`/`profile` redirects. `routes/auth.php` — Breeze Livewire/Volt login, password reset (no public registration route — only an Administrador creates accounts). `routes/panel.php` — everything under `/panel`, grouped by `role:` middleware (from `spatie/laravel-permission`).
- Vite has two independent entry pairs (`vite.config.js`): `resources/{css,js}/website/*` for the public site, `resources/{css,js}/panel/*` for the staff panel. Both import shared design tokens from `resources/css/shared/tokens.css` (the green/clay Biocor palette) but are otherwise separate stylesheets — the panel is intentionally a distinct visual "app", not a themed extension of the landing page.
- Panel pages use the `layouts.panel` Blade layout (`resources/views/layouts/panel.blade.php`), applied via `#[Layout('layouts.panel')]` on each Livewire component. Auth pages (Volt) use `layouts.guest`.

### Domain model
`Patient` / `Doctor` are plain records; only staff (`User`) accounts log in. A `User` optionally links to a `Doctor` via `doctor_id` when their role is Médico — that's how "my own appointments" scoping works throughout the app.

Booking flow: `Appointment` (belongs to Patient + Doctor; optionally carries `referral_pct`/`referral_name` set at booking time, both nullable — see "Referral commission" below) → `AppointmentService` (join row per service on the appointment, **snapshots** `price`/`estimated_duration_minutes` from `Service` at creation time — editing the catalog later does not retroactively change past bookings; also carries `insurance_id`, `paid`, `coaseguro_amount`/`coaseguro_paid` for the patient's out-of-pocket copay) → `Attention` (the actual clinical encounter, 1:1 with an `AppointmentService`) → either a `Consultation` or a `Study` row, depending on the service's `ServiceCategory` enum (`CONSULTATION` vs `STUDY`). Completing an `Attention` also writes a `RevenueSplit` row — see "Financial ledger" below.

No payment gateway or transaction processing anywhere in this system by design. `services.price`, `ServiceInsurancePrice` (per-insurer price overrides), `coaseguro_amount`, and `RevenueSplit` (doctor/clinic/referral split) exist purely to compute and record amounts for internal accounting/reporting — `paid`/`coaseguro_paid` are booleans staff toggle by hand, not the result of any real charge.

No soft deletes anywhere. "Deleting" a `Patient`/`Doctor`/`Service`/`DoctorSchedule` means toggling its `active` boolean; an `Appointment` is never deleted, only transitioned to a cancelled `AppointmentStatus`.

### Audit log ("bitácora")
`app/Models/Concerns/Auditable.php` is a trait (not `spatie/laravel-activitylog`) hooked to Eloquent `created`/`updated` model events, applied to every domain model plus `User` — with the deliberate exception of `RevenueSplit`, a computed ledger row nobody edits directly (it's fully rewritten via `updateOrCreate` each time an attention is completed, so its own audit trail would be redundant with the `AppointmentService`/`Attention` history). It writes to `audit_log` via `app/Services/AuditLogger.php` automatically — you never call it manually. `User` defines `public static array $auditExclude = ['password', 'remember_token'];` to keep secrets out of the log; follow that pattern if a new auditable model gains a sensitive field.

### Authorization
Policies in `app/Policies/` are resolved by Laravel's naming-convention auto-discovery (`App\Models\Foo` → `App\Policies\FooPolicy`) — there is no manual `Gate::policy()` registration in `AppServiceProvider`. Policies call `$user->hasRole(...)` (Spatie) directly rather than granular permissions; there is no permissions table in use, only the 4 roles seeded by `RoleSeeder` (`Administrador`, `Registrador`, `Medico`, `Financiero`). Route-level `role:` middleware (in `routes/panel.php`) is the first gate; policy `authorize()` calls inside Livewire `mount()`/`save()` methods are the second, finer-grained gate (e.g. a Médico can only touch their own appointments, or their own `DoctorScheduleException` rows — route middleware alone can't express that).

### Livewire component pattern
Each panel entity follows `Index` (list/filter) + `Form` (shared create **and** edit, via a nullable route-model-bound property, e.g. `mount(?Patient $patient = null)`). There's no separate Create/Edit/Show split. `appointment_services` has no standalone screens — it's a nested repeater inside `Appointments\Form`.

Two exceptions: `Financials` is dashboard-only (filters + Chart.js charts, no `Form` — nothing is created/edited there). `DoctorSchedules` has `Index` + `Create` (a tiny doctor-picker, since the index table only lists doctors that already have a schedule — `Create` is how a doctor with none gets onboarded) + `Form`, which is bound to `Doctor` (not `DoctorSchedule`) and manages that doctor's whole recurring week plus their upcoming `DoctorScheduleException` rows in one page. (See `tests/CLAUDE.md` for a `Livewire::test()` gotcha specific to this pattern.)

### Appointment scheduling
`app/Rules/NoDoctorScheduleConflict.php` checks for overlapping bookings by comparing Carbon intervals **in PHP**, not SQL — this is deliberate so it behaves identically on SQLite (dev) and MySQL/Postgres (prod), since SQLite doesn't support the same date-arithmetic functions. It only checks appointment-vs-appointment double-booking (a hard validation error) — it does **not** check a doctor's configured working hours; that's a separate, non-blocking concern (see "Doctor schedules" below).

### Doctor schedules
`DoctorSchedule` is a recurring weekly schedule: one row per `(doctor_id, day_of_week)` (unique-constrained; `day_of_week` is 1–7, Carbon's `dayOfWeekIso` convention), edited as a single 7-day form per doctor (`DoctorSchedules\Form`). `DoctorScheduleException` is a one-off override for a specific future date (custom hours, or a full day off via `is_day_off`) that a Médico can self-manage for their own doctor record (unlike the recurring week, which is Administrador-only) — the exceptions list only ever shows today/future dates; past ones stay in the DB (audit trail) but drop out of the UI.

`app/Services/DoctorScheduleAvailability` is the single source of truth for (a) "is this doctor working at time X" (checks any `DoctorScheduleException` for that date first, falls back to the recurring `DoctorSchedule`) and (b) "which of this doctor's future, non-cancelled appointments are now outside its current schedule" — used to warn staff when a schedule/exception change strands existing appointments, and to warn (non-blocking, the appointment still saves) when a new appointment is booked outside a doctor's hours.

Both warnings use `session()->flash('warning', ...)`, rendered by a shared banner in `layouts/panel.blade.php` (`.panel-alert-warning`) — this is the only actually-working flash-message UI in the panel. `session()->flash('status', ...)` (used by most `Form::save()` methods) shares the same mechanism (`.panel-alert-success`); before this banner existed, only one view (`attentions/capture.blade.php`) rendered it, so most success messages were silently dropped.

### Financial ledger
`DoctorServiceRate` configures a doctor's revenue split (`doctor_pct`/`clinic_pct`/`referral_pct`, must sum to 100) per category — doctor-wide for `CONSULTATION` (`service_id` null), per-service for `STUDY`. `Insurance`/`ServiceInsurancePrice` hold per-insurer price overrides, read via `Service::priceFor($insuranceId)`. Completing an attention (`Attentions\Capture::save($finish = true)`) writes a `RevenueSplit` row keyed on `appointment_service_id` (`updateOrCreate`, so re-completing never duplicates it), splitting that line's `price` into `doctor_amount`/`clinic_amount`/`referral_amount`. The three percentages are prefilled from `DoctorServiceRate` (or `0.0` if none configured, forcing manual entry) but are **always editable** at completion time regardless of source — see "Referral commission" below for how a booking-time referral further adjusts this prefill.

The `Financials` panel section (`/panel/financiero`, `Administrador`/`Financiero` only) charts `RevenueSplit` data with Chart.js — the only `wire:ignore` + JS-chart pattern in the codebase (`resources/js/panel/charts.js`): the Livewire component dispatches a `financials-chart-updated` browser event with fresh chart data on every render, and the JS module (`Livewire.on(...)`) creates/updates/destroys `Chart` instances keyed by canvas id, handling both ordinary re-renders and `wire:navigate` SPA navigation. Month-bucketing is done in PHP/Carbon, not SQL, for the same portability reason as `NoDoctorScheduleConflict`.

### Referral commission
A referral (an external party who gets a cut of the revenue) is set once per `Appointment` at booking time — `referral_pct`/`referral_name`, both nullable (`null` = no referral, the common case) — not per service line, since it applies to the whole visit. `Appointments\Form` exposes this behind a "Tiene referido" checkbox; unchecking it always clears both fields on save regardless of stale input state. When present, `Attentions\Capture::mount()` overrides the prefilled `referral_pct` with the appointment's value and rescales `doctor_pct`/`clinic_pct` proportionally from the doctor's configured ratio so the three still sum to 100 (e.g. configured 60/40/0 + a 15% appointment referral → prefilled 51/34/15) — staff can still hand-edit any of the three before finishing.

See `tests/CLAUDE.md` for testing conventions.

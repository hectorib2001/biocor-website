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

## Project structure

```
app/
  Enums/                  AppointmentStatus, ServiceCategory, WorkStatus
  Http/Controllers/       Thin controllers (Auth/ only — panel logic lives in Livewire)
  Livewire/
    Actions/              One-off Livewire actions (e.g. Logout)
    Forms/                Livewire Form objects (e.g. LoginForm, used by Volt auth pages)
    Panel/                One folder per panel entity: Agenda, Appointments, Attentions,
                           AuditLog, Doctors, DoctorSchedules, Patients, Services, Users
                           (+ top-level Dashboard.php). Each entity folder holds
                           Index.php + Form.php — see "Livewire component pattern" below.
  Models/                 Appointment, AppointmentService, Attention, AuditLog,
                           Consultation, Doctor, DoctorSchedule, Patient, Service,
                           Study, User (+ Models/Concerns/Auditable trait)
  Policies/                One per authorizable model (naming-convention auto-discovered)
  Rules/                  NoDoctorScheduleConflict (custom validation rule)
  Services/               AuditLogger (writes the bitácora; called only by Auditable)
  View/Components/        AppLayout, GuestLayout (Blade class-based components)

resources/
  css/{website,panel,shared}/   Separate stylesheets per app + shared design tokens
  js/{website,panel}/            Separate JS entry points per app
  views/
    layouts/               app.blade.php, guest.blade.php, panel.blade.php
    livewire/
      panel/                Blade views mirroring app/Livewire/Panel/* (one dir per entity)
      pages/, profile/, layout/   Volt/Breeze auth + profile pages
    components/             Shared Blade components
    partials/               Landing-page partials
    welcome.blade.php        Public marketing site (single view)

routes/
  web.php     Marketing route + dashboard/profile redirects
  auth.php    Breeze Volt login, password reset
  panel.php   Everything under /panel, grouped by role: middleware
  console.php Artisan console routes

database/
  migrations/, factories/, seeders/   RoleSeeder seeds the 4 roles + demo data

tests/
  Feature/Panel/    Per-entity feature tests (mirrors app/Livewire/Panel/*)
  Feature/Auth/     Breeze auth flow tests
  Unit/
  Concerns/         ActsAsPanelRole trait (see "Tests" below)
```

## Architecture

### Two apps, one repo
- `routes/web.php` — marketing route + `dashboard`/`profile` redirects. `routes/auth.php` — Breeze Livewire/Volt login, password reset (no public registration route — only an Administrador creates accounts). `routes/panel.php` — everything under `/panel`, grouped by `role:` middleware (from `spatie/laravel-permission`).
- Vite has two independent entry pairs (`vite.config.js`): `resources/{css,js}/website/*` for the public site, `resources/{css,js}/panel/*` for the staff panel. Both import shared design tokens from `resources/css/shared/tokens.css` (the green/clay Biocor palette) but are otherwise separate stylesheets — the panel is intentionally a distinct visual "app", not a themed extension of the landing page.
- Panel pages use the `layouts.panel` Blade layout (`resources/views/layouts/panel.blade.php`), applied via `#[Layout('layouts.panel')]` on each Livewire component. Auth pages (Volt) use `layouts.guest`.

### Domain model
`Patient` / `Doctor` are plain records; only staff (`User`) accounts log in. A `User` optionally links to a `Doctor` via `doctor_id` when their role is Médico — that's how "my own appointments" scoping works throughout the app.

Booking flow: `Appointment` (belongs to Patient + Doctor) → `AppointmentService` (join row per service on the appointment, **snapshots** `price`/`estimated_duration_minutes` from `Service` at creation time — editing the catalog later does not retroactively change past bookings) → `Attention` (the actual clinical encounter, 1:1 with an `AppointmentService`) → either a `Consultation` or a `Study` row, depending on the service's `ServiceCategory` enum (`CONSULTATION` vs `STUDY`).

No payments/billing anywhere in this system by design — `services.price` is informational only, never read by any payment logic (there isn't any).

No soft deletes anywhere. "Deleting" a `Patient`/`Doctor`/`Service`/`DoctorSchedule` means toggling its `active` boolean; an `Appointment` is never deleted, only transitioned to a cancelled `AppointmentStatus`.

### Audit log ("bitácora")
`app/Models/Concerns/Auditable.php` is a trait (not `spatie/laravel-activitylog`) hooked to Eloquent `created`/`updated` model events, applied to every domain model plus `User`. It writes to `audit_log` via `app/Services/AuditLogger.php` automatically — you never call it manually. `User` defines `public static array $auditExclude = ['password', 'remember_token'];` to keep secrets out of the log; follow that pattern if a new auditable model gains a sensitive field.

### Authorization
Policies in `app/Policies/` are resolved by Laravel's naming-convention auto-discovery (`App\Models\Foo` → `App\Policies\FooPolicy`) — there is no manual `Gate::policy()` registration in `AppServiceProvider`. Policies call `$user->hasRole(...)` (Spatie) directly rather than granular permissions; there is no permissions table in use, only the 4 roles seeded by `RoleSeeder` (`Administrador`, `Registrador`, `Medico`, `Financiero`). Route-level `role:` middleware (in `routes/panel.php`) is the first gate; policy `authorize()` calls inside Livewire `mount()`/`save()` methods are the second, finer-grained gate (e.g. a Médico can only touch their own appointments — route middleware alone can't express that).

### Livewire component pattern
Each panel entity follows `Index` (list/filter) + `Form` (shared create **and** edit, via a nullable route-model-bound property, e.g. `mount(?Patient $patient = null)`). There's no separate Create/Edit/Show split. `appointment_services` has no standalone screens — it's a nested repeater inside `Appointments\Form`.

**Testing gotcha**: when calling `Livewire::test(Form::class)` for a "create" scenario, you must explicitly pass the nullable model key, e.g. `Livewire::test(Form::class, ['patient' => null])`. Without it, Laravel's container dependency resolution for `mount()`'s class-typed parameter calls `app()->make(Patient::class)` instead of respecting the `null` default — silently constructing an empty, unsaved model instead of `null`, which then blows up wherever the code does `if ($patient) { $this->x = $patient->x; }`. This only affects the `Livewire::test()` helper in isolation (real HTTP requests through actual routes are unaffected, since Laravel's route dispatch always populates the parameters array).

### Appointment scheduling
`app/Rules/NoDoctorScheduleConflict.php` checks for overlapping bookings by comparing Carbon intervals **in PHP**, not SQL — this is deliberate so it behaves identically on SQLite (dev) and MySQL/Postgres (prod), since SQLite doesn't support the same date-arithmetic functions.

### Tests
`tests/Concerns/ActsAsPanelRole.php` provides `$this->loginAs('Administrador'|'Registrador'|'Medico'|'Financiero')`, which seeds roles, creates a user, assigns the role, and calls `actingAs()`. For `Medico`, pass `['doctor_id' => $doctor->id]` as the second arg if the test needs a specific `Doctor`, otherwise one is created for you. Feature tests live under `tests/Feature/Panel/`.

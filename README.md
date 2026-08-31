# Biocor

Website and internal appointment/patient management system for **Biocor**, a cardiovascular disease clinic in Santa Cruz de la Sierra, Bolivia.

The repository contains two independent applications within the same Laravel project:

- **Public site** — marketing landing page (`/`), Blade + Tailwind + vanilla JS.
- **Internal panel** (`/panel`) — appointment and patient scheduling system for clinic staff, built with Blade + Livewire.

## Stack

- Laravel 12 (PHP 8.2+)
- Blade + [Livewire](https://livewire.laravel.com/) 3 (internal panel) + [Volt](https://livewire.laravel.com/docs/volt) (auth screens from [Breeze](https://laravel.com/docs/starter-kits))
- [spatie/laravel-permission](https://spatie.be/docs/laravel-permission) for roles
- Tailwind CSS v4 + Vite
- [Chart.js](https://www.chartjs.org/) for the financial dashboard charts
- SQLite in development

## Requirements

- PHP 8.2+ with Composer
- Node.js + npm

## Installation

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

php artisan migrate --seed
```

The seeder creates the 5 system roles, an initial Administrador user, and sample data (services and doctors already listed on the landing page). Administrator credentials are read from `ADMIN_EMAIL`/`ADMIN_PASSWORD` in `.env`.

## Development

```bash
composer run dev
```

Runs `php artisan serve`, the queue worker, and `vite` in dev mode concurrently. The public site is served at `/` and the internal panel at `/panel` (requires signing in at `/login`).

## Project structure

```
app/
  Enums/                  AppointmentStatus, ServiceCategory, WorkStatus
  Http/Controllers/       Thin controllers (Auth/ only — panel logic lives in Livewire)
  Livewire/
    Actions/              One-off Livewire actions (e.g. Logout)
    Forms/                Livewire Form objects (e.g. LoginForm, used by Volt auth pages)
    Panel/                One folder per panel entity: Agenda, Appointments, Attentions,
                           AuditLog, Doctors, DoctorSchedules, DoctorServiceRates,
                           Financials, Insurances, Patients, Services, Users
                           (+ top-level Dashboard.php). Each entity folder holds
                           Index.php + Form.php — see "Livewire component pattern" in
                           CLAUDE.md (Financials and DoctorSchedules are exceptions).
  Models/                 Appointment, AppointmentService, Attention, AuditLog,
                           Consultation, Doctor, DoctorSchedule, DoctorScheduleException,
                           DoctorServiceRate, Insurance, Patient, RevenueSplit, Service,
                           ServiceInsurancePrice, Study, User (+ Models/Concerns/Auditable trait)
  Policies/               One per authorizable model (naming-convention auto-discovered)
  Rules/                  NoDoctorScheduleConflict (custom validation rule)
  Services/               AuditLogger (writes the audit log; called only by Auditable),
                           DoctorScheduleAvailability (single source of truth for whether a
                           doctor is working at a given date/time)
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
  migrations/, factories/, seeders/   RoleSeeder seeds the 5 roles + demo data

tests/
  Feature/Panel/    Per-entity feature tests (mirrors app/Livewire/Panel/*)
  Feature/Auth/     Breeze auth flow tests
  Unit/
  Concerns/         ActsAsPanelRole trait (see tests/CLAUDE.md)
```

## Panel roles

| Role | Access |
|---|---|
| **Administrador** | Full management: users, patients, doctors, services, insurance, per-doctor commission rates, schedules, and the audit log. |
| **Registrador** | Creates patients and books appointments/studies, plus manages doctors, services, and insurance. |
| **Secretaria** | Creates patients and books appointments/studies, and views doctor schedules — same as Registrador but without access to the Doctors, Services, or Insurance screens. |
| **Médico** | Views and edits their own schedule, records consultations/studies for their own appointments, and manages their own schedule exceptions (days off or special hours). |
| **Financiero** | Read-only access to appointments and services, plus the financial dashboard (`/panel/financiero`): revenue by doctor/study and the doctor/clinic/referral split. |

Every change to core entities (patients, doctors, appointments, etc.) is automatically recorded in the audit log, visible to the Administrador at `/panel/bitacora`.

The system **does not process payments** (no payment gateway or transactions) — each service's price, insurance rate overrides, and the doctor/clinic/referral revenue split exist purely for internal calculation and reporting; "paid"/"copay paid" are checkboxes staff toggle by hand, with no real charge involved.

## Tests

```bash
php artisan test
```

## Guide for working with AI in this repo

See [`CLAUDE.md`](./CLAUDE.md) for commands and architecture aimed at coding assistants (Claude Code and similar).

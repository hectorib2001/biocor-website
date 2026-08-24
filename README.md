# Biocor

Sitio web y sistema interno de gestión de citas y pacientes para **Biocor**, un centro de enfermedades cardiovasculares en Santa Cruz de la Sierra, Bolivia.

El repositorio contiene dos aplicaciones independientes dentro del mismo proyecto Laravel:

- **Sitio público** — landing page de marketing (`/`), Blade + Tailwind + JS plano.
- **Panel interno** (`/panel`) — sistema de agendamiento de citas y pacientes para el personal del consultorio, construido con Blade + Livewire.

## Stack

- Laravel 12 (PHP 8.2+)
- Blade + [Livewire](https://livewire.laravel.com/) 3 (panel interno) + [Volt](https://livewire.laravel.com/docs/volt) (pantallas de autenticación de [Breeze](https://laravel.com/docs/starter-kits))
- [spatie/laravel-permission](https://spatie.be/docs/laravel-permission) para roles
- Tailwind CSS v4 + Vite
- [Chart.js](https://www.chartjs.org/) para los gráficos del dashboard financiero
- SQLite en desarrollo

## Requisitos

- PHP 8.2+ con Composer
- Node.js + npm

## Instalación

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

php artisan migrate --seed
```

El seeder crea los 4 roles del sistema, un usuario Administrador inicial y datos de ejemplo (servicios y médicos ya listados en la landing page). Las credenciales del administrador se leen de `ADMIN_EMAIL`/`ADMIN_PASSWORD` en `.env`.

## Desarrollo

```bash
composer run dev
```

Levanta simultáneamente `php artisan serve`, el worker de colas y `vite` en modo desarrollo. El sitio público queda en `/` y el panel interno en `/panel` (requiere iniciar sesión en `/login`).

## Roles del panel

| Rol | Acceso |
|---|---|
| **Administrador** | Gestión completa: usuarios, pacientes, médicos, servicios, seguros, comisiones por médico, horarios y bitácora de auditoría. |
| **Registrador** | Crea pacientes y agenda citas/estudios. |
| **Médico** | Ve y edita su propia agenda, registra consultas/estudios de sus atenciones, y gestiona sus propias excepciones de horario (días libres u horario especial). |
| **Financiero** | Acceso de solo lectura a citas y servicios, más el dashboard financiero (`/panel/financiero`): ingresos por médico/estudio y reparto médico/clínica/referido. |

Todo cambio a las entidades principales (pacientes, médicos, citas, etc.) queda registrado automáticamente en la bitácora de auditoría, visible para el Administrador en `/panel/bitacora`.

El sistema **no procesa pagos** (no hay pasarela de pago ni transacciones) — el precio de cada servicio, las tarifas por seguro y el reparto de ingresos entre médico/clínica/referido son solo para cálculo y reporte interno; lo "pagado"/"coaseguro pagado" son casillas que el personal marca manualmente, no hay ningún cobro real involucrado.

## Tests

```bash
php artisan test
```

## Guía para trabajar con IA en este repo

Ver [`CLAUDE.md`](./CLAUDE.md) para comandos y arquitectura orientados a asistentes de código (Claude Code y similares).

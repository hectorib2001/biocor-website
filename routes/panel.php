<?php

use App\Livewire\Panel\Agenda;
use App\Livewire\Panel\Appointments;
use App\Livewire\Panel\Attentions;
use App\Livewire\Panel\AuditLog;
use App\Livewire\Panel\Dashboard;
use App\Livewire\Panel\Doctors;
use App\Livewire\Panel\DoctorSchedules;
use App\Livewire\Panel\DoctorServiceRates;
use App\Livewire\Panel\Financials;
use App\Livewire\Panel\Insurances;
use App\Livewire\Panel\Patients;
use App\Livewire\Panel\Services;
use App\Livewire\Panel\Users;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('panel')->name('panel.')->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');

    Route::middleware('role:Administrador')->group(function () {
        Route::get('usuarios', Users\Index::class)->name('users.index');
        Route::get('usuarios/nuevo', Users\Form::class)->name('users.create');
        Route::get('usuarios/{user}/editar', Users\Form::class)->name('users.edit');

        Route::get('bitacora', AuditLog\Index::class)->name('audit-log.index');
    });

    Route::middleware('role:Administrador|Registrador|Medico|Secretaria')->group(function () {
        Route::get('pacientes', Patients\Index::class)->name('patients.index');
        Route::get('pacientes/{patient}/editar', Patients\Form::class)->name('patients.edit');

        Route::get('horarios', DoctorSchedules\Index::class)->name('doctor-schedules.index');
        Route::get('horarios/{doctor}/editar', DoctorSchedules\Form::class)->name('doctor-schedules.edit');
    });

    Route::middleware('role:Administrador|Registrador|Medico')->group(function () {
        Route::get('medicos', Doctors\Index::class)->name('doctors.index');
    });

    Route::middleware('role:Administrador|Registrador|Secretaria')->group(function () {
        Route::get('pacientes/nuevo', Patients\Form::class)->name('patients.create');

        Route::get('horarios/nuevo', DoctorSchedules\Create::class)->name('doctor-schedules.create');

        Route::get('citas/nueva', Appointments\Form::class)->name('appointments.create');
    });

    Route::middleware('role:Administrador|Registrador')->group(function () {
        Route::get('medicos/nuevo', Doctors\Form::class)->name('doctors.create');
        Route::get('medicos/{doctor}/editar', Doctors\Form::class)->name('doctors.edit');
    });

    Route::middleware('role:Administrador|Registrador|Financiero|Secretaria')->group(function () {
        Route::get('citas', Appointments\Index::class)->name('appointments.index');
    });

    Route::middleware('role:Administrador|Registrador|Medico|Secretaria')->group(function () {
        Route::get('citas/{appointment}/editar', Appointments\Form::class)->name('appointments.edit');
    });

    Route::middleware(['role:Administrador|Registrador|Medico|Financiero'])->group(function () {
        Route::get('servicios', Services\Index::class)->name('services.index');
    });

    Route::middleware('role:Administrador')->group(function () {
        Route::get('servicios/nuevo', Services\Form::class)->name('services.create');
        Route::get('servicios/{service}/editar', Services\Form::class)->name('services.edit');
    });

    Route::middleware('role:Administrador|Registrador|Medico|Financiero')->group(function () {
        Route::get('seguros', Insurances\Index::class)->name('insurances.index');
    });

    Route::middleware('role:Administrador')->group(function () {
        Route::get('seguros/nuevo', Insurances\Form::class)->name('insurances.create');
        Route::get('seguros/{insurance}/editar', Insurances\Form::class)->name('insurances.edit');
    });

    Route::middleware('role:Administrador|Financiero')->group(function () {
        Route::get('comisiones', DoctorServiceRates\Index::class)->name('doctor-service-rates.index');
        Route::get('financiero', Financials\Index::class)->name('financials.index');
    });

    Route::middleware('role:Administrador')->group(function () {
        Route::get('comisiones/nuevo', DoctorServiceRates\Form::class)->name('doctor-service-rates.create');
        Route::get('comisiones/{rate}/editar', DoctorServiceRates\Form::class)->name('doctor-service-rates.edit');
    });

    Route::middleware('role:Medico')->group(function () {
        Route::get('mi-agenda', Agenda\Index::class)->name('agenda.index');
        Route::get('atenciones/{appointmentService}', Attentions\Capture::class)->name('attentions.capture');
    });
});

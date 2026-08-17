<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · Biocor' : 'Panel · Biocor' }}</title>

        @vite(['resources/css/panel/panel.css', 'resources/js/panel/panel.js'])
        @livewireStyles
    </head>
    <body class="panel">
        <div class="panel-shell">
            <aside class="panel-sidebar">
                <a href="{{ route('panel.dashboard') }}" wire:navigate class="brand">Biocor</a>

                <nav>
                    <a href="{{ route('panel.dashboard') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.dashboard') ? 'active' : '' }}">
                        Inicio
                    </a>

                    @hasanyrole('Administrador|Registrador')
                        <a href="{{ route('panel.patients.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.patients.*') ? 'active' : '' }}">
                            Pacientes
                        </a>
                        <a href="{{ route('panel.appointments.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.appointments.*') ? 'active' : '' }}">
                            Citas
                        </a>
                    @endhasanyrole

                    @role('Medico')
                        <a href="{{ route('panel.agenda.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.agenda.*') ? 'active' : '' }}">
                            Mi agenda
                        </a>
                    @endrole

                    @hasanyrole('Administrador|Registrador|Medico')
                        <a href="{{ route('panel.doctors.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.doctors.*') ? 'active' : '' }}">
                            Médicos
                        </a>
                        <a href="{{ route('panel.doctor-schedules.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.doctor-schedules.*') ? 'active' : '' }}">
                            Horarios
                        </a>
                    @endhasanyrole

                    <a href="{{ route('panel.services.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.services.*') ? 'active' : '' }}">
                        Servicios
                    </a>

                    @role('Administrador')
                        <a href="{{ route('panel.users.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.users.*') ? 'active' : '' }}">
                            Usuarios
                        </a>
                        <a href="{{ route('panel.audit-log.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.audit-log.*') ? 'active' : '' }}">
                            Bitácora
                        </a>
                    @endrole
                </nav>
            </aside>

            <div class="panel-main">
                <header class="panel-topbar">
                    <h1 class="text-lg font-semibold">{{ $title ?? 'Panel' }}</h1>

                    <div class="flex items-center gap-4">
                        <span class="text-sm" style="color: var(--grey);">{{ auth()->user()->name }}</span>
                        <a href="{{ route('profile') }}" wire:navigate class="text-sm" style="color: var(--green-700);">Mi cuenta</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="panel-btn panel-btn-secondary">Salir</button>
                        </form>
                    </div>
                </header>

                <main class="panel-content">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>

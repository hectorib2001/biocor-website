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
        <div class="panel-shell" x-data="{ sidebarOpen: false }" :class="{ 'sidebar-open': sidebarOpen }">
            <div class="panel-backdrop" x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"></div>

            <aside class="panel-sidebar">
                <a href="{{ route('panel.dashboard') }}" wire:navigate class="brand">Biocor</a>

                <nav>
                    <a href="{{ route('panel.dashboard') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.dashboard') ? 'active' : '' }}">
                        Inicio
                    </a>

                    @hasanyrole('Administrador|Registrador|Secretaria')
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
                    @endhasanyrole

                    @hasanyrole('Administrador|Registrador|Medico|Secretaria')
                        <a href="{{ route('panel.doctor-schedules.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.doctor-schedules.*') ? 'active' : '' }}">
                            Horarios
                        </a>
                    @endhasanyrole

                    <a href="{{ route('panel.services.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.services.*') ? 'active' : '' }}">
                        Servicios
                    </a>

                    @hasanyrole('Administrador|Registrador|Medico|Financiero')
                        <a href="{{ route('panel.insurances.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.insurances.*') ? 'active' : '' }}">
                            Seguros
                        </a>
                    @endhasanyrole

                    @hasanyrole('Administrador|Financiero')
                        <a href="{{ route('panel.doctor-service-rates.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.doctor-service-rates.*') ? 'active' : '' }}">
                            Comisiones
                        </a>
                        <a href="{{ route('panel.financials.index') }}" wire:navigate class="panel-nav-link {{ request()->routeIs('panel.financials.*') ? 'active' : '' }}">
                            Financiero
                        </a>
                    @endhasanyrole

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
                    <div class="flex items-center gap-3">
                        <button type="button" class="panel-menu-toggle" @click="sidebarOpen = !sidebarOpen" aria-label="Abrir menú">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                        </button>
                        <h1 class="text-lg font-semibold">{{ $title ?? 'Panel' }}</h1>
                    </div>

                    <div class="flex items-center gap-4">
                        <span class="text-sm hidden sm:inline" style="color: var(--grey);">{{ auth()->user()->name }}</span>
                        <a href="{{ route('profile') }}" wire:navigate class="text-sm" style="color: var(--green-700);">Mi cuenta</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="panel-btn panel-btn-secondary">Salir</button>
                        </form>
                    </div>
                </header>

                <main class="panel-content">
                    @if (session('status'))
                        <div class="panel-alert panel-alert-success">{{ session('status') }}</div>
                    @endif
                    @if (session('warning'))
                        <div class="panel-alert panel-alert-warning">{{ session('warning') }}</div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>

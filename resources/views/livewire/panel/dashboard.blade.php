<div class="space-y-6">
    @role('Medico')
        <div class="panel-card">
            <h2 class="font-semibold mb-4">Citas de hoy</h2>

            @if ($todayAppointments && $todayAppointments->isNotEmpty())
                <div class="panel-table-scroll">
                    <table class="panel-table">
                        <thead>
                            <tr>
                                <th>Hora</th>
                                <th>Paciente</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($todayAppointments as $appointment)
                                <tr>
                                    <td>{{ $appointment->scheduled_at->format('H:i') }}</td>
                                    <td>{{ $appointment->patient->fullName() }}</td>
                                    <td><span class="panel-badge panel-badge-green">{{ $appointment->status->label() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p style="color: var(--grey);">No tienes citas programadas para hoy.</p>
            @endif

            <a href="{{ route('panel.agenda.index') }}" wire:navigate class="panel-btn panel-btn-primary mt-4 inline-flex">Ver mi agenda</a>
        </div>
    @endrole

    @hasanyrole('Administrador|Registrador')
        <div class="panel-card">
            <h2 class="font-semibold mb-4">Accesos rápidos</h2>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('panel.patients.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nuevo paciente</a>
                <a href="{{ route('panel.appointments.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nueva cita</a>
            </div>
        </div>
    @endhasanyrole

    @role('Financiero')
        <div class="panel-card">
            <h2 class="font-semibold mb-2">Dashboard financiero</h2>
            <p style="color: var(--grey);" class="mb-4">Consulta consultas, estudios e ingresos por médico y por servicio.</p>
            <a href="{{ route('panel.financials.index') }}" wire:navigate class="panel-btn panel-btn-primary">Ver panel financiero</a>
        </div>
    @endrole
</div>

<div class="space-y-4">
    <div class="flex justify-between items-center gap-4">
        <input type="date" wire:model.live="date" class="panel-input max-w-xs">

        @can('create', App\Models\Appointment::class)
            <a href="{{ route('panel.appointments.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nueva cita</a>
        @endcan
    </div>

    <div class="panel-card">
        <table class="panel-table">
            <thead>
                <tr>
                    <th>Fecha y hora</th>
                    <th>Paciente</th>
                    <th>Médico</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($appointments as $appointment)
                    <tr>
                        <td>{{ $appointment->scheduled_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $appointment->patient->fullName() }}</td>
                        <td>{{ $appointment->doctor->fullName() }}</td>
                        <td><span class="panel-badge panel-badge-green">{{ $appointment->status->label() }}</span></td>
                        <td>
                            @can('update', $appointment)
                                <a href="{{ route('panel.appointments.edit', $appointment) }}" wire:navigate style="color: var(--green-700);">Editar</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4">{{ $appointments->links() }}</div>
    </div>
</div>

<div class="space-y-4">
    <input type="date" wire:model.live="date" class="panel-input max-w-xs">

    <div class="panel-card">
        <div class="panel-table-scroll">
            <table class="panel-table">
                <thead>
                    <tr>
                        <th>Hora</th>
                        <th>Paciente</th>
                        <th>Motivo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($appointments as $appointment)
                    <tr>
                        <td>{{ $appointment->scheduled_at->format('H:i') }}</td>
                        <td>{{ $appointment->patient->fullName() }}</td>
                        <td>{{ $appointment->reason }}</td>
                        <td><span class="panel-badge panel-badge-green">{{ $appointment->status->label() }}</span></td>
                        <td class="flex flex-wrap gap-2">
                            @if ($appointment->status->value === 'scheduled')
                                <button wire:click="setStatus({{ $appointment->id }}, 'confirmed')" class="panel-btn panel-btn-secondary">Confirmar</button>
                            @endif
                            @if (in_array($appointment->status->value, ['scheduled', 'confirmed']))
                                <button wire:click="setStatus({{ $appointment->id }}, 'in_progress')" class="panel-btn panel-btn-secondary">Iniciar</button>
                            @endif
                            @if ($appointment->status->value === 'in_progress')
                                <button wire:click="setStatus({{ $appointment->id }}, 'completed')" class="panel-btn panel-btn-primary">Completar</button>
                            @endif
                            @if ($appointment->status->isCancellable())
                                <button wire:click="setStatus({{ $appointment->id }}, 'cancelled')" wire:confirm="¿Cancelar esta cita?" class="panel-btn panel-btn-danger">Cancelar</button>
                            @endif
                            <a href="{{ route('panel.appointments.edit', $appointment) }}" wire:navigate class="panel-btn panel-btn-secondary">Reprogramar</a>
                        </td>
                    </tr>
                    @if ($appointment->appointmentServices->isNotEmpty())
                        <tr>
                            <td></td>
                            <td colspan="4">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($appointment->appointmentServices as $appointmentService)
                                        <a href="{{ route('panel.attentions.capture', $appointmentService) }}" wire:navigate
                                           class="panel-badge {{ $appointmentService->status->value === 'completed' ? 'panel-badge-green' : 'panel-badge-clay' }}">
                                            {{ $appointmentService->service->name }} — {{ $appointmentService->status->value === 'completed' ? 'Completado' : 'Atender' }}
                                        </a>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endif
                @endforeach
                </tbody>
            </table>
        </div>

        @if ($appointments->isEmpty())
            <p style="color: var(--grey);">No hay citas para este día.</p>
        @endif
    </div>
</div>

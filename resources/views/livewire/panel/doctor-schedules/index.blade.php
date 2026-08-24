<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <select wire:model.live="doctor_id" class="panel-select w-full sm:max-w-xs sm:w-auto" @if(auth()->user()->hasRole('Medico')) disabled @endif>
            <option value="">Todos los médicos</option>
            @foreach ($doctors as $doctor)
                <option value="{{ $doctor->id }}">{{ $doctor->fullName() }}</option>
            @endforeach
        </select>

        @can('create', App\Models\DoctorSchedule::class)
            <a href="{{ route('panel.doctor-schedules.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nuevo horario</a>
        @endcan
    </div>

    <div class="panel-card">
        <div class="panel-table-scroll">
            <table class="panel-table">
                <thead>
                    <tr>
                        <th>Médico</th>
                        <th>Día</th>
                        <th>Desde</th>
                        <th>Hasta</th>
                        <th>Activo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $dayNames = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
                    @endphp
                    @foreach ($schedules as $schedule)
                        <tr>
                            <td>{{ $schedule->doctor->fullName() }}</td>
                            <td>{{ $dayNames[$schedule->day_of_week] ?? $schedule->day_of_week }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($schedule->start_time)->format('H:i') }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($schedule->end_time)->format('H:i') }}</td>
                            <td>
                                <span class="panel-badge {{ $schedule->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                    {{ $schedule->active ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="flex flex-wrap gap-3">
                                @can('update', $schedule)
                                    <a href="{{ route('panel.doctor-schedules.edit', $schedule) }}" wire:navigate style="color: var(--green-700);">Editar</a>
                                @endcan
                                @can('delete', $schedule)
                                    <button wire:click="delete({{ $schedule->id }})" wire:confirm="¿Eliminar este horario?" style="color: var(--clay-900);">Eliminar</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@php $dayNames = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom']; @endphp

<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <select wire:model.live="doctor_id" class="panel-select w-full sm:max-w-xs sm:w-auto" @if(auth()->user()->hasRole('Medico')) disabled @endif>
            <option value="">Todos los médicos</option>
            @foreach ($allDoctors as $doctor)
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
                        <th>Horario semanal</th>
                        <th>Excepciones próximas</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($doctors as $doctor)
                        <tr>
                            <td>{{ $doctor->fullName() }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($doctor->schedules->where('active', true) as $schedule)
                                        <span class="panel-badge panel-badge-green">
                                            {{ $dayNames[$schedule->day_of_week] ?? $schedule->day_of_week }}
                                            {{ \Illuminate\Support\Carbon::parse($schedule->start_time)->format('H:i') }}-{{ \Illuminate\Support\Carbon::parse($schedule->end_time)->format('H:i') }}
                                        </span>
                                    @endforeach
                                    @if ($doctor->schedules->where('active', true)->isEmpty())
                                        <span class="panel-badge panel-badge-grey">Sin días activos</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($doctor->upcoming_exceptions_count > 0)
                                    <span class="panel-badge panel-badge-clay">{{ $doctor->upcoming_exceptions_count }}</span>
                                @else
                                    <span style="color: var(--grey);">—</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('panel.doctor-schedules.edit', $doctor) }}" wire:navigate style="color: var(--green-700);">Editar</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="color: var(--grey);">Ningún médico tiene un horario configurado todavía.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

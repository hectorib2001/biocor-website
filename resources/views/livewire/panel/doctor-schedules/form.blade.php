@php
    $dayNames = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
    $isAdmin = auth()->user()->hasRole('Administrador');
    $canManageExceptions = auth()->user()->hasRole(['Administrador', 'Medico']);
@endphp

<div class="space-y-6 max-w-3xl">
    <div class="panel-card">
        <h2 class="font-semibold mb-4">Horario semanal</h2>

        <form wire:submit="saveWeek" class="space-y-3">
            @foreach ($week as $index => $row)
                <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
                    <span class="sm:w-28 font-medium">{{ $dayNames[$row['day_of_week']] }}</span>

                    @if ($isAdmin)
                        <input type="time" wire:model="week.{{ $index }}.start_time" class="panel-input sm:max-w-[9rem]">
                        <span>–</span>
                        <input type="time" wire:model="week.{{ $index }}.end_time" class="panel-input sm:max-w-[9rem]">
                        <label class="flex items-center gap-1 sm:flex-shrink-0">
                            <input type="checkbox" wire:model="week.{{ $index }}.active">
                            Activo
                        </label>
                    @else
                        @if ($row['active'])
                            <span>{{ $row['start_time'] }} – {{ $row['end_time'] }}</span>
                        @else
                            <span style="color: var(--grey);">No atiende</span>
                        @endif
                    @endif
                </div>
                @error("week.{$index}.start_time") <p class="panel-field-error">{{ $message }}</p> @enderror
                @error("week.{$index}.end_time") <p class="panel-field-error">{{ $message }}</p> @enderror
            @endforeach

            @if ($isAdmin)
                <button type="submit" class="panel-btn panel-btn-primary mt-2">Guardar horario</button>
            @endif
        </form>
    </div>

    <div class="panel-card">
        <h2 class="font-semibold mb-4">Excepciones próximas</h2>

        @if ($canManageExceptions)
            <form wire:submit="saveExceptions" class="space-y-3">
                @foreach ($exceptions as $index => $row)
                    <div class="flex flex-col sm:flex-row gap-2 sm:items-center border-b pb-3" style="border-color: var(--line);">
                        <input type="date" wire:model="exceptions.{{ $index }}.date" class="panel-input sm:max-w-[10rem]">

                        <label class="flex items-center gap-1 sm:flex-shrink-0">
                            <input type="checkbox" wire:model="exceptions.{{ $index }}.is_day_off">
                            Día libre
                        </label>

                        @if (! $row['is_day_off'])
                            <input type="time" wire:model="exceptions.{{ $index }}.start_time" class="panel-input sm:max-w-[9rem]">
                            <span>–</span>
                            <input type="time" wire:model="exceptions.{{ $index }}.end_time" class="panel-input sm:max-w-[9rem]">
                        @endif

                        <input type="text" wire:model="exceptions.{{ $index }}.notes" placeholder="Notas" class="panel-input">

                        <button type="button" wire:click="removeException({{ $index }})" class="panel-btn panel-btn-secondary sm:flex-shrink-0">Quitar</button>
                    </div>
                    @error("exceptions.{$index}.date") <p class="panel-field-error">{{ $message }}</p> @enderror
                    @error("exceptions.{$index}.start_time") <p class="panel-field-error">{{ $message }}</p> @enderror
                    @error("exceptions.{$index}.end_time") <p class="panel-field-error">{{ $message }}</p> @enderror
                @endforeach

                <div class="flex gap-3">
                    <button type="button" wire:click="addException" class="panel-btn panel-btn-secondary">Agregar excepción</button>
                    <button type="submit" class="panel-btn panel-btn-primary">Guardar excepciones</button>
                </div>
            </form>
        @else
            @if (count($exceptions) === 0)
                <p style="color: var(--grey);">No hay excepciones próximas.</p>
            @else
                <ul class="space-y-2">
                    @foreach ($exceptions as $row)
                        <li>
                            {{ \Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y') }} —
                            @if ($row['is_day_off'])
                                Día libre
                            @else
                                {{ $row['start_time'] }} – {{ $row['end_time'] }}
                            @endif
                            @if ($row['notes'])
                                <span style="color: var(--grey);">({{ $row['notes'] }})</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>

    <a href="{{ route('panel.doctor-schedules.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Volver</a>
</div>

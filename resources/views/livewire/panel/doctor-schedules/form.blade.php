<div class="panel-card max-w-xl">
    <form wire:submit="save" class="space-y-4">
        <div>
            <label class="panel-label" for="doctor_id">Médico</label>
            <select id="doctor_id" wire:model="doctor_id" class="panel-select">
                <option value="">Selecciona un médico</option>
                @foreach ($doctors as $doctor)
                    <option value="{{ $doctor->id }}">{{ $doctor->fullName() }}</option>
                @endforeach
            </select>
            @error('doctor_id') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="day_of_week">Día</label>
            <select id="day_of_week" wire:model="day_of_week" class="panel-select">
                <option value="1">Lunes</option>
                <option value="2">Martes</option>
                <option value="3">Miércoles</option>
                <option value="4">Jueves</option>
                <option value="5">Viernes</option>
                <option value="6">Sábado</option>
                <option value="7">Domingo</option>
            </select>
            @error('day_of_week') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="panel-label" for="start_time">Desde</label>
                <input type="time" id="start_time" wire:model="start_time" class="panel-input">
                @error('start_time') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="panel-label" for="end_time">Hasta</label>
                <input type="time" id="end_time" wire:model="end_time" class="panel-input">
                @error('end_time') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex items-center gap-2">
            <input type="checkbox" id="active" wire:model="active">
            <label for="active">Activo</label>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="panel-btn panel-btn-primary">Guardar</button>
            <a href="{{ route('panel.doctor-schedules.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

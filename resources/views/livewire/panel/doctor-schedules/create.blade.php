<div class="panel-card max-w-xl">
    <form wire:submit="continue" class="space-y-4">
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

        <div class="flex gap-3">
            <button type="submit" class="panel-btn panel-btn-primary">Continuar</button>
            <a href="{{ route('panel.doctor-schedules.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

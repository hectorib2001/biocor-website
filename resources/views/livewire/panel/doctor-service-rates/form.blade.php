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
            <label class="panel-label" for="category">Categoría</label>
            <select id="category" wire:model.live="category" class="panel-select">
                @foreach ($categories as $cat)
                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                @endforeach
            </select>
            @error('category') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        @if ($category === 'STUDY')
            <div>
                <label class="panel-label" for="service_id">Estudio</label>
                <select id="service_id" wire:model="service_id" class="panel-select">
                    <option value="">Selecciona un estudio</option>
                    @foreach ($studyServices as $service)
                        <option value="{{ $service->id }}">{{ $service->name }}</option>
                    @endforeach
                </select>
                @error('service_id') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>
        @else
            <p class="text-sm" style="color: var(--grey);">Esta tarifa aplicará a todas las consultas del médico.</p>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="panel-label" for="doctor_pct">% Médico</label>
                <input type="number" step="0.01" id="doctor_pct" wire:model="doctor_pct" class="panel-input">
                @error('doctor_pct') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="panel-label" for="clinic_pct">% Clínica</label>
                <input type="number" step="0.01" id="clinic_pct" wire:model="clinic_pct" class="panel-input">
                @error('clinic_pct') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="panel-label" for="referral_pct">% Referido</label>
                <input type="number" step="0.01" id="referral_pct" wire:model="referral_pct" class="panel-input">
                @error('referral_pct') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="text-xs" style="color: var(--grey);">Los tres porcentajes deben sumar 100.</p>

        <div class="flex items-center gap-2">
            <input type="checkbox" id="active" wire:model="active">
            <label for="active">Activo</label>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="panel-btn panel-btn-primary">Guardar</button>
            <a href="{{ route('panel.doctor-service-rates.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<div class="panel-card max-w-2xl">
    <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="panel-label" for="medical_record_number">N.º de historia</label>
            <input type="text" id="medical_record_number" wire:model="medical_record_number" class="panel-input">
            @error('medical_record_number') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="national_id">Documento de identidad</label>
            <input type="text" id="national_id" wire:model="national_id" class="panel-input">
            @error('national_id') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="first_names">Nombres</label>
            <input type="text" id="first_names" wire:model="first_names" class="panel-input">
            @error('first_names') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="paternal_last_name">Apellido paterno</label>
            <input type="text" id="paternal_last_name" wire:model="paternal_last_name" class="panel-input">
            @error('paternal_last_name') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="maternal_last_name">Apellido materno</label>
            <input type="text" id="maternal_last_name" wire:model="maternal_last_name" class="panel-input">
            @error('maternal_last_name') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="birth_date">Fecha de nacimiento</label>
            <input type="date" id="birth_date" wire:model="birth_date" class="panel-input">
            @error('birth_date') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="mobile_phone">Teléfono</label>
            <input type="text" id="mobile_phone" wire:model="mobile_phone" class="panel-input">
            @error('mobile_phone') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="email">Email</label>
            <input type="email" id="email" wire:model="email" class="panel-input">
            @error('email') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <label class="panel-label" for="address">Dirección</label>
            <input type="text" id="address" wire:model="address" class="panel-input">
            @error('address') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-2">
            <input type="checkbox" id="active" wire:model="active">
            <label for="active">Activo</label>
        </div>

        <div class="sm:col-span-2 flex gap-3">
            <button type="submit" class="panel-btn panel-btn-primary">Guardar</button>
            <a href="{{ route('panel.patients.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<div class="panel-card max-w-xl">
    <form wire:submit="save" class="space-y-4">
        <div>
            <label class="panel-label" for="name">Nombre</label>
            <input type="text" id="name" wire:model="name" class="panel-input">
            @error('name') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="email">Email</label>
            <input type="email" id="email" wire:model="email" class="panel-input">
            @error('email') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="password">{{ $user ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label>
            <input type="password" id="password" wire:model="password" class="panel-input">
            @error('password') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="role">Rol</label>
            <select id="role" wire:model.live="role" class="panel-select">
                <option value="">Selecciona un rol</option>
                @foreach ($roles as $roleName)
                    <option value="{{ $roleName }}">{{ $roleName }}</option>
                @endforeach
            </select>
            @error('role') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        @if ($role === 'Medico')
            <div>
                <label class="panel-label" for="doctor_id">Médico vinculado</label>
                <select id="doctor_id" wire:model="doctor_id" class="panel-select">
                    <option value="">Selecciona un médico</option>
                    @foreach ($doctors as $doctor)
                        <option value="{{ $doctor->id }}">{{ $doctor->fullName() }}</option>
                    @endforeach
                </select>
                @error('doctor_id') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="flex items-center gap-2">
            <input type="checkbox" id="active" wire:model="active">
            <label for="active">Activo</label>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="panel-btn panel-btn-primary">Guardar</button>
            <a href="{{ route('panel.users.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

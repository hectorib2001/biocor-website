<div class="panel-card max-w-xl">
    <form wire:submit="save" class="space-y-4">
        <div>
            <label class="panel-label" for="name">Nombre</label>
            <input type="text" id="name" wire:model="name" class="panel-input">
            @error('name') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-2">
            <input type="checkbox" id="active" wire:model="active">
            <label for="active">Activo</label>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="panel-btn panel-btn-primary">Guardar</button>
            <a href="{{ route('panel.insurances.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

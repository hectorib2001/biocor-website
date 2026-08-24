<div class="panel-card max-w-2xl">
    <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
            <label class="panel-label" for="name">Nombre</label>
            <input type="text" id="name" wire:model="name" class="panel-input">
            @error('name') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="category">Categoría</label>
            <select id="category" wire:model="category" class="panel-select">
                <option value="">Selecciona una categoría</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                @endforeach
            </select>
            @error('category') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="estimated_duration_minutes">Duración estimada (min)</label>
            <input type="number" id="estimated_duration_minutes" wire:model="estimated_duration_minutes" class="panel-input">
            @error('estimated_duration_minutes') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="price">Precio de referencia</label>
            <input type="number" step="0.01" id="price" wire:model="price" class="panel-input">
            <p class="text-xs mt-1" style="color: var(--grey);">Solo informativo — el sistema no procesa pagos.</p>
            @error('price') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <label class="panel-label" for="description">Descripción</label>
            <textarea id="description" wire:model="description" rows="3" class="panel-textarea"></textarea>
            @error('description') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-2">
            <input type="checkbox" id="active" wire:model="active">
            <label for="active">Activo</label>
        </div>

        <div class="sm:col-span-2">
            <h3 class="font-semibold mb-2">Precios por seguro</h3>

            <div class="space-y-2">
                @foreach ($insurancePrices as $index => $row)
                    <div class="flex flex-col sm:flex-row gap-2 sm:items-start">
                        <select wire:model="insurancePrices.{{ $index }}.insurance_id" class="panel-select">
                            <option value="">Selecciona un seguro</option>
                            @foreach ($insurances as $insurance)
                                <option value="{{ $insurance->id }}">{{ $insurance->name }}</option>
                            @endforeach
                        </select>
                        <input type="number" step="0.01" wire:model="insurancePrices.{{ $index }}.price" placeholder="Precio" class="panel-input">
                        <button type="button" wire:click="removeInsurancePrice({{ $index }})" class="panel-btn panel-btn-secondary sm:flex-shrink-0">Quitar</button>
                    </div>
                    @error("insurancePrices.{$index}.insurance_id") <p class="panel-field-error">{{ $message }}</p> @enderror
                    @error("insurancePrices.{$index}.price") <p class="panel-field-error">{{ $message }}</p> @enderror
                @endforeach
            </div>

            <button type="button" wire:click="addInsurancePrice" class="panel-btn panel-btn-secondary mt-3">Agregar precio por seguro</button>
        </div>

        <div class="sm:col-span-2 flex gap-3">
            <button type="submit" class="panel-btn panel-btn-primary">Guardar</button>
            <a href="{{ route('panel.services.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

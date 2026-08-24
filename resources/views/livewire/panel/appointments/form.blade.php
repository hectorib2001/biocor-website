@php $isMedico = auth()->user()->hasRole('Medico') && ! auth()->user()->hasRole(['Administrador', 'Registrador']); @endphp

<div class="panel-card max-w-3xl">
    <form wire:submit="save" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="panel-label" for="patient_id">Paciente</label>
                @if ($isMedico && $appointment)
                    <p class="panel-input" style="background: var(--paper-2);">{{ $appointment->patient->fullName() }}</p>
                @else
                    <select id="patient_id" wire:model="patient_id" class="panel-select">
                        <option value="">Selecciona un paciente</option>
                        @foreach ($patients as $patient)
                            <option value="{{ $patient->id }}">{{ $patient->fullName() }} ({{ $patient->medical_record_number }})</option>
                        @endforeach
                    </select>
                @endif
                @error('patient_id') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="panel-label" for="doctor_id">Médico</label>
                @if ($isMedico && $appointment)
                    <p class="panel-input" style="background: var(--paper-2);">{{ $appointment->doctor->fullName() }}</p>
                @else
                    <select id="doctor_id" wire:model="doctor_id" class="panel-select">
                        <option value="">Selecciona un médico</option>
                        @foreach ($doctors as $doctor)
                            <option value="{{ $doctor->id }}">{{ $doctor->fullName() }}</option>
                        @endforeach
                    </select>
                @endif
                @error('doctor_id') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="panel-label" for="scheduled_at">Fecha y hora</label>
                <input type="datetime-local" id="scheduled_at" wire:model="scheduled_at" class="panel-input">
                @error('scheduled_at') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="panel-label" for="estimated_duration_minutes">Duración estimada (min)</label>
                <input type="number" id="estimated_duration_minutes" wire:model="estimated_duration_minutes" class="panel-input">
                @error('estimated_duration_minutes') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="panel-label" for="status">Estado</label>
                <select id="status" wire:model="status" class="panel-select">
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}">{{ $s->label() }}</option>
                    @endforeach
                </select>
                @error('status') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="panel-label" for="reason">Motivo</label>
                <input type="text" id="reason" wire:model="reason" class="panel-input">
                @error('reason') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="panel-label" for="notes">Notas</label>
            <textarea id="notes" wire:model="notes" rows="2" class="panel-textarea"></textarea>
            @error('notes') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="flex items-center gap-2">
                <input type="checkbox" wire:model.live="has_referral">
                Tiene referido
            </label>

            @if ($has_referral)
                <div class="flex flex-col sm:flex-row gap-2 mt-2 pl-3" style="border-left: 2px solid var(--line);">
                    <div class="sm:max-w-[9rem]">
                        <label class="panel-label" for="referral_pct">% Referido</label>
                        <input type="number" step="0.01" min="0" max="100" id="referral_pct" wire:model="referral_pct" class="panel-input">
                        @error('referral_pct') <p class="panel-field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex-1">
                        <label class="panel-label" for="referral_name">Nombre del referido</label>
                        <input type="text" id="referral_name" wire:model="referral_name" class="panel-input">
                        @error('referral_name') <p class="panel-field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif
        </div>

        <div>
            <h3 class="font-semibold mb-2">Servicios de la cita</h3>

            <div class="space-y-2">
                @foreach ($services as $index => $row)
                    @php $isCompleted = ($row['status'] ?? 'pending') === 'completed'; @endphp
                    <div class="flex flex-col sm:flex-row gap-2 sm:items-start">
                        <select wire:model="services.{{ $index }}.service_id" class="panel-select">
                            <option value="">Selecciona un servicio</option>
                            @foreach ($availableServices as $service)
                                <option value="{{ $service->id }}">{{ $service->name }} ({{ $service->category->label() }})</option>
                            @endforeach
                        </select>
                        <select wire:model.live="services.{{ $index }}.insurance_id" class="panel-select">
                            <option value="">Sin seguro (particular)</option>
                            @foreach ($insurances as $insurance)
                                <option value="{{ $insurance->id }}">{{ $insurance->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" wire:model="services.{{ $index }}.notes" placeholder="Notas" class="panel-input">
                        <label class="flex items-center gap-1 sm:flex-shrink-0">
                            <input type="checkbox" wire:model="services.{{ $index }}.paid">
                            Pagado
                        </label>
                        @if (count($services) > 1 && ! $isCompleted)
                            <button type="button" wire:click="removeService({{ $index }})" class="panel-btn panel-btn-secondary sm:flex-shrink-0">Quitar</button>
                        @endif
                    </div>
                    @error("services.{$index}.service_id") <p class="panel-field-error">{{ $message }}</p> @enderror
                    @error("services.{$index}.insurance_id") <p class="panel-field-error">{{ $message }}</p> @enderror

                    @if ($row['insurance_id'])
                        <div class="flex flex-col sm:flex-row gap-2 sm:items-center sm:ml-2 pl-3" style="border-left: 2px solid var(--line);">
                            <span class="text-sm font-medium" style="color: var(--grey);">Coaseguro</span>
                            <input type="number" step="0.01" min="0" wire:model="services.{{ $index }}.coaseguro_amount" placeholder="Monto" class="panel-input sm:max-w-[9rem]">
                            <label class="flex items-center gap-1 sm:flex-shrink-0">
                                <input type="checkbox" wire:model="services.{{ $index }}.coaseguro_paid">
                                Coaseguro pagado
                            </label>
                        </div>
                        @error("services.{$index}.coaseguro_amount") <p class="panel-field-error">{{ $message }}</p> @enderror
                    @endif
                @endforeach
            </div>

            <button type="button" wire:click="addService" class="panel-btn panel-btn-secondary mt-3">Agregar servicio</button>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="panel-btn panel-btn-primary">Guardar</button>
            <a href="{{ route('panel.appointments.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

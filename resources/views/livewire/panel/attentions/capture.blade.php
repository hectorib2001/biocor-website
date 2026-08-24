<div class="panel-card max-w-3xl">
    <p class="mb-4" style="color: var(--grey);">
        Paciente: <strong>{{ $appointmentService->appointment->patient->fullName() }}</strong>
        · Servicio: <strong>{{ $appointmentService->service->name }}</strong>
    </p>

    <form wire:submit="save" class="space-y-4">
        @if ($appointmentService->service->category->value === 'CONSULTATION')
            <div>
                <label class="panel-label" for="reason">Motivo de consulta</label>
                <textarea id="reason" wire:model="reason" rows="2" class="panel-textarea"></textarea>
            </div>
            <div>
                <label class="panel-label" for="anamnesis">Anamnesis</label>
                <textarea id="anamnesis" wire:model="anamnesis" rows="3" class="panel-textarea"></textarea>
            </div>
            <div>
                <label class="panel-label" for="physical_exam">Examen físico</label>
                <textarea id="physical_exam" wire:model="physical_exam" rows="3" class="panel-textarea"></textarea>
            </div>
            <div>
                <label class="panel-label" for="diagnosis">Diagnóstico</label>
                <textarea id="diagnosis" wire:model="diagnosis" rows="2" class="panel-textarea"></textarea>
            </div>
            <div>
                <label class="panel-label" for="treatment">Tratamiento</label>
                <textarea id="treatment" wire:model="treatment" rows="2" class="panel-textarea"></textarea>
            </div>
            <div>
                <label class="panel-label" for="indications">Indicaciones</label>
                <textarea id="indications" wire:model="indications" rows="2" class="panel-textarea"></textarea>
            </div>
            <div>
                <label class="panel-label" for="observations">Observaciones</label>
                <textarea id="observations" wire:model="observations" rows="2" class="panel-textarea"></textarea>
            </div>
        @else
            <div>
                <label class="panel-label" for="study_type">Tipo de estudio</label>
                <input type="text" id="study_type" wire:model="study_type" class="panel-input">
                @error('study_type') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="panel-label" for="indication">Indicación</label>
                <textarea id="indication" wire:model="indication" rows="2" class="panel-textarea"></textarea>
            </div>
            <div>
                <label class="panel-label" for="result">Resultado</label>
                <textarea id="result" wire:model="result" rows="4" class="panel-textarea"></textarea>
            </div>
            <div>
                <label class="panel-label" for="observations">Observaciones</label>
                <textarea id="observations" wire:model="observations" rows="2" class="panel-textarea"></textarea>
            </div>
        @endif

        <div class="border-t pt-4" style="border-color: var(--line);">
            <h3 class="font-semibold mb-2">Reparto de ingresos</h3>

            @if ($appointmentService->appointment->referral_pct !== null)
                <p class="mb-3 text-sm" style="color: var(--grey);">
                    Esta cita tiene un referido registrado: <strong>{{ $appointmentService->appointment->referral_name ?: 'Sin nombre' }}</strong>
                    ({{ $appointmentService->appointment->referral_pct }}%). Los porcentajes de médico y clínica ya fueron ajustados a continuación.
                </p>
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

            <div class="mt-3">
                <label class="panel-label" for="referral_name">Nombre del referido (opcional)</label>
                <input type="text" id="referral_name" wire:model="referral_name" class="panel-input">
                @error('referral_name') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>

            <p class="text-xs mt-2" style="color: var(--grey);">Los tres porcentajes deben sumar 100. Se guardan al completar la atención.</p>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="panel-btn panel-btn-secondary">Guardar borrador</button>
            <button type="button" wire:click="save(true)" class="panel-btn panel-btn-primary">Completar atención</button>
            <a href="{{ route('panel.agenda.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Volver a mi agenda</a>
        </div>
    </form>
</div>

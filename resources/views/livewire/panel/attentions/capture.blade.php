<div class="panel-card max-w-3xl">
    <p class="mb-4" style="color: var(--grey);">
        Paciente: <strong>{{ $appointmentService->appointment->patient->fullName() }}</strong>
        · Servicio: <strong>{{ $appointmentService->service->name }}</strong>
    </p>

    @if (session('status'))
        <div class="panel-badge panel-badge-green mb-4">{{ session('status') }}</div>
    @endif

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

        <div class="flex gap-3">
            <button type="submit" class="panel-btn panel-btn-secondary">Guardar borrador</button>
            <button type="button" wire:click="save(true)" class="panel-btn panel-btn-primary">Completar atención</button>
            <a href="{{ route('panel.agenda.index') }}" wire:navigate class="panel-btn panel-btn-secondary">Volver a mi agenda</a>
        </div>
    </form>
</div>

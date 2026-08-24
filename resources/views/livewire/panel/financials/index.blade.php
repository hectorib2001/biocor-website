<div class="space-y-6">
    <div class="flex flex-wrap items-end gap-4">
        <div>
            <label class="panel-label" for="financials-from">Desde</label>
            <input type="date" id="financials-from" wire:model.live="from" class="panel-input">
        </div>
        <div>
            <label class="panel-label" for="financials-to">Hasta</label>
            <input type="date" id="financials-to" wire:model.live="to" class="panel-input">
        </div>
        <div>
            <label class="panel-label" for="financials-doctor">Médico</label>
            <select id="financials-doctor" wire:model.live="doctor_id" class="panel-select">
                <option value="">Todos los médicos</option>
                @foreach ($doctors as $doctor)
                    <option value="{{ $doctor->id }}">{{ $doctor->fullName() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="panel-stat-tile">
            <span class="panel-stat-tile-value">{{ $consultationCount }}</span>
            <span class="panel-stat-tile-label">consultas realizadas</span>
        </div>
        <div class="panel-stat-tile">
            <span class="panel-stat-tile-value">{{ $studyCount }}</span>
            <span class="panel-stat-tile-label">estudios realizados</span>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="panel-card">
            <h2 class="font-semibold mb-4">Consultas por mes</h2>
            <div class="panel-chart-container" wire:ignore>
                <canvas id="financials-consultations-chart"></canvas>
            </div>
        </div>

        <div class="panel-card">
            <h2 class="font-semibold mb-4">Estudios por mes</h2>
            <div class="panel-chart-container" wire:ignore>
                <canvas id="financials-studies-chart"></canvas>
            </div>
        </div>
    </div>

    <div class="panel-card">
        <div class="flex flex-wrap justify-between items-center gap-4 mb-4">
            <h2 class="font-semibold">Ingresos por estudio</h2>
            <select wire:model.live="service_id" class="panel-select w-full sm:max-w-xs sm:w-auto">
                @foreach ($studyServices as $service)
                    <option value="{{ $service->id }}">{{ $service->name }}</option>
                @endforeach
            </select>
        </div>

        @if ($service_id)
            <div class="panel-chart-container" wire:ignore>
                <canvas id="financials-study-chart"></canvas>
            </div>
        @else
            <p style="color: var(--grey);">No hay estudios activos configurados.</p>
        @endif
    </div>
</div>

<div class="space-y-4">
    <div class="panel-card flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <button wire:click="previous" class="panel-btn panel-btn-secondary" aria-label="Periodo anterior">‹</button>
            <button wire:click="goToday" class="panel-btn panel-btn-secondary">Hoy</button>
            <button wire:click="next" class="panel-btn panel-btn-secondary" aria-label="Periodo siguiente">›</button>
            <h2 class="font-semibold ml-1">{{ $periodLabel }}</h2>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <select wire:model.live="doctor_id" class="panel-select w-full sm:w-auto">
                <option value="">Todos los médicos</option>
                @foreach ($doctors as $doctor)
                    <option value="{{ $doctor->id }}">{{ $doctor->fullName() }}</option>
                @endforeach
            </select>

            <div class="panel-view-switch">
                <button type="button" wire:click="setView('month')" class="{{ $calView === 'month' ? 'active' : '' }}">Mes</button>
                <button type="button" wire:click="setView('week')" class="{{ $calView === 'week' ? 'active' : '' }}">Semana</button>
                <button type="button" wire:click="setView('day')" class="{{ $calView === 'day' ? 'active' : '' }}">Día</button>
            </div>

            @can('create', App\Models\Appointment::class)
                <a href="{{ route('panel.appointments.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nueva cita</a>
            @endcan
        </div>
    </div>

    <div class="panel-card !p-0 overflow-hidden">
        @if ($calView === 'month')
            @include('livewire.panel.appointments.partials.month')
        @elseif ($calView === 'week')
            @include('livewire.panel.appointments.partials.week')
        @else
            @include('livewire.panel.appointments.partials.day')
        @endif
    </div>
</div>

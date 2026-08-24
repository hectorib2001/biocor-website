<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <select wire:model.live="doctor_id" class="panel-select w-full sm:max-w-xs sm:w-auto">
            <option value="">Todos los médicos</option>
            @foreach ($doctors as $doctor)
                <option value="{{ $doctor->id }}">{{ $doctor->fullName() }}</option>
            @endforeach
        </select>

        @can('create', App\Models\DoctorServiceRate::class)
            <a href="{{ route('panel.doctor-service-rates.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nueva tarifa</a>
        @endcan
    </div>

    <div class="panel-card">
        <div class="panel-table-scroll">
            <table class="panel-table">
                <thead>
                    <tr>
                        <th>Médico</th>
                        <th>Categoría</th>
                        <th>Servicio</th>
                        <th>% Médico</th>
                        <th>% Clínica</th>
                        <th>% Referido</th>
                        <th>Activo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rates as $rate)
                        <tr>
                            <td>{{ $rate->doctor->fullName() }}</td>
                            <td><span class="panel-badge panel-badge-clay">{{ $rate->category->label() }}</span></td>
                            <td>{{ $rate->service?->name ?? 'Todas las consultas' }}</td>
                            <td>{{ $rate->doctor_pct }}%</td>
                            <td>{{ $rate->clinic_pct }}%</td>
                            <td>{{ $rate->referral_pct }}%</td>
                            <td>
                                @can('update', $rate)
                                    <button wire:click="toggleActive({{ $rate->id }})" class="panel-badge {{ $rate->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                        {{ $rate->active ? 'Activo' : 'Inactivo' }}
                                    </button>
                                @else
                                    <span class="panel-badge {{ $rate->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                        {{ $rate->active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                @endcan
                            </td>
                            <td>
                                @can('update', $rate)
                                    <a href="{{ route('panel.doctor-service-rates.edit', $rate) }}" wire:navigate style="color: var(--green-700);">Editar</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

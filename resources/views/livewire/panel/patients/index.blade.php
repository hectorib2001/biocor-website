<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Buscar por nombre, historia o documento..." class="panel-input w-full sm:max-w-sm sm:flex-1">

        @can('create', App\Models\Patient::class)
            <a href="{{ route('panel.patients.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nuevo paciente</a>
        @endcan
    </div>

    <div class="panel-card">
        <div class="panel-table-scroll">
            <table class="panel-table">
                <thead>
                    <tr>
                        <th>Historia</th>
                        <th>Nombre</th>
                        <th>Documento</th>
                        <th>Teléfono</th>
                        <th>Activo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($patients as $patient)
                        <tr>
                            <td>{{ $patient->medical_record_number }}</td>
                            <td>{{ $patient->fullName() }}</td>
                            <td>{{ $patient->national_id }}</td>
                            <td>{{ $patient->mobile_phone }}</td>
                            <td>
                                @can('update', $patient)
                                    <button wire:click="toggleActive({{ $patient->id }})" class="panel-badge {{ $patient->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                        {{ $patient->active ? 'Activo' : 'Inactivo' }}
                                    </button>
                                @else
                                    <span class="panel-badge {{ $patient->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                        {{ $patient->active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                @endcan
                            </td>
                            <td>
                                @can('update', $patient)
                                    <a href="{{ route('panel.patients.edit', $patient) }}" wire:navigate style="color: var(--green-700);">Editar</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $patients->links() }}</div>
    </div>
</div>

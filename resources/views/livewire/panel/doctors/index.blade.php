<div class="space-y-4">
    @can('create', App\Models\Doctor::class)
        <div class="flex justify-end">
            <a href="{{ route('panel.doctors.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nuevo médico</a>
        </div>
    @endcan

    <div class="panel-card">
        <div class="panel-table-scroll">
            <table class="panel-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Especialidad</th>
                        <th>Matrícula</th>
                        <th>Activo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($doctors as $doctor)
                        <tr>
                            <td>{{ $doctor->fullName() }}</td>
                            <td>{{ $doctor->specialty }}</td>
                            <td>{{ $doctor->license_number }}</td>
                            <td>
                                @can('update', $doctor)
                                    <button wire:click="toggleActive({{ $doctor->id }})" class="panel-badge {{ $doctor->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                        {{ $doctor->active ? 'Activo' : 'Inactivo' }}
                                    </button>
                                @else
                                    <span class="panel-badge {{ $doctor->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                        {{ $doctor->active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                @endcan
                            </td>
                            <td>
                                @can('update', $doctor)
                                    <a href="{{ route('panel.doctors.edit', $doctor) }}" wire:navigate style="color: var(--green-700);">Editar</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $doctors->links() }}</div>
    </div>
</div>

<div class="space-y-4">
    @can('create', App\Models\Insurance::class)
        <div class="flex justify-end">
            <a href="{{ route('panel.insurances.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nuevo seguro</a>
        </div>
    @endcan

    <div class="panel-card">
        <div class="panel-table-scroll">
            <table class="panel-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Activo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($insurances as $insurance)
                        <tr>
                            <td>{{ $insurance->name }}</td>
                            <td>
                                @can('update', $insurance)
                                    <button wire:click="toggleActive({{ $insurance->id }})" class="panel-badge {{ $insurance->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                        {{ $insurance->active ? 'Activo' : 'Inactivo' }}
                                    </button>
                                @else
                                    <span class="panel-badge {{ $insurance->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                        {{ $insurance->active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                @endcan
                            </td>
                            <td>
                                @can('update', $insurance)
                                    <a href="{{ route('panel.insurances.edit', $insurance) }}" wire:navigate style="color: var(--green-700);">Editar</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $insurances->links() }}</div>
    </div>
</div>

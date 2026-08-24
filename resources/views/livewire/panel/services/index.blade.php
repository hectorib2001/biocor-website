<div class="space-y-4">
    @can('create', App\Models\Service::class)
        <div class="flex justify-end">
            <a href="{{ route('panel.services.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nuevo servicio</a>
        </div>
    @endcan

    <div class="panel-card">
        <div class="panel-table-scroll">
            <table class="panel-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th>Duración (min)</th>
                        <th>Precio ref.</th>
                        <th>Activo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($services as $service)
                        <tr>
                            <td>{{ $service->name }}</td>
                            <td><span class="panel-badge panel-badge-clay">{{ $service->category->label() }}</span></td>
                            <td>{{ $service->estimated_duration_minutes }}</td>
                            <td>{{ $service->price }}</td>
                            <td>
                                @can('update', $service)
                                    <button wire:click="toggleActive({{ $service->id }})" class="panel-badge {{ $service->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                        {{ $service->active ? 'Activo' : 'Inactivo' }}
                                    </button>
                                @else
                                    <span class="panel-badge {{ $service->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                        {{ $service->active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                @endcan
                            </td>
                            <td>
                                @can('update', $service)
                                    <a href="{{ route('panel.services.edit', $service) }}" wire:navigate style="color: var(--green-700);">Editar</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $services->links() }}</div>
    </div>
</div>

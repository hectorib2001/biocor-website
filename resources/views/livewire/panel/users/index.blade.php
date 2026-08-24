<div class="space-y-4">
    <div class="flex justify-end">
        <a href="{{ route('panel.users.create') }}" wire:navigate class="panel-btn panel-btn-primary">Nuevo usuario</a>
    </div>

    <div class="panel-card">
        <div class="panel-table-scroll">
            <table class="panel-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Activo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @foreach ($user->roles as $role)
                                    <span class="panel-badge panel-badge-green">{{ $role->name }}</span>
                                @endforeach
                            </td>
                            <td>
                                <button wire:click="toggleActive({{ $user->id }})" class="panel-badge {{ $user->active ? 'panel-badge-green' : 'panel-badge-grey' }}">
                                    {{ $user->active ? 'Activo' : 'Inactivo' }}
                                </button>
                            </td>
                            <td>
                                <a href="{{ route('panel.users.edit', $user) }}" wire:navigate style="color: var(--green-700);">Editar</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $users->links() }}</div>
    </div>
</div>

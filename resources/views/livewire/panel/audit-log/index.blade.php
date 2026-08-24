<div class="space-y-4">
    <select wire:model.live="entity" class="panel-select max-w-xs">
        <option value="">Todas las entidades</option>
        @foreach ($entities as $e)
            <option value="{{ $e }}">{{ $e }}</option>
        @endforeach
    </select>

    <div class="panel-card">
        <div class="panel-table-scroll">
            <table class="panel-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Usuario</th>
                        <th>Entidad</th>
                        <th>Acción</th>
                        <th>Cambios</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $log->user?->name ?? 'Sistema' }}</td>
                            <td>{{ $log->entity }} #{{ $log->entity_id }}</td>
                            <td><span class="panel-badge panel-badge-clay">{{ $log->action }}</span></td>
                            <td>
                                <details>
                                    <summary style="cursor: pointer; color: var(--green-700);">Ver</summary>
                                    <pre class="text-xs mt-2" style="white-space: pre-wrap;">{{ json_encode(['antes' => $log->old_data, 'después' => $log->new_data], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            </td>
                            <td>{{ $log->ip_address }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</div>

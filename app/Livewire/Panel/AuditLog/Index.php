<?php

namespace App\Livewire\Panel\AuditLog;

use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.panel')]
class Index extends Component
{
    #[Url]
    public string $entity = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->hasRole('Administrador'), 403);
    }

    public function render(): View
    {
        $logs = AuditLog::query()
            ->with('user')
            ->when($this->entity, fn ($query) => $query->where('entity', $this->entity))
            ->latest('created_at')
            ->paginate(30);

        return view('livewire.panel.audit-log.index', [
            'title' => 'Bitácora',
            'logs' => $logs,
            'entities' => AuditLog::query()->distinct()->orderBy('entity')->pluck('entity'),
        ]);
    }
}

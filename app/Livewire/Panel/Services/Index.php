<?php

namespace App\Livewire\Panel\Services;

use App\Models\Service;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', Service::class);
    }

    public function toggleActive(Service $service): void
    {
        $this->authorize('update', $service);

        $service->update(['active' => ! $service->active]);
    }

    public function render(): View
    {
        return view('livewire.panel.services.index', [
            'title' => 'Servicios',
            'services' => Service::orderBy('category')->orderBy('name')->paginate(20),
        ]);
    }
}

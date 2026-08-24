<?php

namespace App\Livewire\Panel\Insurances;

use App\Models\Insurance;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', Insurance::class);
    }

    public function toggleActive(Insurance $insurance): void
    {
        $this->authorize('update', $insurance);

        $insurance->update(['active' => ! $insurance->active]);
    }

    public function render(): View
    {
        return view('livewire.panel.insurances.index', [
            'title' => 'Seguros',
            'insurances' => Insurance::orderBy('name')->paginate(20),
        ]);
    }
}

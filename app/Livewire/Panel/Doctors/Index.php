<?php

namespace App\Livewire\Panel\Doctors;

use App\Models\Doctor;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', Doctor::class);
    }

    public function toggleActive(Doctor $doctor): void
    {
        $this->authorize('update', $doctor);

        $doctor->update(['active' => ! $doctor->active]);
    }

    public function render(): View
    {
        $user = auth()->user();

        $doctors = Doctor::query()
            ->when($user->hasRole('Medico'), fn ($query) => $query->whereKey($user->doctor_id))
            ->orderBy('paternal_last_name')
            ->paginate(15);

        return view('livewire.panel.doctors.index', [
            'title' => 'Médicos',
            'doctors' => $doctors,
        ]);
    }
}

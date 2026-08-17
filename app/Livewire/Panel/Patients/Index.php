<?php

namespace App\Livewire\Panel\Patients;

use App\Models\Patient;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Patient::class);
    }

    public function toggleActive(Patient $patient): void
    {
        $this->authorize('update', $patient);

        $patient->update(['active' => ! $patient->active]);
    }

    public function render(): View
    {
        $user = auth()->user();

        $patients = Patient::query()
            ->when($user->hasRole('Medico'), function ($query) use ($user) {
                $query->whereHas('appointments', fn ($q) => $q->where('doctor_id', $user->doctor_id));
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('first_names', 'like', "%{$this->search}%")
                        ->orWhere('paternal_last_name', 'like', "%{$this->search}%")
                        ->orWhere('medical_record_number', 'like', "%{$this->search}%")
                        ->orWhere('national_id', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('paternal_last_name')
            ->paginate(15);

        return view('livewire.panel.patients.index', [
            'title' => 'Pacientes',
            'patients' => $patients,
        ]);
    }
}

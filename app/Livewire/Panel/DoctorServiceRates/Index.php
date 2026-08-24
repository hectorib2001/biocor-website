<?php

namespace App\Livewire\Panel\DoctorServiceRates;

use App\Models\Doctor;
use App\Models\DoctorServiceRate;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.panel')]
class Index extends Component
{
    #[Url]
    public ?int $doctor_id = null;

    public function mount(): void
    {
        $this->authorize('viewAny', DoctorServiceRate::class);
    }

    public function toggleActive(DoctorServiceRate $rate): void
    {
        $this->authorize('update', $rate);

        $rate->update(['active' => ! $rate->active]);
    }

    public function render(): View
    {
        $rates = DoctorServiceRate::query()
            ->when($this->doctor_id, fn ($query) => $query->where('doctor_id', $this->doctor_id))
            ->with(['doctor', 'service'])
            ->orderBy('doctor_id')
            ->orderBy('category')
            ->get();

        return view('livewire.panel.doctor-service-rates.index', [
            'title' => 'Comisiones por médico',
            'rates' => $rates,
            'doctors' => Doctor::orderBy('paternal_last_name')->get(),
        ]);
    }
}

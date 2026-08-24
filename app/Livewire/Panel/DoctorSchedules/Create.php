<?php

namespace App\Livewire\Panel\DoctorSchedules;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Create extends Component
{
    public ?int $doctor_id = null;

    public function mount(): void
    {
        $this->authorize('create', DoctorSchedule::class);
    }

    public function continue(): void
    {
        $this->authorize('create', DoctorSchedule::class);

        $data = $this->validate([
            'doctor_id' => ['required', 'exists:doctors,id'],
        ]);

        $this->redirectRoute('panel.doctor-schedules.edit', ['doctor' => $data['doctor_id']], navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.doctor-schedules.create', [
            'title' => 'Nuevo horario',
            'doctors' => Doctor::where('active', true)->orderBy('paternal_last_name')->get(),
        ]);
    }
}

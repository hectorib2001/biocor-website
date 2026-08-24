<?php

namespace App\Livewire\Panel\DoctorSchedules;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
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
        $this->authorize('viewAny', DoctorSchedule::class);

        $user = auth()->user();

        if ($user->hasRole('Medico')) {
            $this->doctor_id = $user->doctor_id;
        }
    }

    public function render(): View
    {
        $doctors = Doctor::query()
            ->whereHas('schedules')
            ->when($this->doctor_id, fn ($query) => $query->where('id', $this->doctor_id))
            ->with(['schedules' => fn ($query) => $query->orderBy('day_of_week')])
            ->withCount(['scheduleExceptions as upcoming_exceptions_count' => fn ($query) => $query->where('date', '>=', today())])
            ->orderBy('paternal_last_name')
            ->get();

        return view('livewire.panel.doctor-schedules.index', [
            'title' => 'Horarios de médicos',
            'doctors' => $doctors,
            'allDoctors' => Doctor::whereHas('schedules')->orderBy('paternal_last_name')->get(),
        ]);
    }
}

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

    public function delete(DoctorSchedule $schedule): void
    {
        $this->authorize('delete', $schedule);

        $schedule->delete();
    }

    public function render(): View
    {
        $schedules = DoctorSchedule::query()
            ->when($this->doctor_id, fn ($query) => $query->where('doctor_id', $this->doctor_id))
            ->with('doctor')
            ->orderBy('doctor_id')
            ->orderBy('day_of_week')
            ->get();

        return view('livewire.panel.doctor-schedules.index', [
            'title' => 'Horarios de médicos',
            'schedules' => $schedules,
            'doctors' => Doctor::orderBy('paternal_last_name')->get(),
        ]);
    }
}

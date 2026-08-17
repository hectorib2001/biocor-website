<?php

namespace App\Livewire\Panel\DoctorSchedules;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Form extends Component
{
    public ?DoctorSchedule $schedule = null;

    public ?int $doctor_id = null;

    public int $day_of_week = 1;

    public string $start_time = '08:00';

    public string $end_time = '17:00';

    public bool $active = true;

    public function mount(?DoctorSchedule $schedule = null): void
    {
        $this->schedule = $schedule;

        $this->authorize($schedule ? 'update' : 'create', $schedule ?? DoctorSchedule::class);

        if ($schedule) {
            $this->doctor_id = $schedule->doctor_id;
            $this->day_of_week = $schedule->day_of_week;
            $this->start_time = \Illuminate\Support\Carbon::parse($schedule->start_time)->format('H:i');
            $this->end_time = \Illuminate\Support\Carbon::parse($schedule->end_time)->format('H:i');
            $this->active = $schedule->active;
        }
    }

    public function save(): void
    {
        $this->authorize($this->schedule ? 'update' : 'create', $this->schedule ?? DoctorSchedule::class);

        $data = $this->validate([
            'doctor_id' => ['required', 'exists:doctors,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'active' => ['boolean'],
        ]);

        if ($this->schedule) {
            $this->schedule->update($data);
        } else {
            $this->schedule = DoctorSchedule::create($data);
        }

        session()->flash('status', 'Horario guardado correctamente.');

        $this->redirectRoute('panel.doctor-schedules.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.doctor-schedules.form', [
            'title' => $this->schedule ? 'Editar horario' : 'Nuevo horario',
            'doctors' => Doctor::orderBy('paternal_last_name')->get(),
        ]);
    }
}

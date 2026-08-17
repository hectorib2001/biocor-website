<?php

namespace App\Livewire\Panel\Agenda;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.panel')]
class Index extends Component
{
    #[Url]
    public string $date = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->hasRole('Medico') && auth()->user()->doctor_id, 403);

        $this->date = $this->date ?: today()->toDateString();
    }

    public function setStatus(Appointment $appointment, string $status): void
    {
        $this->authorize('update', $appointment);

        $appointment->update(['status' => $status]);
    }

    public function render(): View
    {
        $appointments = Appointment::query()
            ->where('doctor_id', auth()->user()->doctor_id)
            ->whereDate('scheduled_at', $this->date)
            ->with(['patient', 'appointmentServices.service'])
            ->orderBy('scheduled_at')
            ->get();

        return view('livewire.panel.agenda.index', [
            'title' => 'Mi agenda',
            'appointments' => $appointments,
            'statuses' => AppointmentStatus::class,
        ]);
    }
}

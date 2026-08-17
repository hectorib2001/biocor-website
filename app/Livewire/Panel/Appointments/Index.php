<?php

namespace App\Livewire\Panel\Appointments;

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
        $this->authorize('viewAny', Appointment::class);
    }

    public function render(): View
    {
        $appointments = Appointment::query()
            ->with(['patient', 'doctor'])
            ->when($this->date, fn ($query) => $query->whereDate('scheduled_at', $this->date))
            ->orderBy('scheduled_at')
            ->paginate(20);

        return view('livewire.panel.appointments.index', [
            'title' => 'Citas',
            'appointments' => $appointments,
        ]);
    }
}

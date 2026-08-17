<?php

namespace App\Livewire\Panel;

use App\Models\Appointment;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Dashboard extends Component
{
    public function render(): View
    {
        $user = auth()->user();

        $todayAppointments = null;

        if ($user->hasRole('Medico') && $user->doctor_id) {
            $todayAppointments = Appointment::query()
                ->where('doctor_id', $user->doctor_id)
                ->whereDate('scheduled_at', today())
                ->orderBy('scheduled_at')
                ->with('patient')
                ->get();
        }

        return view('livewire.panel.dashboard', [
            'title' => 'Inicio',
            'todayAppointments' => $todayAppointments,
        ]);
    }
}

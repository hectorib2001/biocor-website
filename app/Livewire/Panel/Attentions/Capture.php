<?php

namespace App\Livewire\Panel\Attentions;

use App\Enums\ServiceCategory;
use App\Enums\WorkStatus;
use App\Models\AppointmentService;
use App\Models\Attention;
use App\Models\Consultation;
use App\Models\Study;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Capture extends Component
{
    public AppointmentService $appointmentService;

    public Attention $attention;

    // Consultation fields
    public string $reason = '';

    public string $anamnesis = '';

    public string $physical_exam = '';

    public string $diagnosis = '';

    public string $treatment = '';

    public string $indications = '';

    public string $observations = '';

    // Study fields
    public string $study_type = '';

    public string $indication = '';

    public string $result = '';

    public function mount(AppointmentService $appointmentService): void
    {
        $this->appointmentService = $appointmentService->load('appointment', 'service');

        $appointment = $this->appointmentService->appointment;

        abort_unless(
            auth()->user()->hasRole('Medico') && auth()->user()->doctor_id === $appointment->doctor_id,
            403
        );

        $this->attention = Attention::firstOrCreate(
            ['appointment_service_id' => $appointmentService->id],
            [
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $appointment->doctor_id,
                'started_at' => now(),
                'status' => WorkStatus::InProgress,
            ]
        );

        $this->authorize('update', $this->attention);

        if ($this->appointmentService->service->category === ServiceCategory::Consultation) {
            $consultation = $this->attention->consultation;
            $this->reason = (string) $consultation?->reason;
            $this->anamnesis = (string) $consultation?->anamnesis;
            $this->physical_exam = (string) $consultation?->physical_exam;
            $this->diagnosis = (string) $consultation?->diagnosis;
            $this->treatment = (string) $consultation?->treatment;
            $this->indications = (string) $consultation?->indications;
            $this->observations = (string) $consultation?->observations;
        } else {
            $study = $this->attention->study;
            $this->study_type = $study?->study_type ?? $this->appointmentService->service->name;
            $this->indication = (string) $study?->indication;
            $this->result = (string) $study?->result;
            $this->observations = (string) $study?->observations;
        }
    }

    public function save(bool $finish = false): void
    {
        $this->authorize('update', $this->attention);

        if ($this->appointmentService->service->category === ServiceCategory::Consultation) {
            $data = $this->validate([
                'reason' => ['nullable', 'string'],
                'anamnesis' => ['nullable', 'string'],
                'physical_exam' => ['nullable', 'string'],
                'diagnosis' => ['nullable', 'string'],
                'treatment' => ['nullable', 'string'],
                'indications' => ['nullable', 'string'],
                'observations' => ['nullable', 'string'],
            ]);

            Consultation::updateOrCreate(['attention_id' => $this->attention->id], $data);
        } else {
            $data = $this->validate([
                'study_type' => ['required', 'string', 'max:150'],
                'indication' => ['nullable', 'string'],
                'result' => ['nullable', 'string'],
                'observations' => ['nullable', 'string'],
            ]);

            Study::updateOrCreate(
                ['attention_id' => $this->attention->id],
                $data + ['performed_at' => now()]
            );
        }

        if ($finish) {
            $this->attention->update(['status' => WorkStatus::Completed, 'finished_at' => now()]);
            $this->appointmentService->update(['status' => WorkStatus::Completed]);

            session()->flash('status', 'Atención completada.');

            $this->redirectRoute('panel.agenda.index', navigate: true);

            return;
        }

        session()->flash('status', 'Guardado.');
    }

    public function render(): View
    {
        return view('livewire.panel.attentions.capture', [
            'title' => 'Atención — '.$this->appointmentService->service->name,
        ]);
    }
}

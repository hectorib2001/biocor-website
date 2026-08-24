<?php

namespace App\Livewire\Panel\Attentions;

use App\Enums\ServiceCategory;
use App\Enums\WorkStatus;
use App\Models\AppointmentService;
use App\Models\Attention;
use App\Models\Consultation;
use App\Models\DoctorServiceRate;
use App\Models\RevenueSplit;
use App\Models\Study;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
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

    // Revenue split — prefilled from the doctor's configured rate, editable per transaction
    public ?float $doctor_pct = null;

    public ?float $clinic_pct = null;

    public ?float $referral_pct = null;

    public string $referral_name = '';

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

        $category = $this->appointmentService->service->category;

        $rateQuery = DoctorServiceRate::where('doctor_id', $appointment->doctor_id)
            ->where('category', $category->value)
            ->where('active', true);

        $rate = $category === ServiceCategory::Study
            ? $rateQuery->where('service_id', $this->appointmentService->service_id)->first()
            : $rateQuery->whereNull('service_id')->first();

        $this->doctor_pct = $rate ? (float) $rate->doctor_pct : 0.0;
        $this->clinic_pct = $rate ? (float) $rate->clinic_pct : 0.0;
        $this->referral_pct = $rate ? (float) $rate->referral_pct : 0.0;

        // A referral registered on the appointment itself takes priority over
        // the configured rate's referral leg — rescale doctor/clinic from their
        // configured ratio so the three percentages still sum to 100.
        if ($appointment->referral_pct !== null) {
            $appointmentReferralPct = (float) $appointment->referral_pct;
            $baseTotal = $this->doctor_pct + $this->clinic_pct;
            $remaining = 100 - $appointmentReferralPct;

            if ($baseTotal > 0) {
                $this->doctor_pct = round($this->doctor_pct * $remaining / $baseTotal, 2);
                $this->clinic_pct = round($remaining - $this->doctor_pct, 2);
            } else {
                $this->doctor_pct = 0.0;
                $this->clinic_pct = 0.0;
            }

            $this->referral_pct = $appointmentReferralPct;
            $this->referral_name = (string) $appointment->referral_name;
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
            $splitData = $this->validate([
                'doctor_pct' => ['required', 'numeric', 'min:0', 'max:100'],
                'clinic_pct' => ['required', 'numeric', 'min:0', 'max:100'],
                'referral_pct' => ['required', 'numeric', 'min:0', 'max:100'],
                'referral_name' => ['nullable', 'string', 'max:150'],
            ]);

            if (round($splitData['doctor_pct'] + $splitData['clinic_pct'] + $splitData['referral_pct'], 2) != 100) {
                $this->addError('doctor_pct', 'Los porcentajes de médico, clínica y referido deben sumar 100.');

                return;
            }

            DB::transaction(function () use ($splitData) {
                $this->attention->update(['status' => WorkStatus::Completed, 'finished_at' => now()]);
                $this->appointmentService->update(['status' => WorkStatus::Completed]);

                $price = (float) $this->appointmentService->price;
                $doctorAmount = round($price * $splitData['doctor_pct'] / 100, 2);
                $clinicAmount = round($price * $splitData['clinic_pct'] / 100, 2);
                $referralAmount = round($price * $splitData['referral_pct'] / 100, 2);

                RevenueSplit::updateOrCreate(
                    ['appointment_service_id' => $this->appointmentService->id],
                    [
                        'doctor_id' => $this->appointmentService->appointment->doctor_id,
                        'service_id' => $this->appointmentService->service_id,
                        'category' => $this->appointmentService->service->category,
                        'insurance_id' => $this->appointmentService->insurance_id,
                        'price' => $price,
                        'doctor_pct' => $splitData['doctor_pct'],
                        'clinic_pct' => $splitData['clinic_pct'],
                        'referral_pct' => $splitData['referral_pct'],
                        'doctor_amount' => $doctorAmount,
                        'clinic_amount' => $clinicAmount,
                        'referral_amount' => $referralAmount,
                        'referral_name' => $splitData['referral_name'] ?: null,
                        'completed_at' => now(),
                    ]
                );
            });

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

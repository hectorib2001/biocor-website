<?php

namespace App\Livewire\Panel\Appointments;

use App\Enums\AppointmentStatus;
use App\Enums\WorkStatus;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Doctor;
use App\Models\Insurance;
use App\Models\Patient;
use App\Models\Service;
use App\Rules\NoDoctorScheduleConflict;
use App\Services\DoctorScheduleAvailability;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Form extends Component
{
    public ?Appointment $appointment = null;

    public ?int $patient_id = null;

    public ?int $doctor_id = null;

    public string $scheduled_at = '';

    public int $estimated_duration_minutes = 30;

    public string $status = 'scheduled';

    public string $reason = '';

    public string $notes = '';

    public bool $has_referral = false;

    public ?string $referral_pct = null;

    public string $referral_name = '';

    /** @var array<int, array{id: ?int, service_id: ?int, insurance_id: ?int, notes: string, paid: bool, coaseguro_amount: ?string, coaseguro_paid: bool, status: string}> */
    public array $services = [];

    public function mount(?Appointment $appointment = null): void
    {
        $this->appointment = $appointment;

        $this->authorize($appointment ? 'update' : 'create', $appointment ?? Appointment::class);

        if ($appointment) {
            $this->patient_id = $appointment->patient_id;
            $this->doctor_id = $appointment->doctor_id;
            $this->scheduled_at = $appointment->scheduled_at->format('Y-m-d\TH:i');
            $this->estimated_duration_minutes = $appointment->estimated_duration_minutes ?? 30;
            $this->status = $appointment->status->value;
            $this->reason = (string) $appointment->reason;
            $this->notes = (string) $appointment->notes;

            if ($appointment->referral_pct !== null) {
                $this->has_referral = true;
                $this->referral_pct = (string) $appointment->referral_pct;
                $this->referral_name = (string) $appointment->referral_name;
            }

            $this->services = $appointment->appointmentServices->map(fn (AppointmentService $service) => [
                'id' => $service->id,
                'service_id' => $service->service_id,
                'insurance_id' => $service->insurance_id,
                'notes' => (string) $service->notes,
                'paid' => $service->paid,
                'coaseguro_amount' => $service->coaseguro_amount,
                'coaseguro_paid' => $service->coaseguro_paid,
                'status' => $service->status->value,
            ])->all();
        }

        if ($this->services === []) {
            $this->addService();
        }
    }

    public function addService(): void
    {
        $this->services[] = ['id' => null, 'service_id' => null, 'insurance_id' => null, 'notes' => '', 'paid' => false, 'coaseguro_amount' => null, 'coaseguro_paid' => false, 'status' => 'pending'];
    }

    public function removeService(int $index): void
    {
        unset($this->services[$index]);
        $this->services = array_values($this->services);
    }

    public function save(): void
    {
        $this->authorize($this->appointment ? 'update' : 'create', $this->appointment ?? Appointment::class);

        $data = $this->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'scheduled_at' => [
                'required',
                'date',
                new NoDoctorScheduleConflict($this->doctor_id, $this->estimated_duration_minutes, $this->appointment?->id),
            ],
            'estimated_duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'status' => ['required', Rule::enum(AppointmentStatus::class)],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'referral_pct' => [Rule::requiredIf($this->has_referral), 'nullable', 'numeric', 'between:0,100'],
            'referral_name' => ['nullable', 'string', 'max:150'],
            'services' => ['array'],
            'services.*.id' => ['nullable', 'integer'],
            'services.*.service_id' => ['required', 'exists:services,id'],
            'services.*.insurance_id' => ['nullable', 'exists:insurances,id'],
            'services.*.notes' => ['nullable', 'string'],
            'services.*.paid' => ['boolean'],
            'services.*.coaseguro_amount' => ['nullable', 'numeric', 'min:0'],
            'services.*.coaseguro_paid' => ['boolean'],
        ]);

        // Referral only applies when explicitly enabled — unchecking the box
        // always clears any previously saved referral, regardless of stale input values.
        $referralPct = $this->has_referral ? $data['referral_pct'] : null;
        $referralName = $this->has_referral ? ($data['referral_name'] ?: null) : null;

        DB::transaction(function () use ($data, $referralPct, $referralName) {
            if ($this->appointment) {
                $this->appointment->update([
                    'patient_id' => $data['patient_id'],
                    'doctor_id' => $data['doctor_id'],
                    'scheduled_at' => $data['scheduled_at'],
                    'estimated_duration_minutes' => $data['estimated_duration_minutes'],
                    'status' => $data['status'],
                    'reason' => $data['reason'],
                    'notes' => $data['notes'],
                    'referral_pct' => $referralPct,
                    'referral_name' => $referralName,
                ]);
            } else {
                $this->appointment = Appointment::create([
                    'patient_id' => $data['patient_id'],
                    'doctor_id' => $data['doctor_id'],
                    'created_by' => auth()->id(),
                    'scheduled_at' => $data['scheduled_at'],
                    'estimated_duration_minutes' => $data['estimated_duration_minutes'],
                    'status' => $data['status'],
                    'reason' => $data['reason'],
                    'notes' => $data['notes'],
                    'referral_pct' => $referralPct,
                    'referral_name' => $referralName,
                ]);
            }

            $keepIds = [];

            foreach ($data['services'] as $row) {
                $service = Service::findOrFail($row['service_id']);
                $insuranceId = $row['insurance_id'] ?: null;

                // Coaseguro only applies to insured lines — clearing the insurance
                // on a line clears any coaseguro amount/paid state along with it.
                $coaseguroAmount = $insuranceId ? ($row['coaseguro_amount'] ?? null) : null;
                $coaseguroPaid = $insuranceId ? ($row['coaseguro_paid'] ?? false) : false;

                if (! empty($row['id'])) {
                    $appointmentService = AppointmentService::findOrFail($row['id']);

                    // Price/duration are only re-snapshotted when the insurance or
                    // service selection actually changes on this line — editing notes
                    // or the paid flag must not retroactively alter an already-booked price.
                    $changed = $appointmentService->insurance_id !== $insuranceId
                        || $appointmentService->service_id !== $service->id;

                    $updateData = [
                        'service_id' => $service->id,
                        'insurance_id' => $insuranceId,
                        'notes' => $row['notes'],
                        'paid' => $row['paid'] ?? false,
                        'coaseguro_amount' => $coaseguroAmount,
                        'coaseguro_paid' => $coaseguroPaid,
                    ];

                    if ($changed) {
                        $updateData['price'] = $service->priceFor($insuranceId);
                        $updateData['estimated_duration_minutes'] = $service->estimated_duration_minutes;
                    }

                    $appointmentService->update($updateData);
                } else {
                    $appointmentService = $this->appointment->appointmentServices()->create([
                        'service_id' => $service->id,
                        'insurance_id' => $insuranceId,
                        'status' => 'pending',
                        'estimated_duration_minutes' => $service->estimated_duration_minutes,
                        'price' => $service->priceFor($insuranceId),
                        'notes' => $row['notes'],
                        'paid' => $row['paid'] ?? false,
                        'coaseguro_amount' => $coaseguroAmount,
                        'coaseguro_paid' => $coaseguroPaid,
                    ]);
                }

                $keepIds[] = $appointmentService->id;
            }

            // A completed service line already has a revenue-split ledger entry —
            // never let it be removed from the appointment.
            $completedIds = $this->appointment->appointmentServices()
                ->where('status', WorkStatus::Completed)
                ->pluck('id');

            $this->appointment->appointmentServices()
                ->whereNotIn('id', $keepIds)
                ->whereNotIn('id', $completedIds)
                ->delete();
        });

        session()->flash('status', 'Cita guardada correctamente.');

        $doctor = Doctor::find($data['doctor_id']);

        if ($doctor && ! app(DoctorScheduleAvailability::class)->isWithinSchedule(
            $doctor,
            Carbon::parse($data['scheduled_at']),
            $data['estimated_duration_minutes'],
        )) {
            session()->flash('warning', 'Este horario está fuera del horario habitual del médico.');
        }

        $this->redirectRoute('panel.appointments.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.appointments.form', [
            'title' => $this->appointment ? 'Editar cita' : 'Nueva cita',
            'patients' => Patient::where('active', true)->orderBy('paternal_last_name')->get(),
            'doctors' => Doctor::where('active', true)->orderBy('paternal_last_name')->get(),
            'availableServices' => Service::where('active', true)->orderBy('name')->get(),
            'insurances' => Insurance::where('active', true)->orderBy('name')->get(),
            'statuses' => AppointmentStatus::cases(),
        ]);
    }
}

<?php

namespace App\Livewire\Panel\Appointments;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use App\Rules\NoDoctorScheduleConflict;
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

    /** @var array<int, array{id: ?int, service_id: ?int, notes: string}> */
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

            $this->services = $appointment->appointmentServices->map(fn (AppointmentService $service) => [
                'id' => $service->id,
                'service_id' => $service->service_id,
                'notes' => (string) $service->notes,
            ])->all();
        }

        if ($this->services === []) {
            $this->addService();
        }
    }

    public function addService(): void
    {
        $this->services[] = ['id' => null, 'service_id' => null, 'notes' => ''];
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
            'services' => ['array'],
            'services.*.service_id' => ['required', 'exists:services,id'],
            'services.*.notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($data) {
            if ($this->appointment) {
                $this->appointment->update([
                    'patient_id' => $data['patient_id'],
                    'doctor_id' => $data['doctor_id'],
                    'scheduled_at' => $data['scheduled_at'],
                    'estimated_duration_minutes' => $data['estimated_duration_minutes'],
                    'status' => $data['status'],
                    'reason' => $data['reason'],
                    'notes' => $data['notes'],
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
                ]);
            }

            $keepIds = [];

            foreach ($data['services'] as $row) {
                $service = Service::findOrFail($row['service_id']);

                if (! empty($row['id'])) {
                    $appointmentService = AppointmentService::findOrFail($row['id']);
                    $appointmentService->update([
                        'service_id' => $service->id,
                        'notes' => $row['notes'],
                    ]);
                } else {
                    $appointmentService = $this->appointment->appointmentServices()->create([
                        'service_id' => $service->id,
                        'status' => 'pending',
                        'estimated_duration_minutes' => $service->estimated_duration_minutes,
                        'price' => $service->price,
                        'notes' => $row['notes'],
                    ]);
                }

                $keepIds[] = $appointmentService->id;
            }

            $this->appointment->appointmentServices()->whereNotIn('id', $keepIds)->delete();
        });

        session()->flash('status', 'Cita guardada correctamente.');

        $this->redirectRoute('panel.appointments.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.appointments.form', [
            'title' => $this->appointment ? 'Editar cita' : 'Nueva cita',
            'patients' => Patient::where('active', true)->orderBy('paternal_last_name')->get(),
            'doctors' => Doctor::where('active', true)->orderBy('paternal_last_name')->get(),
            'availableServices' => Service::where('active', true)->orderBy('name')->get(),
            'statuses' => AppointmentStatus::cases(),
        ]);
    }
}

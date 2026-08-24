<?php

namespace App\Livewire\Panel\DoctorSchedules;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleException;
use App\Services\DoctorScheduleAvailability;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Form extends Component
{
    public Doctor $doctor;

    /** @var array<int, array{day_of_week: int, start_time: string, end_time: string, active: bool}> */
    public array $week = [];

    /** @var array<int, array{id: ?int, date: string, is_day_off: bool, start_time: ?string, end_time: ?string, notes: string}> */
    public array $exceptions = [];

    public function mount(Doctor $doctor): void
    {
        $this->doctor = $doctor;

        $this->authorize('viewAny', DoctorSchedule::class);

        $user = auth()->user();

        if ($user->hasRole('Medico') && $user->doctor_id !== $doctor->id) {
            abort(403);
        }

        $existing = $doctor->schedules()->get()->keyBy('day_of_week');

        $this->week = collect(range(1, 7))->map(function (int $day) use ($existing) {
            $schedule = $existing->get($day);

            return [
                'day_of_week' => $day,
                'start_time' => $schedule ? Carbon::parse($schedule->start_time)->format('H:i') : '08:00',
                'end_time' => $schedule ? Carbon::parse($schedule->end_time)->format('H:i') : '17:00',
                'active' => $schedule?->active ?? false,
            ];
        })->all();

        $this->loadExceptions();
    }

    public function addException(): void
    {
        $this->exceptions[] = [
            'id' => null,
            'date' => now()->addDay()->toDateString(),
            'is_day_off' => false,
            'start_time' => '08:00',
            'end_time' => '17:00',
            'notes' => '',
        ];
    }

    public function removeException(int $index): void
    {
        unset($this->exceptions[$index]);
        $this->exceptions = array_values($this->exceptions);
    }

    public function saveWeek(): void
    {
        abort_unless(auth()->user()->hasRole('Administrador'), 403);

        $data = $this->validate([
            'week' => ['array', 'size:7'],
            'week.*.day_of_week' => ['required', 'integer', 'between:1,7'],
            'week.*.start_time' => ['required', 'date_format:H:i'],
            'week.*.end_time' => ['required', 'date_format:H:i'],
            'week.*.active' => ['boolean'],
        ])['week'];

        foreach ($data as $index => $row) {
            if ($row['active'] && $row['end_time'] <= $row['start_time']) {
                $this->addError("week.{$index}.end_time", 'La hora de fin debe ser posterior a la de inicio.');
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        DB::transaction(function () use ($data) {
            foreach ($data as $row) {
                $this->doctor->schedules()->updateOrCreate(
                    ['day_of_week' => $row['day_of_week']],
                    [
                        'start_time' => $row['start_time'],
                        'end_time' => $row['end_time'],
                        'active' => $row['active'],
                    ],
                );
            }
        });

        session()->flash('status', 'Horario guardado correctamente.');
        $this->flashAffected($this->doctor);

        $this->redirectRoute('panel.doctor-schedules.index', navigate: true);
    }

    public function saveExceptions(): void
    {
        $data = $this->validate([
            'exceptions' => ['array'],
            'exceptions.*.id' => ['nullable', 'integer'],
            'exceptions.*.date' => ['required', 'date', 'after_or_equal:today'],
            'exceptions.*.is_day_off' => ['boolean'],
            'exceptions.*.start_time' => ['nullable', 'date_format:H:i'],
            'exceptions.*.end_time' => ['nullable', 'date_format:H:i'],
            'exceptions.*.notes' => ['nullable', 'string', 'max:255'],
        ])['exceptions'];

        $seenDates = [];

        foreach ($data as $index => $row) {
            if (! $row['is_day_off']) {
                if (! $row['start_time'] || ! $row['end_time']) {
                    $this->addError("exceptions.{$index}.start_time", 'Indica la hora de inicio y fin, o marca "Día libre".');

                    continue;
                }

                if ($row['end_time'] <= $row['start_time']) {
                    $this->addError("exceptions.{$index}.end_time", 'La hora de fin debe ser posterior a la de inicio.');

                    continue;
                }
            }

            if (isset($seenDates[$row['date']])) {
                $this->addError("exceptions.{$index}.date", 'Ya hay una excepción para esta fecha.');

                continue;
            }

            $seenDates[$row['date']] = true;
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        DB::transaction(function () use ($data) {
            $keepIds = collect($data)->pluck('id')->filter()->all();

            // Delete removed rows first so a new row can reuse the same date
            // freed up by a deletion within the same (doctor_id, date) unique index.
            $this->doctor->scheduleExceptions()
                ->where('date', '>=', today())
                ->whereNotIn('id', $keepIds)
                ->get()
                ->each(function (DoctorScheduleException $exception) {
                    $this->authorize('delete', $exception);
                    $exception->delete();
                });

            foreach ($data as $row) {
                $existing = ! empty($row['id']) ? DoctorScheduleException::find($row['id']) : null;

                $this->authorize($existing ? 'update' : 'create', $existing ?? DoctorScheduleException::class);

                $payload = [
                    'doctor_id' => $this->doctor->id,
                    'date' => $row['date'],
                    'is_day_off' => (bool) $row['is_day_off'],
                    'start_time' => $row['is_day_off'] ? null : $row['start_time'],
                    'end_time' => $row['is_day_off'] ? null : $row['end_time'],
                    'notes' => $row['notes'] ?: null,
                ];

                if ($existing) {
                    $existing->update($payload);
                } else {
                    DoctorScheduleException::create($payload);
                }
            }
        });

        session()->flash('status', 'Excepciones guardadas correctamente.');
        $this->flashAffected($this->doctor);

        $this->redirectRoute('panel.doctor-schedules.edit', ['doctor' => $this->doctor], navigate: true);
    }

    private function loadExceptions(): void
    {
        $this->exceptions = $this->doctor->scheduleExceptions()
            ->where('date', '>=', today())
            ->orderBy('date')
            ->get()
            ->map(fn (DoctorScheduleException $exception) => [
                'id' => $exception->id,
                'date' => $exception->date->toDateString(),
                'is_day_off' => $exception->is_day_off,
                'start_time' => $exception->start_time ? Carbon::parse($exception->start_time)->format('H:i') : null,
                'end_time' => $exception->end_time ? Carbon::parse($exception->end_time)->format('H:i') : null,
                'notes' => (string) $exception->notes,
            ])
            ->all();
    }

    private function flashAffected(Doctor $doctor, ?string $onlyDate = null): void
    {
        $affected = app(DoctorScheduleAvailability::class)->affectedAppointments($doctor, $onlyDate);

        if ($affected->isEmpty()) {
            return;
        }

        $lines = $affected->map(fn ($appointment) => sprintf(
            '%s %s – %s',
            $appointment->scheduled_at->format('d/m'),
            $appointment->scheduled_at->format('H:i'),
            $appointment->patient?->fullName() ?? 'Paciente',
        ))->all();

        session()->flash('warning', sprintf(
            '%d cita(s) quedan fuera del horario del médico: %s',
            count($lines),
            implode('; ', $lines),
        ));
    }

    public function render(): View
    {
        return view('livewire.panel.doctor-schedules.form', [
            'title' => 'Horario de '.$this->doctor->fullName(),
        ]);
    }
}

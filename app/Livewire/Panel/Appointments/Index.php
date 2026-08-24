<?php

namespace App\Livewire\Panel\Appointments;

use App\Models\Appointment;
use App\Models\Doctor;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.panel')]
class Index extends Component
{
    private const MONTHS = [
        'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
        'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
    ];

    private const WEEKDAYS_SHORT = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

    private const WEEKDAYS_LONG = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];

    private const DEFAULT_START_HOUR = 7;

    private const DEFAULT_END_HOUR = 20;

    private const HOUR_HEIGHT = 56;

    #[Url]
    public string $calView = 'month';

    #[Url]
    public string $date = '';

    #[Url]
    public ?int $doctor_id = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Appointment::class);

        $this->date = $this->date ?: now()->toDateString();
    }

    public function setView(string $view): void
    {
        if (in_array($view, ['month', 'week', 'day'], true)) {
            $this->calView = $view;
        }
    }

    public function goToday(): void
    {
        $this->date = now()->toDateString();
    }

    public function previous(): void
    {
        $this->date = $this->shift(-1)->toDateString();
    }

    public function next(): void
    {
        $this->date = $this->shift(1)->toDateString();
    }

    public function showDay(string $date): void
    {
        $this->date = $date;
        $this->calView = 'day';
    }

    private function shift(int $direction): Carbon
    {
        $current = Carbon::parse($this->date);

        return match ($this->calView) {
            'month' => $direction > 0 ? $current->addMonthNoOverflow() : $current->subMonthNoOverflow(),
            'week' => $direction > 0 ? $current->addWeek() : $current->subWeek(),
            default => $direction > 0 ? $current->addDay() : $current->subDay(),
        };
    }

    public function render(): View
    {
        $reference = Carbon::parse($this->date);

        $data = match ($this->calView) {
            'week' => $this->renderWeek($reference),
            'day' => $this->renderDay($reference),
            default => $this->renderMonth($reference),
        };

        return view('livewire.panel.appointments.index', array_merge([
            'title' => 'Citas',
            'doctors' => Doctor::orderBy('paternal_last_name')->get(),
        ], $data));
    }

    private function appointmentsBetween(Carbon $start, Carbon $end): Collection
    {
        return Appointment::query()
            ->with(['patient', 'doctor'])
            ->whereBetween('scheduled_at', [$start, $end])
            ->when($this->doctor_id, fn ($query) => $query->where('doctor_id', $this->doctor_id))
            ->orderBy('scheduled_at')
            ->get();
    }

    private function renderMonth(Carbon $reference): array
    {
        $monthStart = $reference->copy()->startOfMonth();
        $gridStart = $monthStart->copy()->subDays($monthStart->dayOfWeekIso - 1);

        $monthEnd = $reference->copy()->endOfMonth();
        $gridEnd = $monthEnd->copy()->addDays(7 - $monthEnd->dayOfWeekIso);

        $appointments = $this->appointmentsBetween($gridStart->copy()->startOfDay(), $gridEnd->copy()->endOfDay())
            ->groupBy(fn (Appointment $appointment) => $appointment->scheduled_at->toDateString());

        $weeks = [];
        $cursor = $gridStart->copy();

        while ($cursor->lte($gridEnd)) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                $week[] = [
                    'date' => $cursor->copy(),
                    'inMonth' => $cursor->month === $reference->month,
                    'isToday' => $cursor->isToday(),
                    'appointments' => $appointments->get($cursor->toDateString(), collect()),
                ];

                $cursor->addDay();
            }

            $weeks[] = $week;
        }

        return [
            'weeks' => $weeks,
            'weekdayLabels' => self::WEEKDAYS_SHORT,
            'periodLabel' => ucfirst(self::MONTHS[$reference->month - 1].' '.$reference->year),
        ];
    }

    private function renderWeek(Carbon $reference): array
    {
        $weekStart = $reference->copy()->subDays($reference->dayOfWeekIso - 1)->startOfDay();
        $weekEnd = $weekStart->copy()->addDays(6)->endOfDay();

        $appointments = $this->appointmentsBetween($weekStart, $weekEnd);

        [$startHour, $endHour] = $this->hourBounds($appointments);

        $byDay = $appointments->groupBy(fn (Appointment $appointment) => $appointment->scheduled_at->toDateString());

        $days = [];
        $cursor = $weekStart->copy();

        for ($i = 0; $i < 7; $i++) {
            $days[] = [
                'date' => $cursor->copy(),
                'isToday' => $cursor->isToday(),
                'label' => self::WEEKDAYS_SHORT[$i],
                'events' => $this->layoutEvents($byDay->get($cursor->toDateString(), collect()), $startHour),
            ];

            $cursor->addDay();
        }

        $sameMonth = $weekStart->month === $weekEnd->month;

        $periodLabel = $sameMonth
            ? "{$weekStart->day} – {$weekEnd->day} de ".self::MONTHS[$weekStart->month - 1].' de '.$weekStart->year
            : "{$weekStart->day} de ".self::MONTHS[$weekStart->month - 1].' – '."{$weekEnd->day} de ".self::MONTHS[$weekEnd->month - 1].' de '.$weekEnd->year;

        return [
            'days' => $days,
            'hours' => range($startHour, $endHour - 1),
            'hourHeight' => self::HOUR_HEIGHT,
            'gridHeight' => ($endHour - $startHour) * self::HOUR_HEIGHT,
            'periodLabel' => ucfirst($periodLabel),
        ];
    }

    private function renderDay(Carbon $reference): array
    {
        $dayStart = $reference->copy()->startOfDay();
        $dayEnd = $reference->copy()->endOfDay();

        $appointments = $this->appointmentsBetween($dayStart, $dayEnd);

        [$startHour, $endHour] = $this->hourBounds($appointments);

        $periodLabel = self::WEEKDAYS_LONG[$reference->dayOfWeekIso - 1]
            .' '.$reference->day
            .' de '.self::MONTHS[$reference->month - 1]
            .' de '.$reference->year;

        return [
            'dayDate' => $reference->copy(),
            'events' => $this->layoutEvents($appointments, $startHour),
            'hours' => range($startHour, $endHour - 1),
            'hourHeight' => self::HOUR_HEIGHT,
            'gridHeight' => ($endHour - $startHour) * self::HOUR_HEIGHT,
            'periodLabel' => ucfirst($periodLabel),
        ];
    }

    private function hourBounds(Collection $appointments): array
    {
        $startHour = self::DEFAULT_START_HOUR;
        $endHour = self::DEFAULT_END_HOUR;

        foreach ($appointments as $appointment) {
            $startHour = min($startHour, $appointment->scheduled_at->hour);

            $end = $appointment->endsAt();
            $endHour = max($endHour, $end->minute > 0 ? $end->hour + 1 : $end->hour);
        }

        return [$startHour, min($endHour, 24)];
    }

    private function layoutEvents(Collection $appointments, int $startHour): Collection
    {
        $sorted = $appointments->sortBy(fn (Appointment $appointment) => $appointment->scheduled_at)->values();

        $columnEnds = [];
        $events = [];

        foreach ($sorted as $appointment) {
            $start = $appointment->scheduled_at;
            $end = $appointment->endsAt();

            $startMinutes = ($start->hour * 60 + $start->minute) - ($startHour * 60);
            $durationMinutes = max($start->diffInMinutes($end), 20);

            $column = null;

            foreach ($columnEnds as $index => $endTime) {
                if ($start->gte($endTime)) {
                    $column = $index;
                    break;
                }
            }

            if ($column === null) {
                $column = count($columnEnds);
            }

            $columnEnds[$column] = $end;

            $events[] = [
                'appointment' => $appointment,
                'top' => round($startMinutes * (self::HOUR_HEIGHT / 60)),
                'height' => max(round($durationMinutes * (self::HOUR_HEIGHT / 60)), 22),
                'column' => $column,
            ];
        }

        $totalColumns = max(count($columnEnds), 1);

        return collect($events)->map(function (array $event) use ($totalColumns) {
            $event['totalColumns'] = $totalColumns;

            return $event;
        });
    }
}

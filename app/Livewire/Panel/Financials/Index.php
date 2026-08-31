<?php

namespace App\Livewire\Panel\Financials;

use App\Enums\ServiceCategory;
use App\Models\Doctor;
use App\Models\RevenueSplit;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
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

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public ?int $doctor_id = null;

    #[Url]
    public ?int $service_id = null;

    public function mount(): void
    {
        $this->authorize('viewAny', RevenueSplit::class);

        $this->from = $this->from ?: now()->startOfMonth()->toDateString();
        $this->to = $this->to ?: now()->toDateString();

        $activeStudyServiceIds = Service::where('category', ServiceCategory::Study)
            ->where('active', true)
            ->orderBy('name')
            ->pluck('id');

        if ($this->service_id === null || ! $activeStudyServiceIds->contains($this->service_id)) {
            $this->service_id = $activeStudyServiceIds->first();
        }
    }

    public function render(): View
    {
        $consultations = $this->monthlyStackedTotals(ServiceCategory::Consultation);
        $studies = $this->monthlyStackedTotals(ServiceCategory::Study);
        $studySeries = $this->studyServiceMonthlySeries();

        $this->dispatch(
            'financials-chart-updated',
            consultations: $consultations,
            studies: $studies,
            study: $studySeries,
        );

        return view('livewire.panel.financials.index', [
            'title' => 'Financiero',
            'doctors' => Doctor::orderBy('paternal_last_name')->get(),
            'studyServices' => Service::where('category', ServiceCategory::Study)
                ->where('active', true)
                ->orderBy('name')
                ->get(),
            'consultationCount' => $this->completedCount(ServiceCategory::Consultation),
            'studyCount' => $this->completedCount(ServiceCategory::Study),
        ]);
    }

    private function revenueSplitsQuery(): Builder
    {
        $from = Carbon::parse($this->from)->startOfDay();
        $to = Carbon::parse($this->to)->endOfDay();

        return RevenueSplit::query()
            ->whereBetween('completed_at', [$from, $to])
            ->when($this->doctor_id, fn ($query) => $query->where('doctor_id', $this->doctor_id));
    }

    /**
     * Inclusive list of 'Y-m' keys spanning the selected range, so charts
     * don't silently skip months with zero activity.
     */
    private function monthKeys(): array
    {
        $cursor = Carbon::parse($this->from)->startOfMonth();
        $end = Carbon::parse($this->to)->startOfMonth();

        $months = [];
        while ($cursor->lte($end)) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonthNoOverflow();
        }

        return $months;
    }

    private function monthLabel(string $key): string
    {
        [$year, $month] = explode('-', $key);

        return ucfirst(self::MONTHS[(int) $month - 1]).' '.$year;
    }

    private function monthlyStackedTotals(ServiceCategory $category): array
    {
        $rows = $this->revenueSplitsQuery()
            ->where('category', $category)
            ->get(['completed_at', 'doctor_amount', 'clinic_amount', 'referral_amount']);

        $byMonth = $rows->groupBy(fn (RevenueSplit $row) => $row->completed_at->format('Y-m'));

        return collect($this->monthKeys())
            ->map(function (string $key) use ($byMonth) {
                $group = $byMonth->get($key, collect());

                return [
                    'label' => $this->monthLabel($key),
                    'doctor' => (float) $group->sum('doctor_amount'),
                    'clinic' => (float) $group->sum('clinic_amount'),
                    'referral' => (float) $group->sum('referral_amount'),
                ];
            })
            ->values()
            ->all();
    }

    private function studyServiceMonthlySeries(): array
    {
        if (! $this->service_id) {
            return [];
        }

        $rows = $this->revenueSplitsQuery()
            ->where('service_id', $this->service_id)
            ->get(['completed_at', 'price']);

        $byMonth = $rows->groupBy(fn (RevenueSplit $row) => $row->completed_at->format('Y-m'));

        return collect($this->monthKeys())
            ->map(function (string $key) use ($byMonth) {
                $group = $byMonth->get($key, collect());

                return [
                    'label' => $this->monthLabel($key),
                    'amount' => (float) $group->sum('price'),
                ];
            })
            ->values()
            ->all();
    }

    private function completedCount(ServiceCategory $category): int
    {
        return $this->revenueSplitsQuery()->where('category', $category)->count();
    }
}

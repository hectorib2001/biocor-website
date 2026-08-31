<?php

namespace Tests\Feature\Panel;

use App\Enums\ServiceCategory;
use App\Livewire\Panel\Financials\Index;
use App\Models\Doctor;
use App\Models\RevenueSplit;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class FinancialsTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_registrador_cannot_view_financials(): void
    {
        $this->loginAs('Registrador');

        $this->get(route('panel.financials.index'))->assertForbidden();
    }

    public function test_financiero_can_view_financials_with_seeded_data(): void
    {
        $this->loginAs('Financiero');

        RevenueSplit::factory()->count(3)->create([
            'category' => ServiceCategory::Consultation,
            'completed_at' => now(),
        ]);

        $component = Livewire::test(Index::class)->assertOk();

        $this->assertSame(3, $component->viewData('consultationCount'));
    }

    public function test_date_range_filter_excludes_rows_outside_range(): void
    {
        $this->loginAs('Administrador');

        RevenueSplit::factory()->create(['category' => ServiceCategory::Consultation, 'completed_at' => now()]);
        RevenueSplit::factory()->create(['category' => ServiceCategory::Consultation, 'completed_at' => now()->subMonths(3)]);

        $component = Livewire::test(Index::class)
            ->set('from', now()->startOfMonth()->toDateString())
            ->set('to', now()->toDateString());

        $this->assertSame(1, $component->viewData('consultationCount'));
    }

    public function test_doctor_filter_narrows_the_query(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        RevenueSplit::factory()->create(['category' => ServiceCategory::Consultation, 'doctor_id' => $doctor->id, 'completed_at' => now()]);
        RevenueSplit::factory()->create(['category' => ServiceCategory::Consultation, 'completed_at' => now()]);

        $component = Livewire::test(Index::class)->set('doctor_id', $doctor->id);

        $this->assertSame(1, $component->viewData('consultationCount'));
    }

    public function test_study_service_filter_narrows_the_time_series(): void
    {
        $this->loginAs('Administrador');

        $serviceA = Service::factory()->create(['category' => ServiceCategory::Study, 'active' => true]);
        $serviceB = Service::factory()->create(['category' => ServiceCategory::Study, 'active' => true]);

        RevenueSplit::factory()->study()->create(['service_id' => $serviceA->id, 'price' => 100, 'completed_at' => now()]);
        RevenueSplit::factory()->study()->create(['service_id' => $serviceB->id, 'price' => 250, 'completed_at' => now()]);

        $component = Livewire::test(Index::class)->set('service_id', $serviceA->id);

        $component->assertDispatched('financials-chart-updated', function ($name, $params) {
            return collect($params['study'])->sum('amount') == 100;
        });
    }

    public function test_defaults_to_current_month_range_and_first_active_study_service(): void
    {
        $this->loginAs('Administrador');

        $service = Service::factory()->create(['category' => ServiceCategory::Study, 'active' => true, 'name' => 'AAA primero']);

        Livewire::test(Index::class)
            ->assertSet('from', now()->startOfMonth()->toDateString())
            ->assertSet('to', now()->toDateString())
            ->assertSet('service_id', $service->id);
    }

    public function test_stale_service_id_from_url_falls_back_to_an_active_service(): void
    {
        $this->loginAs('Administrador');

        $activeService = Service::factory()->create(['category' => ServiceCategory::Study, 'active' => true, 'name' => 'AAA active']);
        $inactiveService = Service::factory()->create(['category' => ServiceCategory::Study, 'active' => false, 'name' => 'ZZZ inactive']);

        // Simulates loading the page with ?service_id=<inactive> in the URL
        // (e.g. a bookmarked link, or the service was deactivated after the link was shared).
        Livewire::withQueryParams(['service_id' => $inactiveService->id])
            ->test(Index::class)
            ->assertSet('service_id', $activeService->id);
    }
}

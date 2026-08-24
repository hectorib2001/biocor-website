<?php

namespace Tests\Feature\Panel;

use App\Livewire\Panel\DoctorSchedules\Form;
use App\Livewire\Panel\DoctorSchedules\Index;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleException;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\ActsAsPanelRole;
use Tests\TestCase;

class DoctorSchedulesCrudTest extends TestCase
{
    use ActsAsPanelRole, RefreshDatabase;

    public function test_index_lists_only_doctors_with_a_schedule(): void
    {
        $this->loginAs('Administrador');

        $withSchedule = Doctor::factory()->create();
        DoctorSchedule::factory()->create(['doctor_id' => $withSchedule->id, 'day_of_week' => 1]);

        $withoutSchedule = Doctor::factory()->create();

        Livewire::test(Index::class)
            ->assertSee($withSchedule->fullName())
            ->assertDontSee($withoutSchedule->fullName());
    }

    public function test_administrador_can_save_the_week_schedule(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        $component = Livewire::test(Form::class, ['doctor' => $doctor]);

        foreach (range(0, 6) as $index) {
            $component->set("week.{$index}.active", true);
            $component->set("week.{$index}.start_time", '08:00');
            $component->set("week.{$index}.end_time", '17:00');
        }

        $component->call('saveWeek')->assertHasNoErrors();

        $this->assertSame(7, DoctorSchedule::where('doctor_id', $doctor->id)->count());
        $this->assertSame(7, DoctorSchedule::where('doctor_id', $doctor->id)->where('active', true)->count());
    }

    public function test_saving_the_week_schedule_twice_does_not_duplicate_rows(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        $save = function () use ($doctor) {
            $component = Livewire::test(Form::class, ['doctor' => $doctor]);
            foreach (range(0, 6) as $index) {
                $component->set("week.{$index}.active", true);
            }
            $component->call('saveWeek');
        };

        $save();
        $save();

        $this->assertSame(7, DoctorSchedule::where('doctor_id', $doctor->id)->count());
    }

    public function test_registrador_cannot_save_the_week_schedule(): void
    {
        $this->loginAs('Registrador');

        $doctor = Doctor::factory()->create();

        $this->withoutExceptionHandling();
        $this->expectException(HttpException::class);

        Livewire::test(Form::class, ['doctor' => $doctor])->call('saveWeek');
    }

    public function test_medico_cannot_view_another_doctors_schedule(): void
    {
        $ownDoctor = Doctor::factory()->create();
        $otherDoctor = Doctor::factory()->create();

        $this->loginAs('Medico', ['doctor_id' => $ownDoctor->id]);

        $this->get(route('panel.doctor-schedules.edit', $otherDoctor))->assertForbidden();
    }

    public function test_medico_can_add_a_day_off_exception_for_their_own_doctor(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Medico', ['doctor_id' => $doctor->id]);

        Livewire::test(Form::class, ['doctor' => $doctor])
            ->call('addException')
            ->set('exceptions.0.date', now()->addDays(3)->toDateString())
            ->set('exceptions.0.is_day_off', true)
            ->call('saveExceptions')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('doctor_schedule_exceptions', [
            'doctor_id' => $doctor->id,
            'is_day_off' => true,
            'start_time' => null,
        ]);
    }

    public function test_registrador_cannot_save_exceptions(): void
    {
        $doctor = Doctor::factory()->create();
        $this->loginAs('Registrador');

        $this->withoutExceptionHandling();
        $this->expectException(AuthorizationException::class);

        Livewire::test(Form::class, ['doctor' => $doctor])
            ->call('addException')
            ->set('exceptions.0.date', now()->addDays(3)->toDateString())
            ->set('exceptions.0.is_day_off', true)
            ->call('saveExceptions');
    }

    public function test_exception_date_must_be_today_or_later(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        Livewire::test(Form::class, ['doctor' => $doctor])
            ->call('addException')
            ->set('exceptions.0.date', now()->subDay()->toDateString())
            ->set('exceptions.0.is_day_off', true)
            ->call('saveExceptions')
            ->assertHasErrors('exceptions.0.date');
    }

    public function test_exception_without_day_off_requires_hours(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        Livewire::test(Form::class, ['doctor' => $doctor])
            ->call('addException')
            ->set('exceptions.0.date', now()->addDays(3)->toDateString())
            ->set('exceptions.0.is_day_off', false)
            ->set('exceptions.0.start_time', '')
            ->set('exceptions.0.end_time', '')
            ->call('saveExceptions')
            ->assertHasErrors('exceptions.0.start_time');
    }

    public function test_past_exceptions_are_not_shown_in_the_form(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        DoctorScheduleException::factory()->dayOff()->create([
            'doctor_id' => $doctor->id,
            'date' => now()->subDay()->toDateString(),
        ]);

        $component = Livewire::test(Form::class, ['doctor' => $doctor]);

        $this->assertCount(0, $component->get('exceptions'));
    }

    public function test_saving_the_week_schedule_warns_about_appointments_now_outside_hours(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();

        $monday = Carbon::parse('next monday')->setTime(9, 0);
        Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'scheduled_at' => $monday,
            'estimated_duration_minutes' => 30,
            'status' => 'scheduled',
        ]);

        $component = Livewire::test(Form::class, ['doctor' => $doctor]);

        $mondayIndex = collect($component->get('week'))->search(fn ($row) => $row['day_of_week'] === 1);

        $component
            ->set("week.{$mondayIndex}.active", true)
            ->set("week.{$mondayIndex}.start_time", '10:00')
            ->set("week.{$mondayIndex}.end_time", '17:00')
            ->call('saveWeek');

        $this->assertNotNull(session('warning'));
        $this->assertStringContainsString('cita', session('warning'));
    }

    public function test_adding_a_day_off_exception_warns_about_appointments_on_that_date(): void
    {
        $this->loginAs('Administrador');

        $doctor = Doctor::factory()->create();
        DoctorSchedule::factory()->create([
            'doctor_id' => $doctor->id,
            'day_of_week' => Carbon::parse('next monday')->dayOfWeekIso,
            'start_time' => '08:00',
            'end_time' => '17:00',
            'active' => true,
        ]);

        $monday = Carbon::parse('next monday')->setTime(9, 0);
        Appointment::factory()->create([
            'doctor_id' => $doctor->id,
            'scheduled_at' => $monday,
            'estimated_duration_minutes' => 30,
            'status' => 'scheduled',
        ]);

        Livewire::test(Form::class, ['doctor' => $doctor])
            ->call('addException')
            ->set('exceptions.0.date', $monday->toDateString())
            ->set('exceptions.0.is_day_off', true)
            ->call('saveExceptions');

        $this->assertNotNull(session('warning'));
        $this->assertStringContainsString('cita', session('warning'));
    }
}

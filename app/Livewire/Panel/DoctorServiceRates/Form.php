<?php

namespace App\Livewire\Panel\DoctorServiceRates;

use App\Enums\ServiceCategory;
use App\Models\Doctor;
use App\Models\DoctorServiceRate;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Form extends Component
{
    public ?DoctorServiceRate $rate = null;

    public ?int $doctor_id = null;

    public string $category = 'CONSULTATION';

    public ?int $service_id = null;

    public ?float $doctor_pct = null;

    public ?float $clinic_pct = null;

    public float $referral_pct = 0;

    public bool $active = true;

    public function mount(?DoctorServiceRate $rate = null): void
    {
        $this->rate = $rate;

        $this->authorize($rate ? 'update' : 'create', $rate ?? DoctorServiceRate::class);

        if ($rate) {
            $this->doctor_id = $rate->doctor_id;
            $this->category = $rate->category->value;
            $this->service_id = $rate->service_id;
            $this->doctor_pct = (float) $rate->doctor_pct;
            $this->clinic_pct = (float) $rate->clinic_pct;
            $this->referral_pct = (float) $rate->referral_pct;
            $this->active = $rate->active;
        }
    }

    public function updatedCategory(): void
    {
        if ($this->category !== ServiceCategory::Study->value) {
            $this->service_id = null;
        }
    }

    public function save(): void
    {
        $this->authorize($this->rate ? 'update' : 'create', $this->rate ?? DoctorServiceRate::class);

        $data = $this->validate([
            'doctor_id' => ['required', 'exists:doctors,id'],
            'category' => ['required', Rule::enum(ServiceCategory::class)],
            'service_id' => [
                Rule::requiredIf($this->category === ServiceCategory::Study->value),
                'nullable',
                'exists:services,id',
            ],
            'doctor_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'clinic_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'referral_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'active' => ['boolean'],
        ]);

        // Consulta rates are doctor-wide, not tied to a specific service.
        $data['service_id'] = $this->category === ServiceCategory::Study->value ? $data['service_id'] : null;

        if (round($data['doctor_pct'] + $data['clinic_pct'] + $data['referral_pct'], 2) != 100) {
            $this->addError('doctor_pct', 'Los porcentajes de médico, clínica y referido deben sumar 100.');

            return;
        }

        if ($data['active'] ?? true) {
            $duplicate = DoctorServiceRate::query()
                ->where('doctor_id', $data['doctor_id'])
                ->where('category', $data['category'])
                ->where('service_id', $data['service_id'])
                ->where('active', true)
                ->when($this->rate, fn ($query) => $query->whereKeyNot($this->rate->id))
                ->exists();

            if ($duplicate) {
                $this->addError('doctor_id', 'Ya existe una tarifa activa para este médico con esta categoría/servicio.');

                return;
            }
        }

        if ($this->rate) {
            $this->rate->update($data);
        } else {
            $this->rate = DoctorServiceRate::create($data);
        }

        session()->flash('status', 'Tarifa guardada correctamente.');

        $this->redirectRoute('panel.doctor-service-rates.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.doctor-service-rates.form', [
            'title' => $this->rate ? 'Editar tarifa' : 'Nueva tarifa',
            'doctors' => Doctor::orderBy('paternal_last_name')->get(),
            'categories' => ServiceCategory::cases(),
            'studyServices' => Service::where('category', ServiceCategory::Study)->orderBy('name')->get(),
        ]);
    }
}

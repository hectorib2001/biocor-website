<?php

namespace App\Livewire\Panel\Patients;

use App\Models\Patient;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Form extends Component
{
    public ?Patient $patient = null;

    public string $medical_record_number = '';

    public string $paternal_last_name = '';

    public string $maternal_last_name = '';

    public string $first_names = '';

    public string $national_id = '';

    public string $mobile_phone = '';

    public string $email = '';

    public string $birth_date = '';

    public string $address = '';

    public bool $active = true;

    public function mount(?Patient $patient = null): void
    {
        $this->patient = $patient;

        $this->authorize($patient ? 'update' : 'create', $patient ?? Patient::class);

        if ($patient) {
            $this->medical_record_number = $patient->medical_record_number;
            $this->paternal_last_name = $patient->paternal_last_name;
            $this->maternal_last_name = (string) $patient->maternal_last_name;
            $this->first_names = $patient->first_names;
            $this->national_id = (string) $patient->national_id;
            $this->mobile_phone = (string) $patient->mobile_phone;
            $this->email = (string) $patient->email;
            $this->birth_date = $patient->birth_date?->toDateString() ?? '';
            $this->address = (string) $patient->address;
            $this->active = $patient->active;
        }
    }

    public function save(): void
    {
        $this->authorize($this->patient ? 'update' : 'create', $this->patient ?? Patient::class);

        $data = $this->validate([
            'medical_record_number' => ['required', 'string', 'max:50', Rule::unique('patients')->ignore($this->patient?->id)],
            'paternal_last_name' => ['required', 'string', 'max:100'],
            'maternal_last_name' => ['nullable', 'string', 'max:100'],
            'first_names' => ['required', 'string', 'max:150'],
            'national_id' => ['nullable', 'string', 'max:50', Rule::unique('patients')->ignore($this->patient?->id)],
            'mobile_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'active' => ['boolean'],
        ]);

        if ($this->patient) {
            $this->patient->update($data);
        } else {
            $this->patient = Patient::create($data);
        }

        session()->flash('status', 'Paciente guardado correctamente.');

        $this->redirectRoute('panel.patients.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.patients.form', [
            'title' => $this->patient ? 'Editar paciente' : 'Nuevo paciente',
        ]);
    }
}

<?php

namespace App\Livewire\Panel\Doctors;

use App\Models\Doctor;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Form extends Component
{
    public ?Doctor $doctor = null;

    public string $license_number = '';

    public string $paternal_last_name = '';

    public string $maternal_last_name = '';

    public string $first_names = '';

    public string $specialty = '';

    public string $mobile_phone = '';

    public string $email = '';

    public bool $active = true;

    public function mount(?Doctor $doctor = null): void
    {
        $this->doctor = $doctor;

        $this->authorize($doctor ? 'update' : 'create', $doctor ?? Doctor::class);

        if ($doctor) {
            $this->license_number = (string) $doctor->license_number;
            $this->paternal_last_name = $doctor->paternal_last_name;
            $this->maternal_last_name = (string) $doctor->maternal_last_name;
            $this->first_names = $doctor->first_names;
            $this->specialty = (string) $doctor->specialty;
            $this->mobile_phone = (string) $doctor->mobile_phone;
            $this->email = (string) $doctor->email;
            $this->active = $doctor->active;
        }
    }

    public function save(): void
    {
        $this->authorize($this->doctor ? 'update' : 'create', $this->doctor ?? Doctor::class);

        $data = $this->validate([
            'license_number' => ['nullable', 'string', 'max:50', Rule::unique('doctors')->ignore($this->doctor?->id)],
            'paternal_last_name' => ['required', 'string', 'max:100'],
            'maternal_last_name' => ['nullable', 'string', 'max:100'],
            'first_names' => ['required', 'string', 'max:150'],
            'specialty' => ['nullable', 'string', 'max:150'],
            'mobile_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'active' => ['boolean'],
        ]);

        if ($this->doctor) {
            $this->doctor->update($data);
        } else {
            $this->doctor = Doctor::create($data);
        }

        session()->flash('status', 'Médico guardado correctamente.');

        $this->redirectRoute('panel.doctors.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.doctors.form', [
            'title' => $this->doctor ? 'Editar médico' : 'Nuevo médico',
        ]);
    }
}

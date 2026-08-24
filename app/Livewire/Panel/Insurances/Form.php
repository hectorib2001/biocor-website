<?php

namespace App\Livewire\Panel\Insurances;

use App\Models\Insurance;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Form extends Component
{
    public ?Insurance $insurance = null;

    public string $name = '';

    public bool $active = true;

    public function mount(?Insurance $insurance = null): void
    {
        $this->insurance = $insurance;

        $this->authorize($insurance ? 'update' : 'create', $insurance ?? Insurance::class);

        if ($insurance) {
            $this->name = $insurance->name;
            $this->active = $insurance->active;
        }
    }

    public function save(): void
    {
        $this->authorize($this->insurance ? 'update' : 'create', $this->insurance ?? Insurance::class);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('insurances', 'name')->ignore($this->insurance?->id)],
            'active' => ['boolean'],
        ]);

        if ($this->insurance) {
            $this->insurance->update($data);
        } else {
            $this->insurance = Insurance::create($data);
        }

        session()->flash('status', 'Seguro guardado correctamente.');

        $this->redirectRoute('panel.insurances.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.insurances.form', [
            'title' => $this->insurance ? 'Editar seguro' : 'Nuevo seguro',
        ]);
    }
}

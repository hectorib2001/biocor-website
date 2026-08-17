<?php

namespace App\Livewire\Panel\Services;

use App\Enums\ServiceCategory;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Form extends Component
{
    public ?Service $service = null;

    public string $name = '';

    public string $category = '';

    public string $description = '';

    public ?int $estimated_duration_minutes = null;

    public ?float $price = null;

    public bool $active = true;

    public function mount(?Service $service = null): void
    {
        $this->service = $service;

        $this->authorize($service ? 'update' : 'create', $service ?? Service::class);

        if ($service) {
            $this->name = $service->name;
            $this->category = $service->category->value;
            $this->description = (string) $service->description;
            $this->estimated_duration_minutes = $service->estimated_duration_minutes;
            $this->price = $service->price ? (float) $service->price : null;
            $this->active = $service->active;
        }
    }

    public function save(): void
    {
        $this->authorize($this->service ? 'update' : 'create', $this->service ?? Service::class);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::enum(ServiceCategory::class)],
            'description' => ['nullable', 'string'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'active' => ['boolean'],
        ]);

        if ($this->service) {
            $this->service->update($data);
        } else {
            $this->service = Service::create($data);
        }

        session()->flash('status', 'Servicio guardado correctamente.');

        $this->redirectRoute('panel.services.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.services.form', [
            'title' => $this->service ? 'Editar servicio' : 'Nuevo servicio',
            'categories' => ServiceCategory::cases(),
        ]);
    }
}

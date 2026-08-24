<?php

namespace App\Livewire\Panel\Services;

use App\Enums\ServiceCategory;
use App\Models\Insurance;
use App\Models\Service;
use App\Models\ServiceInsurancePrice;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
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

    /** @var array<int, array{id: ?int, insurance_id: ?int, price: ?float}> */
    public array $insurancePrices = [];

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

            $this->insurancePrices = $service->insurancePrices->map(fn (ServiceInsurancePrice $price) => [
                'id' => $price->id,
                'insurance_id' => $price->insurance_id,
                'price' => (float) $price->price,
            ])->all();
        }
    }

    public function addInsurancePrice(): void
    {
        $this->insurancePrices[] = ['id' => null, 'insurance_id' => null, 'price' => null];
    }

    public function removeInsurancePrice(int $index): void
    {
        unset($this->insurancePrices[$index]);
        $this->insurancePrices = array_values($this->insurancePrices);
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
            'insurancePrices' => ['array'],
            'insurancePrices.*.insurance_id' => ['required', 'distinct', 'exists:insurances,id'],
            'insurancePrices.*.price' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data) {
            if ($this->service) {
                $this->service->update([
                    'name' => $data['name'],
                    'category' => $data['category'],
                    'description' => $data['description'],
                    'estimated_duration_minutes' => $data['estimated_duration_minutes'],
                    'price' => $data['price'],
                    'active' => $data['active'],
                ]);
            } else {
                $this->service = Service::create([
                    'name' => $data['name'],
                    'category' => $data['category'],
                    'description' => $data['description'],
                    'estimated_duration_minutes' => $data['estimated_duration_minutes'],
                    'price' => $data['price'],
                    'active' => $data['active'],
                ]);
            }

            $keepIds = [];

            foreach ($data['insurancePrices'] as $row) {
                $priceRow = $this->service->insurancePrices()->updateOrCreate(
                    ['insurance_id' => $row['insurance_id']],
                    ['price' => $row['price']]
                );

                $keepIds[] = $priceRow->id;
            }

            $this->service->insurancePrices()->whereNotIn('id', $keepIds)->delete();
        });

        session()->flash('status', 'Servicio guardado correctamente.');

        $this->redirectRoute('panel.services.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.services.form', [
            'title' => $this->service ? 'Editar servicio' : 'Nuevo servicio',
            'categories' => ServiceCategory::cases(),
            'insurances' => Insurance::where('active', true)->orderBy('name')->get(),
        ]);
    }
}

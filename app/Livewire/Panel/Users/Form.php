<?php

namespace App\Livewire\Panel\Users;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('layouts.panel')]
class Form extends Component
{
    public ?User $user = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = '';

    public ?int $doctor_id = null;

    public bool $active = true;

    public function mount(?User $user = null): void
    {
        $this->user = $user;

        $this->authorize($user ? 'update' : 'create', $user ?? User::class);

        if ($user) {
            $this->name = $user->name;
            $this->email = $user->email;
            $this->role = $user->roles->first()?->name ?? '';
            $this->doctor_id = $user->doctor_id;
            $this->active = $user->active;
        }
    }

    public function save(): void
    {
        $this->authorize($this->user ? 'update' : 'create', $this->user ?? User::class);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->user?->id)],
            'password' => [$this->user ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::in(Role::pluck('name'))],
            'doctor_id' => ['required_if:role,Medico', 'nullable', 'exists:doctors,id'],
            'active' => ['boolean'],
        ]);

        $userData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'doctor_id' => $data['role'] === 'Medico' ? $data['doctor_id'] : null,
            'active' => $data['active'],
        ];

        if ($data['password']) {
            $userData['password'] = $data['password'];
        }

        if ($this->user) {
            $this->user->update($userData);
        } else {
            $this->user = User::create($userData);
        }

        $this->user->syncRoles([$data['role']]);

        session()->flash('status', 'Usuario guardado correctamente.');

        $this->redirectRoute('panel.users.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.panel.users.form', [
            'title' => $this->user ? 'Editar usuario' : 'Nuevo usuario',
            'roles' => Role::pluck('name'),
            'doctors' => Doctor::where('active', true)->orderBy('paternal_last_name')->get(),
        ]);
    }
}

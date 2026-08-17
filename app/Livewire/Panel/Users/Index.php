<?php

namespace App\Livewire\Panel\Users;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function toggleActive(User $user): void
    {
        $this->authorize('update', $user);

        $user->update(['active' => ! $user->active]);
    }

    public function render(): View
    {
        return view('livewire.panel.users.index', [
            'title' => 'Usuarios',
            'users' => User::with('roles')->orderBy('name')->paginate(15),
        ]);
    }
}

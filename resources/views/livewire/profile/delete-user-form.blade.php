<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="space-y-4">
    <header>
        <h2 class="font-semibold" style="color: var(--ink);">Eliminar cuenta</h2>
        <p class="text-sm mt-1" style="color: var(--grey);">Una vez eliminada tu cuenta, todos sus datos se borrarán de forma permanente.</p>
    </header>

    <button
        type="button"
        class="panel-btn panel-btn-danger"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Eliminar cuenta</button>

    <x-modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable>
        <form wire:submit="deleteUser" class="p-6">
            <h2 class="font-semibold" style="color: var(--ink);">¿Seguro que quieres eliminar tu cuenta?</h2>

            <p class="text-sm mt-1" style="color: var(--grey);">
                Una vez eliminada tu cuenta, todos sus datos se borrarán de forma permanente. Ingresa tu contraseña para confirmar.
            </p>

            <div class="mt-4">
                <label for="password" class="sr-only">Contraseña</label>
                <input
                    wire:model="password"
                    id="password"
                    name="password"
                    type="password"
                    class="panel-input"
                    placeholder="Contraseña"
                >
                @error('password') <p class="panel-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="mt-4 flex justify-end gap-3">
                <button type="button" class="panel-btn panel-btn-secondary" x-on:click="$dispatch('close')">
                    Cancelar
                </button>

                <button type="submit" class="panel-btn panel-btn-danger">
                    Eliminar cuenta
                </button>
            </div>
        </form>
    </x-modal>
</section>

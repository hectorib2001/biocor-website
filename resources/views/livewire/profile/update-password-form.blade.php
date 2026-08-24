<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<section>
    <header>
        <h2 class="font-semibold" style="color: var(--ink);">Actualizar contraseña</h2>
        <p class="text-sm mt-1" style="color: var(--grey);">Usa una contraseña larga y aleatoria para mantener tu cuenta segura.</p>
    </header>

    <form wire:submit="updatePassword" class="mt-4 space-y-4">
        <div>
            <label class="panel-label" for="update_password_current_password">Contraseña actual</label>
            <input wire:model="current_password" id="update_password_current_password" name="current_password" type="password" class="panel-input" autocomplete="current-password">
            @error('current_password') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="update_password_password">Nueva contraseña</label>
            <input wire:model="password" id="update_password_password" name="password" type="password" class="panel-input" autocomplete="new-password">
            @error('password') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="update_password_password_confirmation">Confirmar contraseña</label>
            <input wire:model="password_confirmation" id="update_password_password_confirmation" name="password_confirmation" type="password" class="panel-input" autocomplete="new-password">
            @error('password_confirmation') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" class="panel-btn panel-btn-primary">Guardar</button>

            <x-action-message on="password-updated">
                Guardado.
            </x-action-message>
        </div>
    </form>
</section>

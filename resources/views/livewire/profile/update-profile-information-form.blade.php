<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section>
    <header>
        <h2 class="font-semibold" style="color: var(--ink);">Datos del perfil</h2>
        <p class="text-sm mt-1" style="color: var(--grey);">Actualiza tu nombre y dirección de email.</p>
    </header>

    <form wire:submit="updateProfileInformation" class="mt-4 space-y-4">
        <div>
            <label class="panel-label" for="name">Nombre</label>
            <input wire:model="name" id="name" name="name" type="text" class="panel-input" required autofocus autocomplete="name">
            @error('name') <p class="panel-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="email">Email</label>
            <input wire:model="email" id="email" name="email" type="email" class="panel-input" required autocomplete="username">
            @error('email') <p class="panel-field-error">{{ $message }}</p> @enderror

            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2" style="color: var(--ink);">
                        Tu email no está verificado.

                        <button wire:click.prevent="sendVerification" class="underline text-sm" style="color: var(--green-700);">
                            Haz clic aquí para reenviar el email de verificación.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm" style="color: var(--green-700);">
                            Se ha enviado un nuevo enlace de verificación a tu email.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" class="panel-btn panel-btn-primary">Guardar</button>

            <x-action-message on="profile-updated">
                Guardado.
            </x-action-message>
        </div>
    </form>
</section>

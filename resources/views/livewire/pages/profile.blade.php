<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.panel')] class extends Component
{
    public string $title = 'Mi cuenta';
}; ?>

<div class="space-y-4 max-w-2xl">
    <div class="panel-card">
        <livewire:profile.update-profile-information-form />
    </div>

    <div class="panel-card">
        <livewire:profile.update-password-form />
    </div>

    <div class="panel-card">
        <livewire:profile.delete-user-form />
    </div>
</div>

<?php

namespace App\Livewire\Dash;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Profil saya')]
class EditProfile extends Component
{
    public string $name = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $current_password = '';

    public function mount(): void
    {
        $this->name = auth()->user()->name;
    }

    public function save(): void
    {
        $key = 'profile:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['current_password' => 'Terlalu banyak percobaan. Tunggu satu menit, lalu coba lagi.']);
        }

        RateLimiter::hit($key);

        $this->validate(['name' => ['required', 'string', 'max:255']] + ($this->password === '' ? [] : [
            'password' => ['string', 'confirmed', Password::defaults()],
            'current_password' => ['required', 'current_password'],
        ]));

        $user = auth()->user();
        $user->name = $this->name;

        // AuthenticateSession signs out every other session after this.
        if ($this->password !== '') {
            $user->password = $this->password;
            $user->setRememberToken(null);
        }

        $user->save();
        $this->reset('password', 'password_confirmation', 'current_password');
        $this->dispatch('notice', message: 'Profil disimpan.');
    }

    public function render(): View
    {
        return view('livewire.dash.edit-profile');
    }
}

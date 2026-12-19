<?php

namespace App\Livewire\Dash;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Pengguna')]
class UserManager extends Component
{
    use WithPagination;

    /** null: form closed, '': new user, otherwise the id being edited. */
    #[Locked]
    public ?string $editing = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'admin';

    public bool $is_active = true;

    public function create(): void
    {
        Gate::authorize('create', User::class);
        $this->close();
        $this->editing = '';
    }

    public function edit(string $id): void
    {
        $user = User::findOrFail($id);
        Gate::authorize('update', $user);
        $this->close();

        $this->editing = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role->value;
        $this->is_active = $user->is_active;
    }

    public function close(): void
    {
        $this->resetValidation();
        $this->reset('editing', 'name', 'email', 'password', 'role', 'is_active');
    }

    public function save(): void
    {
        $user = $this->editing ? User::findOrFail($this->editing) : null;
        $user ? Gate::authorize('update', $user) : Gate::authorize('create', User::class);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
        ];

        // Fields without a rule are not saved, so your own role and status cannot change.
        if (! $user || Gate::allows('changeAccess', $user)) {
            $rules += ['role' => ['required', Rule::enum(Role::class)], 'is_active' => ['boolean']];
        }

        $data = array_filter($this->validate($rules), fn ($value) => $value !== '');
        $user ? $user->update($data) : User::create($data);

        $this->close();
        $this->dispatch('notice', message: $user ? 'Pengguna disimpan.' : 'Pengguna ditambahkan.');
    }

    public function delete(string $id): void
    {
        $user = User::findOrFail($id);
        Gate::authorize('delete', $user);
        $user->delete();

        $this->close();
        $this->dispatch('notice', message: 'Pengguna dihapus.');
    }

    public function render(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('livewire.dash.user-manager', [
            'users' => User::orderBy('name')->orderBy('id')->paginate(25)->withPath(route('dash.users.index')),
            'target' => $this->editing ? User::find($this->editing) : null,
        ]);
    }
}

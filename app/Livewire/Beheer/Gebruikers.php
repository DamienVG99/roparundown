<?php

namespace App\Livewire\Beheer;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Gebruikers')]
class Gebruikers extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $role = 'redactie';

    public string $team = '';

    public string $phone = '';

    public string $password = '';

    /** Vers gemaakte inloglink: wordt één keer getoond, daarna is alleen de hash bekend. */
    public ?int $linkUserId = null;

    public ?string $link = null;

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $this->isPlaceholderEmail($user->email) ? '' : $user->email;
        $this->role = $user->role->value;
        $this->team = $user->team ?? '';
        $this->phone = $user->phone ?? '';
        $this->password = '';
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'name', 'email', 'role', 'team', 'phone', 'password');
        $this->resetValidation();
    }

    public function save(): void
    {
        $isReporter = $this->role === Role::Verslaggever->value;

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::enum(Role::class)],
            // Verslaggevers loggen in met een link; e-mail is voor hen niet nodig.
            'email' => [$isReporter ? 'nullable' : 'required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->editingId)],
            'password' => [$this->editingId || $isReporter ? 'nullable' : 'required', 'string', 'min:8'],
            'team' => ['nullable', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:40'],
        ], [], ['name' => 'naam', 'email' => 'e-mailadres', 'password' => 'wachtwoord', 'role' => 'rol']);

        $user = $this->editingId ? User::findOrFail($this->editingId) : new User;
        $user->fill([
            'name' => $this->name,
            'email' => $this->email !== '' ? $this->email : ($user->email ?: 'verslaggever-'.Str::lower(Str::random(10)).'@roparun.invalid'),
            'role' => $this->role,
            'team' => $this->team ?: null,
            'phone' => $this->phone ?: null,
        ]);
        if ($this->password !== '') {
            $user->password = $this->password;
        }
        $user->save();

        $isNewReporter = $isReporter && ! $this->editingId;
        $this->cancel();

        // Een nieuwe verslaggever heeft meteen een inloglink nodig.
        if ($isNewReporter) {
            $this->newLink($user->id);
        }
    }

    public function newLink(int $id): void
    {
        $user = User::findOrFail($id);
        abort_unless($user->role === Role::Verslaggever, 403);

        $this->linkUserId = $user->id;
        $this->link = url('/l/'.$user->issueLoginToken());
    }

    public function closeLink(): void
    {
        $this->reset('linkUserId', 'link');
    }

    public function delete(int $id): void
    {
        if ($id === auth()->id()) {
            return;
        }
        User::whereKey($id)->delete();
    }

    private function isPlaceholderEmail(string $email): bool
    {
        return str_ends_with($email, '@roparun.invalid');
    }

    public function render()
    {
        return view('livewire.beheer.gebruikers', [
            'users' => User::query()->orderBy('role')->orderBy('name')->get(),
            'roles' => Role::cases(),
            'linkUser' => $this->linkUserId ? User::find($this->linkUserId) : null,
        ]);
    }
}

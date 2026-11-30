<?php

namespace App\Livewire\Pos;

use App\Actions\User\UpdateOwnProfile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

class ProfileModal extends Component
{
    public bool $show = false;
    public string $activeTab = 'profile'; // 'profile' | 'password'

    // Basic profile fields
    public string $name = '';
    public string $username = '';
    public string $email = '';
    public string $phone = '';
    public string $address = '';

    // Password change fields
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    // Read-only info
    public bool $hasEmployeeProfile = false;
    public string $employeeNik = '';
    public int $monthlyOffDaysQuota = 0;

    #[On('open-pos-profile-modal')]
    public function open(string $tab = 'profile'): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $this->resetValidation();
        $this->activeTab = in_array($tab, ['profile', 'password'], true) ? $tab : 'profile';

        $employee = $user->employee;
        $this->name = (string) ($user->name ?? '');
        $this->username = (string) ($user->username ?? '');
        $this->email = (string) ($user->email ?? '');
        $this->phone = (string) ($employee?->phone ?? '');
        $this->address = (string) ($employee?->address ?? '');

        $this->hasEmployeeProfile = $employee !== null;
        $this->employeeNik = (string) ($employee?->nik ?? '-');
        $this->monthlyOffDaysQuota = (int) ($employee?->monthly_off_days_quota ?? 0);

        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
        $this->show = true;
    }

    public function close(): void
    {
        $this->show = false;
        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
        $this->resetValidation();
    }

    public function saveProfile(UpdateOwnProfile $action): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan akun lain.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
        ]);

        $action->execute($user, $validated);

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Profil Diperbarui',
            'body' => 'Data profil dasar Anda berhasil disimpan.',
        ]);

        $this->close();
    }

    public function savePassword(UpdateOwnProfile $action): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $this->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        try {
            $action->execute($user, [
                'current_password' => $this->current_password,
                'new_password' => $this->new_password,
            ]);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0] ?? 'Input tidak valid.');
            }
            return;
        }

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Password Diperbarui',
            'body' => 'Password akun Anda berhasil diganti.',
        ]);

        $this->close();
    }

    public function render()
    {
        return view('livewire.pos.profile-modal');
    }
}


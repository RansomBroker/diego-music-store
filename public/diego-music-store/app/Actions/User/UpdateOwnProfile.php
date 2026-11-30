<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UpdateOwnProfile
{
    /**
     * Update only basic self-profile fields (never off-day quota, salary, branch, or role).
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $userPayload = [
                'name' => trim((string) ($data['name'] ?? $user->name)),
                'username' => trim((string) ($data['username'] ?? $user->username)),
                'email' => trim((string) ($data['email'] ?? $user->email)),
            ];

            $newPassword = (string) ($data['new_password'] ?? '');
            if ($newPassword !== '') {
                $currentPassword = (string) ($data['current_password'] ?? '');
                if (! Hash::check($currentPassword, (string) $user->password)) {
                    throw ValidationException::withMessages([
                        'current_password' => 'Password saat ini tidak sesuai.',
                    ]);
                }

                $userPayload['password'] = Hash::make($newPassword);
            }

            $user->update($userPayload);

            $employee = $user->employee;
            if ($employee) {
                $employee->update([
                    'name' => $userPayload['name'],
                    'email' => $userPayload['email'],
                    'phone' => isset($data['phone']) ? trim((string) $data['phone']) : $employee->phone,
                    'address' => isset($data['address']) ? trim((string) $data['address']) : $employee->address,
                ]);
            }

            return $user->fresh(['employee']);
        });
    }
}


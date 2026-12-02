<?php

namespace App\Actions\Employee;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class CreateEmployee
{
    /**
     * Execute the action to create an employee record.
     *
     * @param  array<string, mixed>  $data
     * @return Employee
     */
    public function execute(array $data): Employee
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['branch_id']) && auth()->check()) {
                try {
                    $data['branch_id'] = \App\Helpers\BranchHelper::getActiveBranchId();
                } catch (\Throwable) {
                    // Leave null if no active branch context
                }
            }

            // Prevent duplicate Employee rows for the same user_id (e.g. auto-created when User was registered)
            if (!empty($data['user_id'])) {
                $existing = Employee::where('user_id', $data['user_id'])->first();
                if ($existing) {
                    $updatePayload = $data;
                    if (empty($updatePayload['nik'])) {
                        unset($updatePayload['nik']);
                    }
                    $existing->update($updatePayload);

                    return $existing->fresh();
                }
            }

            // Auto-generate NIK if empty
            if (empty($data['nik'])) {
                $lastId = Employee::withTrashed()->max('id') ?? 0;
                $data['nik'] = 'EMP-' . str_pad((string) ($lastId + 1), 4, '0', STR_PAD_LEFT);
            }

            return Employee::create($data);
        });
    }
}

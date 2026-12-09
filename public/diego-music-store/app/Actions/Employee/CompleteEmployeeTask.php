<?php

namespace App\Actions\Employee;

use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\EmployeeTask;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class CompleteEmployeeTask
{
    private const MAX_IMAGE_BYTES = 5242880; // 5 MB

    /**
     * Validate live camera proof photo and mark an EmployeeTask completed with server timestamp.
     *
     * @throws InvalidArgumentException
     */
    public function execute(EmployeeTask $task, string $photoDataUrl, ?int $activeBranchId = null): EmployeeTask
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        if ($task->isAnnouncement()) {
            throw new InvalidArgumentException('Informasi/Pengumuman tidak memerlukan penyelesaian tugas.');
        }

        $task->loadMissing(['employee', 'branch']);

        $isAssignedEmployee = $task->employee && (int) $task->employee->user_id === (int) $user->id;
        $hasManagePermission = PermissionHelper::can($user, 'fo.employee_tasks.edit');
        abort_unless($isAssignedEmployee || $hasManagePermission, 403);

        $taskBranchId = $task->branch_id ?: $task->employee?->branch_id;
        if ($activeBranchId !== null && $taskBranchId !== null && (int) $taskBranchId !== (int) $activeBranchId) {
            abort(403, 'Tugas karyawan ini terdaftar di cabang lain.');
        }

        if ($taskBranchId !== null) {
            $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()
                ->pluck('branches.id')
                ->map(fn ($id) => (int) $id)
                ->all();
            if ($allowedBranchIds !== [] && ! in_array((int) $taskBranchId, $allowedBranchIds, true)) {
                abort(403, 'Anda tidak memiliki akses ke cabang tugas ini.');
            }
        }

        if (! in_array($task->status, ['pending', 'rejected'], true)) {
            throw new InvalidArgumentException('Hanya tugas berstatus Pending atau Ditolak yang dapat diselesaikan.');
        }

        $decoded = $this->decodeAndValidateImage($photoDataUrl);
        $branchSegment = $taskBranchId ? "branch_{$taskBranchId}" : 'branch_global';
        $relativePath = 'employee-tasks/' . $branchSegment . '/' . uniqid('task_' . $task->id . '_', true) . '.' . $decoded['extension'];

        return DB::transaction(function () use ($task, $taskBranchId, $relativePath, $decoded): EmployeeTask {
            $lockedTask = EmployeeTask::query()->lockForUpdate()->findOrFail($task->id);

            if (! in_array($lockedTask->status, ['pending', 'rejected'], true)) {
                throw new InvalidArgumentException('Hanya tugas berstatus Pending atau Ditolak yang dapat diselesaikan.');
            }

            Storage::disk('public')->put($relativePath, $decoded['binary']);

            $lockedTask->update([
                'branch_id' => $taskBranchId,
                'status' => 'completed',
                'completion_photo_path' => $relativePath,
                'completed_at' => now(),
            ]);

            // Mark linked unread task notification(s) as read only AFTER valid photo proof is saved
            $user = Auth::user();
            if ($user) {
                $user->unreadNotifications()
                    ->get()
                    ->filter(fn ($n) => (int) ($n->data['task_id'] ?? 0) === (int) $lockedTask->id)
                    ->each->markAsRead();
            }

            return $lockedTask->fresh(['employee', 'branch', 'owner']);
        });
    }

    /**
     * Validate data URI image payload and inspect decoded binary header via getimagesizefromstring.
     *
     * @return array{binary: string, extension: string, mime: string}
     *
     * @throws InvalidArgumentException
     */
    private function decodeAndValidateImage(string $photoDataUrl): array
    {
        $trimmed = trim($photoDataUrl);
        if ($trimmed === '' || preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/is', $trimmed, $matches) !== 1) {
            throw new InvalidArgumentException('Foto bukti kamera langsung wajib diambil (format JPEG/PNG/WebP valid).');
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '') {
            throw new InvalidArgumentException('Data foto bukti kamera tidak valid atau rusak.');
        }

        if (strlen($binary) > self::MAX_IMAGE_BYTES) {
            throw new InvalidArgumentException('Ukuran foto bukti kamera melebihi batas maksimal 5 MB.');
        }

        $imageInfo = @getimagesizefromstring($binary);
        if (! is_array($imageInfo) || empty($imageInfo['mime']) || ($imageInfo[0] ?? 0) <= 0 || ($imageInfo[1] ?? 0) <= 0) {
            throw new InvalidArgumentException('File bukan gambar kamera yang valid.');
        }

        $extension = match ($imageInfo['mime']) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new InvalidArgumentException('Format gambar bukti harus JPEG, PNG, atau WebP.'),
        };

        return [
            'binary' => $binary,
            'extension' => $extension,
            'mime' => $imageInfo['mime'],
        ];
    }
}


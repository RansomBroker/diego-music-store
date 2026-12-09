<?php

namespace Tests\Feature;

use App\Actions\Employee\CompleteEmployeeTask;
use App\Livewire\PosEmployeeTasks;
use App\Livewire\PosNotificationDrawer;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeTask;
use App\Models\User;
use App\Notifications\NewEmployeeTaskNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EmployeeTaskCameraCompletionTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $owner;
    private User $empUserA;
    private User $empUserB;
    private Employee $employeeA;
    private Employee $employeeB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->branchA = Branch::create(['name' => 'Cabang Alpha', 'store_name' => 'Diego Alpha', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'Cabang Beta', 'store_name' => 'Diego Beta', 'is_active' => true]);

        $perms = [
            'fo.access',
            'fo.employee_tasks.view',
            'fo.employee_tasks.create',
            'fo.employee_tasks.edit',
            'fo.employee_tasks.delete',
        ];
        foreach ($perms as $p) {
            Permission::findOrCreate($p, 'web');
        }

        $ownerRole = Role::firstOrCreate(['name' => 'task_owner_tester', 'guard_name' => 'web']);
        $ownerRole->syncPermissions($perms);

        $staffRole = Role::firstOrCreate(['name' => 'task_staff_tester', 'guard_name' => 'web']);
        $staffRole->syncPermissions(['fo.access', 'fo.employee_tasks.view']);

        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $this->empUserA = User::factory()->create(['name' => 'Budi Alpha', 'is_active' => true]);
        $this->empUserA->assignRole($staffRole);
        $this->empUserA->branches()->attach([$this->branchA->id]);

        $this->empUserB = User::factory()->create(['name' => 'Siti Beta', 'is_active' => true]);
        $this->empUserB->assignRole($staffRole);
        $this->empUserB->branches()->attach([$this->branchB->id]);

        $this->employeeA = Employee::create([
            'user_id' => $this->empUserA->id,
            'branch_id' => $this->branchA->id,
            'nik' => 'EMP-A001',
            'name' => 'Budi Alpha',
            'is_active' => true,
        ]);

        $this->employeeB = Employee::create([
            'user_id' => $this->empUserB->id,
            'branch_id' => $this->branchB->id,
            'nik' => 'EMP-B001',
            'name' => 'Siti Beta',
            'is_active' => true,
        ]);
    }

    private function makeValidJpegDataUrl(): string
    {
        // Valid 1x1 pixel PNG binary payload verified cleanly by getimagesizefromstring()
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    }

    public function test_camera_modal_blocks_gallery_file_picker_and_requires_valid_live_photo(): void
    {
        $task = EmployeeTask::create([
            'owner_id' => $this->owner->id,
            'employee_id' => $this->employeeA->id,
            'branch_id' => $this->branchA->id,
            'title' => 'Rapikan Rak Gitar Akustik',
            'status' => 'pending',
        ]);

        $this->actingAs($this->empUserA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        // Assert gallery picker / file inputs are completely absent
        $modalBlade = file_get_contents(resource_path('views/livewire/pos-employee-tasks/components/camera-completion-modal.blade.php'));
        $this->assertStringNotContainsString('<input', $modalBlade);
        $this->assertStringNotContainsString('type="file"', $modalBlade);
        $this->assertStringContainsString('navigator.mediaDevices.getUserMedia', $modalBlade);
        $this->assertStringContainsString("facingMode", $modalBlade);
        $this->assertStringContainsString("environment", $modalBlade);
        $this->assertStringContainsString('switchCamera()', $modalBlade);
        $this->assertStringContainsString('getTracks().forEach', $modalBlade);

        // Clicking markAsDone opens camera modal and keeps status as pending
        $component = Livewire::test(PosEmployeeTasks::class)
            ->call('markAsDone', $task->id)
            ->assertSet('showCameraModal', true)
            ->assertSet('completingTaskId', $task->id);

        $this->assertSame('pending', $task->fresh()->status);

        // Submitting empty photo fails cleanly and never marks completed
        $component->call('submitTaskCompletion')
            ->assertHasErrors('completionPhotoDataUrl')
            ->assertSet('showCameraModal', true);
        $this->assertSame('pending', $task->fresh()->status);

        // Submitting forged/non-image base64 payload also fails server validation
        $forgedPayload = 'data:image/jpeg;base64,' . base64_encode('NOT_A_REAL_JPEG_FILE');
        $component->set('completionPhotoDataUrl', $forgedPayload)
            ->call('submitTaskCompletion')
            ->assertHasErrors('completionPhotoDataUrl');
        $this->assertSame('pending', $task->fresh()->status);
        $this->assertNull($task->fresh()->completion_photo_path);

        // Direct action invocation without valid photo throws InvalidArgumentException
        $this->expectException(InvalidArgumentException::class);
        app(CompleteEmployeeTask::class)->execute($task->fresh(), '');
    }

    public function test_complete_employee_task_stores_branch_scoped_photo_server_timestamp_and_preview_works(): void
    {
        Storage::fake('public');

        $task = EmployeeTask::create([
            'owner_id' => $this->owner->id,
            'employee_id' => $this->employeeA->id,
            'branch_id' => $this->branchA->id,
            'title' => 'Lap & Polish Etalase',
            'status' => 'pending',
        ]);

        // Test Notification drawer redirects to camera modal instead of bypassing proof
        $this->actingAs($this->empUserA);
        session(['pos_active_branch_id' => $this->branchA->id]);
        Notification::send($this->empUserA, new NewEmployeeTaskNotification($task));
        $notifId = $this->empUserA->notifications()->firstOrFail()->id;

        Livewire::test(PosNotificationDrawer::class)
            ->call('completeTask', $notifId, $task->id)
            ->assertRedirect('/pos/employee-tasks?complete_task=' . $task->id);

        $this->assertSame('pending', $task->fresh()->status);

        // Visiting with ?complete_task={id} opens camera modal and submitting completes task with proof
        $validPhoto = $this->makeValidJpegDataUrl();

        Livewire::withQueryParams(['complete_task' => $task->id])
            ->test(PosEmployeeTasks::class)
            ->assertSet('showCameraModal', true)
            ->assertSet('completingTaskId', $task->id)
            ->set('completionPhotoDataUrl', $validPhoto)
            ->call('submitTaskCompletion')
            ->assertHasNoErrors()
            ->assertSet('showCameraModal', false);

        $task->refresh();
        $this->assertSame('completed', $task->status);
        $this->assertNotNull($task->completed_at);
        $this->assertNotNull($task->completion_photo_path);
        $this->assertStringStartsWith("employee-tasks/branch_{$this->branchA->id}/", $task->completion_photo_path);
        Storage::disk('public')->assertExists($task->completion_photo_path);

        // Owner views proof thumbnail & detail modal in Branch A
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id]);

        Livewire::test(PosEmployeeTasks::class)
            ->assertSee('Lihat Bukti')
            ->call('openPhotoPreviewModal', $task->id)
            ->assertSet('showPhotoPreviewModal', true)
            ->assertSee($task->completed_at->format('d/m/Y H:i:s') . ' WIB');
    }

    public function test_employee_tasks_and_camera_completion_are_strictly_isolated_between_branches(): void
    {
        Storage::fake('public');

        $taskA = EmployeeTask::create([
            'owner_id' => $this->owner->id,
            'employee_id' => $this->employeeA->id,
            'branch_id' => $this->branchA->id,
            'title' => 'Tugas Khusus Cabang Alpha',
            'status' => 'pending',
        ]);

        $taskB = EmployeeTask::create([
            'owner_id' => $this->owner->id,
            'employee_id' => $this->employeeB->id,
            'branch_id' => $this->branchB->id,
            'title' => 'Tugas Khusus Cabang Beta',
            'status' => 'pending',
        ]);

        // Owner viewing Branch B sees ONLY Branch B task
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchB->id]);

        Livewire::test(PosEmployeeTasks::class)
            ->assertSee('Tugas Khusus Cabang Beta')
            ->assertDontSee('Tugas Khusus Cabang Alpha');

        // Action blocks completing Branch A task when activeBranchId is Branch B
        $this->actingAs($this->empUserA);
        session(['pos_active_branch_id' => $this->branchB->id]);

        $this->expectException(HttpException::class);
        app(CompleteEmployeeTask::class)->execute($taskA, $this->makeValidJpegDataUrl(), $this->branchB->id);
    }

    public function test_global_announcement_without_selecting_employee_notifies_branch_users_and_drawer_uses_tugas_dan_informasi(): void
    {
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id]);

        Livewire::test(PosEmployeeTasks::class)
            ->call('openModal', EmployeeTask::TYPE_ANNOUNCEMENT)
            ->assertSet('taskType', EmployeeTask::TYPE_ANNOUNCEMENT)
            ->set('title', 'Briefing Pagi Cabang Alpha')
            ->set('description', 'Semua karyawan harap berkumpul pukul 08:45.')
            ->call('saveTask')
            ->assertHasNoErrors()
            ->assertSet('showModal', false);

        $announcement = EmployeeTask::where('title', 'Briefing Pagi Cabang Alpha')->firstOrFail();
        $this->assertSame(EmployeeTask::TYPE_ANNOUNCEMENT, $announcement->type);
        $this->assertNull($announcement->employee_id);
        $this->assertSame($this->branchA->id, (int) $announcement->branch_id);

        // Karyawan Cabang A menerima notifikasi Informasi di tab "Tugas & Informasi"
        $this->assertSame(1, $this->empUserA->unreadNotifications()->count());
        $notifA = $this->empUserA->unreadNotifications()->first();
        $this->assertSame('informasi', $notifA->data['type']);
        $this->assertTrue((bool) $notifA->data['is_announcement']);

        // Karyawan Cabang B TIDAK menerima notifikasi Cabang A (isolasi cabang)
        $this->assertSame(0, $this->empUserB->unreadNotifications()->count());

        // Cek render PosNotificationDrawer untuk empUserA
        $this->actingAs($this->empUserA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        Livewire::test(PosNotificationDrawer::class)
            ->assertSee('Tugas & Informasi (1)')
            ->assertSee('Briefing Pagi Cabang Alpha')
            ->assertSee('Tandai Dibaca')
            ->call('markAsRead', $notifA->id);

        $this->assertSame(0, $this->empUserA->fresh()->unreadNotifications()->count());

        // Pengumuman tidak boleh bisa diselesaikan lewat kamera
        $this->expectException(InvalidArgumentException::class);
        app(CompleteEmployeeTask::class)->execute($announcement, $this->makeValidJpegDataUrl(), $this->branchA->id);
    }

    public function test_clicking_complete_task_in_drawer_does_not_mark_notification_read_until_valid_photo_submitted(): void
    {
        Storage::fake('public');

        $task = EmployeeTask::create([
            'owner_id' => $this->owner->id,
            'employee_id' => $this->employeeA->id,
            'branch_id' => $this->branchA->id,
            'type' => EmployeeTask::TYPE_TASK,
            'title' => 'Cek Stok Senar Gitar',
            'status' => 'pending',
        ]);

        $this->actingAs($this->empUserA);
        session(['pos_active_branch_id' => $this->branchA->id]);
        Notification::send($this->empUserA, new NewEmployeeTaskNotification($task));
        $notifId = $this->empUserA->unreadNotifications()->firstOrFail()->id;

        // Klik "Selesai" di drawer -> redirect ke kamera, NOTIFIKASI TETAP UNREAD & STATUS TETAP PENDING
        Livewire::test(PosNotificationDrawer::class)
            ->call('completeTask', $notifId, $task->id)
            ->assertRedirect('/pos/employee-tasks?complete_task=' . $task->id);

        $this->assertSame(1, $this->empUserA->fresh()->unreadNotifications()->count());
        $this->assertSame('pending', $task->fresh()->status);

        // Setelah foto valid benar-benar dikirim -> baru status completed & notifikasi otomatis marked as read
        Livewire::withQueryParams(['complete_task' => $task->id])
            ->test(PosEmployeeTasks::class)
            ->assertSet('showCameraModal', true)
            ->set('completionPhotoDataUrl', $this->makeValidJpegDataUrl())
            ->call('submitTaskCompletion')
            ->assertHasNoErrors();

        $this->assertSame('completed', $task->fresh()->status);
        $this->assertSame(0, $this->empUserA->fresh()->unreadNotifications()->count());
    }
}

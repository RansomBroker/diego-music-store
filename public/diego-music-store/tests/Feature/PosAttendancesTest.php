<?php

namespace Tests\Feature;

use App\Livewire\PosAttendances;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PosAttendancesTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_attendances_component_can_render_and_clock_in(): void
    {
        Storage::fake('public');
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $branch = Branch::create([
            'name' => 'Cabang Test',
            'code' => 'CBG-TEST-02',
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $user->assignRole('karyawan');
        $user->branches()->attach($branch->id);
        $employee = $user->employee;
        $employee->update([
            'branch_id' => $branch->id,
            'nik' => 'EMP-TEST-03',
            'name' => 'Agus Sales',
            'monthly_off_days_quota' => 4,
            'is_active' => true,
        ]);

        $this->actingAs($user);

        Livewire::test(PosAttendances::class)
            ->assertStatus(200)
            ->assertSee('Presensi')
            ->set('webcamDataUrl', 'data:image/jpeg;base64,' . base64_encode('fake-webcam-image'))
            ->call('quickClockIn')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('employee_attendances', [
            'employee_id' => $employee->id,
            'status' => 'hadir',
        ]);
    }

    public function test_pos_attendances_component_can_clock_out(): void
    {
        Storage::fake('public');
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $branch = Branch::create([
            'name' => 'Cabang Test 2',
            'code' => 'CBG-TEST-03',
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $user->assignRole('karyawan');
        $user->branches()->attach($branch->id);
        $employee = $user->employee;
        $employee->update(['branch_id' => $branch->id]);

        $this->actingAs($user);

        $test = Livewire::test(PosAttendances::class)
            ->set('webcamDataUrl', 'data:image/jpeg;base64,' . base64_encode('fake-webcam-image'))
            ->call('quickClockOut');

        $test->assertHasNoErrors()
            ->assertDispatched('toast');

        $this->assertDatabaseHas('employee_attendances', [
            'employee_id' => $employee->id,
            'status' => 'hadir',
        ]);
    }

    public function test_pos_attendances_component_can_record_attendance_off_day(): void
    {
        $ownerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $branch = Branch::create([
            'name' => 'Cabang Test 3',
            'code' => 'CBG-TEST-04',
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $user->assignRole($ownerRole);
        $user->branches()->attach($branch->id);
        $employee = $user->employee;
        $employee->update(['branch_id' => $branch->id]);

        $this->actingAs($user);

        Livewire::test(PosAttendances::class)
            ->call('openRecordModal')
            ->set('selectedEmployeeId', $employee->id)
            ->set('attendanceDate', now()->format('Y-m-d'))
            ->set('status', 'off_day')
            ->set('notes', 'Izin libur jatah bulanan')
            ->call('saveRecord')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $this->assertDatabaseHas('employee_attendances', [
            'employee_id' => $employee->id,
            'status' => 'off_day',
        ]);
    }

    public function test_pos_attendances_component_can_submit_and_approve_backdate_request(): void
    {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);

        $branch = Branch::create([
            'name' => 'Cabang Test 4',
            'code' => 'CBG-TEST-05',
            'is_active' => true,
        ]);
        $ownerUser = User::factory()->create();
        $ownerUser->assignRole('owner');
        $employee = $ownerUser->employee;
        $employee->update(['branch_id' => $branch->id]);

        $this->actingAs($ownerUser);

        $yesterday = now()->subDay()->format('Y-m-d');

        Livewire::test(PosAttendances::class)
            ->call('openBackdateModal')
            ->set('backdateDate', $yesterday)
            ->set('backdateClockIn', '08:30')
            ->set('backdateClockOut', '17:00')
            ->set('backdateReason', 'Lupa clock in karena jaringan mati')
            ->call('submitBackdateRequest')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $this->assertDatabaseHas('attendance_backdate_requests', [
            'employee_id' => $employee->id,
            'status' => 'pending',
            'reason' => 'Lupa clock in karena jaringan mati',
        ]);

        $request = \App\Models\AttendanceBackdateRequest::where('employee_id', $employee->id)->first();
        $this->assertNotNull($request);

        Livewire::test(PosAttendances::class)
            ->call('processBackdateApproval', $request->id, 'approve')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $this->assertDatabaseHas('attendance_backdate_requests', [
            'id' => $request->id,
            'status' => 'approved',
        ]);

        $this->assertDatabaseHas('employee_attendances', [
            'employee_id' => $employee->id,
            'date' => $yesterday . ' 00:00:00',
            'status' => 'hadir',
            'is_backdate' => true,
        ]);
    }

    public function test_pos_attendances_component_can_switch_tabs_to_backdate_requests(): void
    {
        $ownerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $branch = Branch::create([
            'name' => 'Cabang Test 5',
            'code' => 'CBG-TEST-06',
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $user->assignRole($ownerRole);
        $user->branches()->attach($branch->id);
        $employee = $user->employee;
        $employee->update(['branch_id' => $branch->id]);

        \App\Models\AttendanceBackdateRequest::create([
            'employee_id' => $employee->id,
            'branch_id' => $branch->id,
            'requested_date' => now()->subDay()->toDateString(),
            'clock_in' => '08:00:00',
            'clock_out' => '17:00:00',
            'reason' => 'Testing tab display',
            'status' => 'pending',
        ]);

        $this->actingAs($user);

        Livewire::test(PosAttendances::class)
            ->assertSee('Riwayat Presensi Karyawan')
            ->assertSee('Persetujuan Request Backdate')
            ->set('activeTab', 'backdate_requests')
            ->assertSee('Daftar permohonan presensi susulan')
            ->assertSee('Testing tab display');
    }

    public function test_non_manager_non_owner_record_modal_is_locked_to_self(): void
    {
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $branch = Branch::create([
            'name' => 'Cabang Toko',
            'code' => 'CBG-SELF-01',
            'is_active' => true,
        ]);

        $staff = User::factory()->create(['name' => 'Staf Satu']);
        $staff->assignRole('karyawan');
        $staff->branches()->attach($branch->id);
        $staffEmployee = $staff->employee;
        $staffEmployee->update(['branch_id' => $branch->id, 'is_active' => true]);

        $other = User::factory()->create(['name' => 'Staf Dua']);
        $other->assignRole('karyawan');
        $other->branches()->attach($branch->id);
        $otherEmployee = $other->employee;
        $otherEmployee->update(['branch_id' => $branch->id, 'is_active' => true]);

        $this->actingAs($staff);

        Livewire::test(PosAttendances::class)
            ->call('openRecordModal')
            ->assertSet('showModal', true)
            ->assertSet('selectedEmployeeId', $staffEmployee->id)
            ->assertSee('Otomatis terpilih untuk akun Anda sendiri.')
            ->set('selectedEmployeeId', $otherEmployee->id)
            ->set('attendanceDate', now()->format('Y-m-d'))
            ->set('status', 'izin')
            ->set('notes', 'Izin pribadi')
            ->call('saveRecord')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('employee_attendances', [
            'employee_id' => $staffEmployee->id,
            'status' => 'izin',
        ]);
        $this->assertDatabaseMissing('employee_attendances', [
            'employee_id' => $otherEmployee->id,
            'status' => 'izin',
        ]);
    }

    public function test_manager_is_self_only_in_fo_and_manages_all_in_backoffice(): void
    {
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $managerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Manager Toko', 'guard_name' => 'web']);
        $managerRole->givePermissionTo([
            'fo.access',
            'fo.attendances.view',
            'fo.attendances.manage',
            'bo.access',
            'bo.attendances.view',
            'bo.attendances.manage',
        ]);

        $branch = Branch::create([
            'name' => 'Cabang Toko 2',
            'code' => 'CBG-MGR-01',
            'is_active' => true,
        ]);

        $manager = User::factory()->create(['name' => 'Bu Manager']);
        $manager->assignRole($managerRole);
        $manager->branches()->attach($branch->id);
        $managerEmp = $manager->employee;
        $managerEmp->update(['branch_id' => $branch->id, 'name' => 'Bu Manager', 'is_active' => true]);

        $staff = User::factory()->create(['name' => 'Staf Toko']);
        $staff->assignRole('karyawan');
        $staff->branches()->attach($branch->id);
        $staffEmployee = $staff->employee;
        $staffEmployee->update(['branch_id' => $branch->id, 'name' => 'Staf Toko', 'is_active' => true]);

        \App\Models\EmployeeAttendance::create([
            'employee_id' => $staffEmployee->id,
            'branch_id' => $branch->id,
            'date' => now()->format('Y-m-d'),
            'status' => 'hadir',
        ]);

        $this->actingAs($manager);

        Livewire::test(PosAttendances::class)
            ->assertDontSee('Staf Toko')
            ->call('openClockModal', 'in')
            ->assertSet('showClockModal', true)
            ->call('closeClockModal')
            ->assertSet('showClockModal', false)
            ->call('openRecordModal')
            ->assertSet('selectedEmployeeId', $managerEmp->id)
            ->assertSee('Otomatis terpilih untuk akun Anda sendiri.');

        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('backoffice'));
        Livewire::test(\App\Filament\Pages\EmployeeAttendances::class)
            ->assertStatus(200)
            ->assertSee('Staf Toko')
            ->callAction('recordAttendance', [
                'employee_id' => $staffEmployee->id,
                'date' => now()->addDay()->format('Y-m-d'),
                'status' => 'off_day',
                'notes' => 'Jadwal off dari Backoffice',
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('employee_attendances', [
            'employee_id' => $staffEmployee->id,
            'status' => 'off_day',
            'notes' => 'Jadwal off dari Backoffice',
        ]);
    }

    public function test_admin_role_with_hr_permissions_only_sees_own_data_in_employees_and_attendances(): void
    {
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions([
            'fo.access',
            'fo.employees.view',
            'fo.employees.edit',
            'fo.attendances.view',
            'fo.attendances.manage',
        ]);

        $branch = Branch::create([
            'name' => 'Cabang Toko 3',
            'code' => 'CBG-ADM-01',
            'is_active' => true,
        ]);

        $adminUser = User::factory()->create(['name' => 'Admin Toko']);
        $adminUser->assignRole($adminRole);
        $adminUser->branches()->attach($branch->id);
        $adminEmp = $adminUser->employee;
        $adminEmp->update(['branch_id' => $branch->id, 'name' => 'Admin Toko', 'is_active' => true]);

        $otherUser = User::factory()->create(['name' => 'Karyawan Lain']);
        $otherUser->assignRole('karyawan');
        $otherUser->branches()->attach($branch->id);
        $otherEmp = $otherUser->employee;
        $otherEmp->update(['branch_id' => $branch->id, 'name' => 'Karyawan Lain', 'is_active' => true]);

        \App\Models\AttendanceBackdateRequest::create([
            'employee_id' => $otherEmp->id,
            'branch_id' => $branch->id,
            'requested_date' => now()->subDay()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '17:00:00',
            'reason' => 'Backdate milik orang lain',
            'status' => 'pending',
        ]);

        $this->actingAs($adminUser);

        Livewire::test(\App\Livewire\PosEmployees::class)
            ->assertSee('Admin Toko')
            ->assertDontSee('Karyawan Lain')
            ->call('openEdit', $otherEmp->id)
            ->assertForbidden();

        Livewire::test(PosAttendances::class)
            ->set('activeTab', 'backdate_requests')
            ->assertDontSee('Backdate milik orang lain');
    }

    public function test_non_manager_only_sees_own_data_in_attendance_violations_and_payroll(): void
    {
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $staffRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'staf_lihat_hr', 'guard_name' => 'web']);
        $staffRole->syncPermissions([
            'fo.access',
            'fo.attendance_violations.view',
            'fo.payroll.view',
        ]);

        $branch = Branch::create([
            'name' => 'Cabang Toko 4',
            'code' => 'CBG-HRV-01',
            'is_active' => true,
        ]);

        $selfUser = User::factory()->create(['name' => 'Staf Sendiri']);
        $selfUser->assignRole($staffRole);
        $selfUser->branches()->attach($branch->id);
        $selfEmp = $selfUser->employee;
        $selfEmp->update(['branch_id' => $branch->id, 'name' => 'Staf Sendiri', 'is_active' => true]);

        $otherUser = User::factory()->create(['name' => 'Rekan Rahasia']);
        $otherUser->assignRole('karyawan');
        $otherUser->branches()->attach($branch->id);
        $otherEmp = $otherUser->employee;
        $otherEmp->update(['branch_id' => $branch->id, 'name' => 'Rekan Rahasia', 'is_active' => true]);

        $payroll = \App\Models\Payroll::create([
            'payroll_code' => 'PR-TEST-001',
            'branch_id' => $branch->id,
            'period' => now()->format('Y-m'),
            'status' => 'draft',
            'total_amount' => 10000000,
        ]);
        \App\Models\PayrollItem::create([
            'payroll_id' => $payroll->id,
            'employee_id' => $selfEmp->id,
            'basic_salary' => 4000000,
            'net_salary' => 4000000,
        ]);
        \App\Models\PayrollItem::create([
            'payroll_id' => $payroll->id,
            'employee_id' => $otherEmp->id,
            'basic_salary' => 6000000,
            'net_salary' => 6000000,
        ]);

        $this->actingAs($selfUser);

        Livewire::test(\App\Livewire\PosAttendanceViolations::class)
            ->assertSee('Staf Sendiri')
            ->assertDontSee('Rekan Rahasia');

        Livewire::test(\App\Livewire\PosPayrollManagement::class)
            ->assertSee('Staf Sendiri')
            ->assertDontSee('Rekan Rahasia')
            ->call('exportExcel', $payroll->id)
            ->assertForbidden();
    }
}

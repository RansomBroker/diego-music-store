/**
 * Business-Flow UAT for TASK-012 (On-Point + Full UI CRUD Evidence):
 *   1. Tab "Tugas & Informasi" di Notification Drawer -> menampilkan Pengumuman Global & Tugas nyata.
 *   2. Fix Bug Kamera Notifikasi -> klik "Selesai ✓" menutup Drawer, membuka Modal Kamera (z-index 120 menutupi sidebar & navbar), tanpa <input type="file">, belum markAsRead.
 *   3. Full UI CRUD Pengumuman Global di /pos/employee-tasks:
 *        - CREATE via tombol "Buat Informasi" -> modal tanpa pilih karyawan -> "Kirim Informasi"
 *        - EDIT via ikon Edit -> ubah judul & deskripsi -> "Simpan Perubahan" (DIBIARKAN [UAT-KEEP] di DB)
 *        - DELETE via buat [UAT-DEL] -> ikon Hapus -> modal "Konfirmasi Hapus" -> "Ya, Hapus" -> verifikasi hilang & [UAT-KEEP] tetap utuh
 */

import {
    BASE_URL,
    createUatReporter,
    loadPlaywright,
    loginFrontOffice,
    removeTempOwner,
    runLaravelPhp,
    setupTempOwner,
} from './_helpers.mjs';

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-012';
const SEED_ANN_TITLE = `[UAT-SEED][${TASK_ID}] Pengumuman Briefing Pagi Toko`;
const SEED_TASK_TITLE = `[UAT-SEED][${TASK_ID}] Cek Display Gitar Pagi`;
const KEEP_UI_INITIAL = `[UAT-KEEP][${TASK_ID}] Pengumuman UI Baru`;
const KEEP_UI_EDITED = `[UAT-KEEP][${TASK_ID}] Pengumuman UI (Edited)`;
const DEL_UI_TITLE = `[UAT-DEL][${TASK_ID}] Pengumuman Uji Hapus UI`;
const TEMP_EMP_NIK = 'UAT-EMP-012';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT On-Point + Full UI CRUD TASK-012: Pengumuman Global, Tab Tugas & Informasi & Modal Kamera',
    summary: 'Verifikasi lengkap: (1) Tab Tugas & Informasi dengan isi nyata, (2) Modal Kamera z-index 120 menutupi sidebar & navbar tanpa premature markAsRead, (3) Full UI CRUD (Create, Edit, Delete) Pengumuman Global.',
});

function cleanupTask012Data(includeKeep = false) {
    const titles = includeKeep
        ? [SEED_ANN_TITLE, SEED_TASK_TITLE, KEEP_UI_INITIAL, KEEP_UI_EDITED, DEL_UI_TITLE, `[UAT-KEEP][${TASK_ID}] Pengumuman Briefing Pagi Toko`]
        : [SEED_ANN_TITLE, SEED_TASK_TITLE, DEL_UI_TITLE, `[UAT-KEEP][${TASK_ID}] Pengumuman Briefing Pagi Toko`];
    return runLaravelPhp(`
$titles = ${JSON.stringify(titles)};
$tasks = \\App\\Models\\EmployeeTask::whereIn('title', $titles)->get();
$count = $tasks->count();
foreach ($tasks as $t) $t->delete();

\\Illuminate\\Support\\Facades\\DB::table('notifications')
    ->where(function ($q) use ($titles) {
        foreach ($titles as $title) {
            $q->orWhere('data', 'like', '%' . $title . '%');
        }
    })
    ->delete();

$emp = \\App\\Models\\Employee::withTrashed()->where('nik', '${TEMP_EMP_NIK}')->first();
if ($emp) {
    \\App\\Models\\EmployeeTask::where('employee_id', $emp->id)->delete();
    $emp->forceDelete();
}

echo json_encode(['deleted_count' => $count]);
`);
}

function seedNotificationScenario() {
    return runLaravelPhp(`
$uatUser = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
$branch = \\App\\Models\\Branch::orderBy('id')->firstOrFail();

$uatEmp = \\App\\Models\\Employee::updateOrCreate(
    ['nik' => '${TEMP_EMP_NIK}'],
    [
        'user_id' => $uatUser->id,
        'branch_id' => $branch->id,
        'name' => 'UAT Staff Tester',
        'is_active' => true,
    ]
);

$creator = \\App\\Models\\User::where('id', '!=', $uatUser->id)
    ->whereHas('roles', fn ($q) => $q->where('name', 'owner'))
    ->orderBy('id')
    ->first() ?? \\App\\Models\\User::where('id', '!=', $uatUser->id)->orderBy('id')->firstOrFail();

\\Illuminate\\Support\\Facades\\Auth::login($creator);
session(['pos_active_branch_id' => $branch->id]);

// Bersihkan KEEP UI lama agar tidak dobel
\\App\\Models\\EmployeeTask::whereIn('title', ['${KEEP_UI_INITIAL}', '${KEEP_UI_EDITED}'])->delete();

$ann = app(\\App\\Actions\\Employee\\CreateEmployeeTask::class)->execute([
    'branch_id' => $branch->id,
    'type' => 'announcement',
    'employee_id' => null,
    'title' => '${SEED_ANN_TITLE}',
    'description' => 'Seluruh staf harap kumpul briefing 10 menit sebelum buka toko.',
])->first();

$empTask = app(\\App\\Actions\\Employee\\CreateEmployeeTask::class)->execute([
    'branch_id' => $branch->id,
    'type' => 'task',
    'employee_ids' => [$uatEmp->id],
    'title' => '${SEED_TASK_TITLE}',
    'description' => 'Pastikan display gitar akustik bersih & terpasang price tag.',
])->first();

$blockedCompletion = false;
try {
    app(\\App\\Actions\\Employee\\CompleteEmployeeTask::class)->execute(
        $ann,
        'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
    );
} catch (\\InvalidArgumentException $e) {
    $blockedCompletion = true;
}

$uatUnreadCount = \\Illuminate\\Support\\Facades\\DB::table('notifications')
    ->where('notifiable_id', $uatUser->id)
    ->whereNull('read_at')
    ->count();

echo json_encode([
    'ann_id' => (int) $ann->id,
    'task_id' => (int) $empTask->id,
    'blocked_completion' => $blockedCompletion,
    'uat_unread_count' => $uatUnreadCount,
]);
`);
}

function inspectAnnouncementByTitle(title) {
    return runLaravelPhp(`
$t = \\App\\Models\\EmployeeTask::where('title', ${JSON.stringify(title)})->latest('id')->first();
echo json_encode([
    'found' => (bool) $t,
    'id' => $t ? (int) $t->id : null,
    'type' => $t ? (string) $t->type : null,
    'employee_id' => $t ? $t->employee_id : null,
    'title' => $t ? (string) $t->title : null,
    'description' => $t ? (string) ($t->description ?? '') : null,
]);
`);
}

function checkTaskNotificationStillUnread(taskId) {
    return runLaravelPhp(`
$uatUser = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first();
$unread = $uatUser ? \\Illuminate\\Support\\Facades\\DB::table('notifications')
    ->where('notifiable_id', $uatUser->id)
    ->whereNull('read_at')
    ->where('data', 'like', '%"task_id":' . ${Number(taskId)} . '%')
    ->exists() : false;
echo json_encode(['still_unread' => $unread]);
`);
}

if (rep.cleanupMode) {
    try {
        const res = cleanupTask012Data(true);
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan semua pengumuman & tugas uji TASK-012', true, `${res.deleted_count} item dihapus`);
        rep.write('passed');
        process.exit(0);
    } catch (err) {
        console.error(err);
        rep.write('failed');
        process.exit(1);
    }
}

let browser;
try {
    const t0 = Date.now();
    setupTempOwner(0);
    cleanupTask012Data(false);
    rep.step('setup', 'Siapkan user UAT + Employee sementara untuk menerima notifikasi nyata', true, 'Siap', Date.now() - t0);

    const tSeed = Date.now();
    const seed = seedNotificationScenario();
    rep.step('create_keep', 'Seed Pengumuman Global & Tugas Karyawan (notifikasi terkirim ke user UAT & pengumuman menolak kamera)', seed.uat_unread_count >= 2 && seed.blocked_completion, `ann=#${seed.ann_id}, task=#${seed.task_id}, unread=${seed.uat_unread_count}, blocked=${seed.blocked_completion}`, Date.now() - tSeed);

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginFrontOffice(page);
    rep.step('login', 'Login Front Office', true, '/pos/front-office', Date.now() - tLogin);

    // =========================================================================
    // 1. TAB "TUGAS & INFORMASI" DI DRAWER NOTIFIKASI
    // =========================================================================
    const tDrawer = Date.now();
    await page.goto(`${BASE_URL}/pos/employee-tasks`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(500);

    const tugasTabBtn = page.locator('button', { hasText: /Tugas & Informasi/i }).first();
    if (!(await tugasTabBtn.isVisible().catch(() => false))) {
        await page.locator('button:has(i.ph-bell), button[title*="Notifikasi"]').first().click();
        await tugasTabBtn.waitFor({ state: 'visible', timeout: 5000 });
    }
    await tugasTabBtn.click();
    await page.waitForTimeout(450);

    const tabText = (await tugasTabBtn.innerText()).trim();
    const annInDrawer = await page.getByText('Pengumuman Briefing Pagi Toko').first().isVisible().catch(() => false);
    const taskInDrawer = await page.getByText('Cek Display Gitar Pagi').first().isVisible().catch(() => false);
    const selesaiBtn = page.locator('button', { hasText: /Selesai/i }).first();
    const hasSelesaiBtn = await selesaiBtn.isVisible().catch(() => false);

    const shot1 = await rep.shot(page, `${TASK_ID}-01-drawer-tab-tugas-informasi.png`, '1. Tab Tugas & Informasi (2) menampilkan Pengumuman Global & Tugas Karyawan');
    rep.step('create_keep', 'Tab "Tugas & Informasi" menampilkan Pengumuman & Tugas secara nyata', annInDrawer && taskInDrawer && hasSelesaiBtn, `tab="${tabText}"`, Date.now() - tDrawer, shot1);

    // =========================================================================
    // 2. KLIK "SELESAI ✓" DARI DRAWER -> MODAL KAMERA Z-INDEX 120 MENUTUPI SIDEBAR & NAVBAR
    // =========================================================================
    const tCam = Date.now();
    await selesaiBtn.click();
    await page.waitForURL((url) => url.searchParams.has('complete_task'), { timeout: 10000 }).catch(() => {});
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(700);

    const drawerHeaderVisible = await page.getByText('Pusat Notifikasi').first().isVisible().catch(() => false);
    const camHeading = page.getByText('Ambil Foto Bukti Kamera Langsung').first();
    const cameraModalVisible = await camHeading.isVisible().catch(() => false);
    const hasFilePicker = (await page.locator('input[type="file"]').count()) > 0;
    const modalZIndex = await camHeading.evaluate((el) => {
        const overlay = el.closest('div.fixed.inset-0');
        return overlay ? parseInt(window.getComputedStyle(overlay).zIndex || '0', 10) : 0;
    });
    const notifCheck = checkTaskNotificationStillUnread(seed.task_id);

    const shot2 = await rep.shot(page, `${TASK_ID}-02-camera-modal-from-notification.png`, '2. Modal Kamera terbuka di depan (z-index 120 menutupi sidebar & navbar, tanpa galeri)');
    const camOk = !drawerHeaderVisible && cameraModalVisible && !hasFilePicker && modalZIndex >= 120 && notifCheck.still_unread;
    rep.coa({
        kind: 'db',
        label: 'Fix Modal Kamera Notifikasi (z-index 120, Drawer Tertutup, Tanpa Galeri, Unread)',
        status: camOk ? 'passed' : 'failed',
        reference: `Task #${seed.task_id}`,
        expected: 'Drawer tertutup, Modal Kamera z-index >= 120, tanpa input file, notifikasi tetap unread',
        actual: `z-index=${modalZIndex}, Drawer closed=${!drawerHeaderVisible}, FilePicker=${hasFilePicker}, Still unread=${notifCheck.still_unread}`,
        detail: 'Backdrop modal kamera menutupi seluruh layar (termasuk sidebar & navbar) dan notifikasi belum markAsRead',
    });
    rep.step('edit_keep', 'Klik Selesai di Drawer menutup Drawer & membuka Modal Kamera (z-index >= 120) di depan', camOk, `zIndex=${modalZIndex}, cameraOpen=${cameraModalVisible}, stillUnread=${notifCheck.still_unread}`, Date.now() - tCam, shot2);

    // =========================================================================
    // 3. FULL UI CRUD: CREATE PENGUMUMAN GLOBAL [UAT-KEEP] VIA TOMBOL "BUAT INFORMASI"
    // =========================================================================
    const tCreate = Date.now();
    await page.goto(`${BASE_URL}/pos/employee-tasks`, { waitUntil: 'networkidle' });
    await page.keyboard.press('Escape');
    await page.waitForTimeout(350);

    await page.getByRole('button', { name: /Buat Informasi/i }).first().click();
    const createHeading = page.getByText('Buat Informasi / Pengumuman').first();
    await createHeading.waitFor({ state: 'visible', timeout: 5000 });
    const createModal = createHeading.locator('xpath=ancestor::div[contains(@class,"rounded-3xl")]').first();

    await createModal.locator('input[type="text"]').first().fill(KEEP_UI_INITIAL);
    await createModal.locator('textarea').first().fill('Informasi global dibuat langsung lewat form UI saat UAT.');
    const hasEmployeePicker = await createModal.getByText('Tugaskan Kepada').isVisible().catch(() => false);
    const shot3 = await rep.shot(page, `${TASK_ID}-03-crud-create-informasi-modal.png`, '3. CRUD Create: Modal Buat Informasi Global (tanpa dropdown karyawan)');

    await createModal.getByRole('button', { name: /Kirim Informasi/i }).click();
    await createHeading.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForSelector(`text=${KEEP_UI_INITIAL}`, { timeout: 10000 });

    const createdDb = inspectAnnouncementByTitle(KEEP_UI_INITIAL);
    rep.step('create_keep', 'CRUD UI CREATE: Buat Pengumuman Global [UAT-KEEP] via modal Buat Informasi', !hasEmployeePicker && createdDb.found && createdDb.type === 'announcement' && createdDb.employee_id === null, `id=#${createdDb.id}, pickerHidden=${!hasEmployeePicker}`, Date.now() - tCreate, shot3);

    // =========================================================================
    // 4. FULL UI CRUD: EDIT PENGUMUMAN GLOBAL [UAT-KEEP] VIA IKON EDIT
    // =========================================================================
    const tEdit = Date.now();
    await page.waitForTimeout(450);
    const keepRowInitial = page.locator('tr', { hasText: KEEP_UI_INITIAL }).first();
    await keepRowInitial.locator('button[title="Edit Tugas"]').first().click();

    const editHeading = page.getByText('Edit Informasi').first();
    await editHeading.waitFor({ state: 'visible', timeout: 10000 });
    const editModal = editHeading.locator('xpath=ancestor::div[contains(@class,"rounded-3xl")]').first();

    await editModal.locator('input[type="text"]').first().fill(KEEP_UI_EDITED);
    await editModal.locator('textarea').first().fill('Deskripsi pengumuman global berhasil diedit via modal UI.');
    const shot4 = await rep.shot(page, `${TASK_ID}-04-crud-edit-informasi-modal.png`, '4. CRUD Edit: Modal Edit Informasi Global [UAT-KEEP]');

    await editModal.getByRole('button', { name: /Simpan Perubahan/i }).click();
    await editHeading.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForSelector(`text=${KEEP_UI_EDITED}`, { timeout: 10000 });

    const editedDb = inspectAnnouncementByTitle(KEEP_UI_EDITED);
    rep.step('edit_keep', 'CRUD UI EDIT: Update Pengumuman Global [UAT-KEEP] via modal Edit Informasi', editedDb.found && editedDb.id === createdDb.id, `id=#${editedDb.id} terupdate ke "${KEEP_UI_EDITED}"`, Date.now() - tEdit, shot4);

    rep.keptRecords.push({
        entity: 'EmployeeTask (Announcement)',
        id: editedDb.id,
        label: KEEP_UI_EDITED,
        note: 'Dibuat & diedit lewat UI, dibiarkan di DB lokal agar bisa dicek manual di FO Tugas Karyawan',
    });

    // =========================================================================
    // 5. FULL UI CRUD: CREATE & DELETE PENGUMUMAN GLOBAL [UAT-DEL] VIA UI
    // =========================================================================
    const tDel = Date.now();
    await page.waitForTimeout(450);
    await page.getByRole('button', { name: /Buat Informasi/i }).first().click();
    await createHeading.waitFor({ state: 'visible', timeout: 5000 });
    const createModal2 = createHeading.locator('xpath=ancestor::div[contains(@class,"rounded-3xl")]').first();
    await createModal2.locator('input[type="text"]').first().fill(DEL_UI_TITLE);
    await createModal2.locator('textarea').first().fill('Pengumuman sementara untuk uji hapus via modal konfirmasi UI.');
    await createModal2.getByRole('button', { name: /Kirim Informasi/i }).click();
    await createHeading.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForSelector(`text=${DEL_UI_TITLE}`, { timeout: 10000 });

    const delCreatedDb = inspectAnnouncementByTitle(DEL_UI_TITLE);
    await page.waitForTimeout(450);
    const delRow = page.locator('tr', { hasText: DEL_UI_TITLE }).first();
    await delRow.locator('button[title="Hapus Tugas"]').first().click();

    const delHeading = page.getByText('Hapus Tugas Ini?').first();
    await delHeading.waitFor({ state: 'visible', timeout: 10000 });
    const shot5 = await rep.shot(page, `${TASK_ID}-05-crud-delete-confirm-modal.png`, '5. CRUD Delete: Modal Konfirmasi Hapus Pengumuman [UAT-DEL]');

    await page.getByRole('button', { name: /Ya, Hapus/i }).first().click();
    await delHeading.waitFor({ state: 'hidden', timeout: 10000 });
    await delRow.waitFor({ state: 'detached', timeout: 10000 });
    await page.waitForTimeout(400);

    const delAfterDb = inspectAnnouncementByTitle(DEL_UI_TITLE);
    const keepStillDb = inspectAnnouncementByTitle(KEEP_UI_EDITED);
    const keepRowFinal = page.locator('tr', { hasText: KEEP_UI_EDITED }).first();
    const keepRowFinalText = (await keepRowFinal.innerText().catch(() => '')).replace(/\s+/g, ' ');
    const finalOk = !delAfterDb.found && keepStillDb.found && /INFORMASI/i.test(keepRowFinalText) && /Semua Karyawan/i.test(keepRowFinalText);

    const shot6 = await rep.shot(page, `${TASK_ID}-06-after-crud-keep-remains.png`, '6. Setelah Hapus: [UAT-DEL] hilang, [UAT-KEEP] (Edited) tetap tampil utuh');
    rep.coa({
        kind: 'db',
        label: 'CRUD DB Integrity (Create, Edit [UAT-KEEP] & Delete [UAT-DEL])',
        status: finalOk ? 'passed' : 'failed',
        reference: `Keep #${keepStillDb.id} / Del #${delCreatedDb.id}`,
        expected: '[UAT-KEEP] tetap tersimpan (type=announcement), [UAT-DEL] terhapus bersih',
        actual: `[UAT-KEEP] found=${keepStillDb.found} (type=${keepStillDb.type}), [UAT-DEL] found=${delAfterDb.found}`,
        detail: 'Seluruh operasi Create, Edit, Delete lewat UI sinkron 100% dengan database',
    });
    rep.step('delete_verify', 'CRUD UI DELETE: Hapus [UAT-DEL] via modal Konfirmasi & [UAT-KEEP] tetap tampil', finalOk, `delFound=${delAfterDb.found}, keepFound=${keepStillDb.found}`, Date.now() - tDel, shot6);

    rep.deletedRecords.push({
        entity: 'EmployeeTask (Announcement)',
        id: delCreatedDb.id,
        label: DEL_UI_TITLE,
        verified_deleted: !delAfterDb.found,
        journal_deleted: true,
        note: 'Dibuat & dihapus langsung lewat UI, terverifikasi hilang dari tabel & DB',
    });

    // =========================================================================
    // 6. OWNER REVIEW HASIL KERJA KARYAWAN (MODAL REVIEW + SETUJUI TANPA KAMERA)
    // =========================================================================
    const tReview = Date.now();
    // Simulasikan karyawan menyelesaikan tugas #seed.task_id dengan foto bukti valid -> status jadi 'completed'
    runLaravelPhp(`
$uatUser = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
\\Illuminate\\Support\\Facades\\Auth::login($uatUser);
$t = \\App\\Models\\EmployeeTask::findOrFail(${Number(seed.task_id)});
app(\\App\\Actions\\Employee\\CompleteEmployeeTask::class)->execute(
    $t,
    'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
);
echo json_encode(['completed' => true]);
`);
    await page.goto(`${BASE_URL}/pos/employee-tasks`, { waitUntil: 'networkidle' });
    await page.keyboard.press('Escape');
    await page.waitForTimeout(350);

    const completedRow = page.locator('tr', { hasText: SEED_TASK_TITLE }).first();
    await completedRow.getByRole('button', { name: /Review/i }).first().click();
    const reviewHeading = page.getByText('Review Hasil Kerja Karyawan').first();
    await reviewHeading.waitFor({ state: 'visible', timeout: 10000 });
    const hasApproveBtn = await page.getByRole('button', { name: /Setujui Tugas/i }).first().isVisible().catch(() => false);
    const hasRejectBtn = await page.getByRole('button', { name: /Tolak/i }).first().isVisible().catch(() => false);
    const shot7 = await rep.shot(page, `${TASK_ID}-07-owner-review-modal.png`, '7. Owner Review Hasil Kerja Karyawan (foto bukti + tombol Setujui/Tolak tanpa kamera)');

    await page.getByRole('button', { name: /Setujui Tugas/i }).first().click();
    await reviewHeading.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForTimeout(350);
    const approvedStatus = runLaravelPhp(`
echo json_encode(['status' => (string) \\App\\Models\\EmployeeTask::whereKey(${Number(seed.task_id)})->value('status')]);
`);
    rep.step('coa_verify', 'Owner mereview hasil kerja karyawan di Modal Review & menyetujui tugas tanpa kamera', hasApproveBtn && hasRejectBtn && approvedStatus.status === 'approved', `approveBtn=${hasApproveBtn}, rejectBtn=${hasRejectBtn}, status=${approvedStatus.status}`, Date.now() - tReview, shot7);

    rep.zeroErrorGate();
    rep.write('passed');
    console.log(`\nBUSINESS-FLOW UAT ${TASK_ID} PASSED`);
} catch (err) {
    console.error('[UAT ERROR]', err?.message || err);
    rep.write('failed');
    process.exitCode = 1;
} finally {
    if (browser) await browser.close();
    try {
        cleanupTask012Data(false);
        removeTempOwner();
    } catch (e) {
        console.error('[CLEANUP WARNING]', e?.message || e);
    }
}

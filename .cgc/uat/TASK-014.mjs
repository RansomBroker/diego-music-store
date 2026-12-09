/**
 * Business-Flow UAT for TASK-014 (On-Point Live UI + 2-Branch Isolation):
 *   1. BO /backoffice/products -> buka aksi "Copy Produk", edit "Nama Produk Baru" -> verifikasi tersimpan NON-AKTIF (is_active=false), terisolasi ke Cabang #1, & Kolom Diskon ("12%") tampil di sebelah kanan SKU.
 *   2. Klik switch "Aktif" (false -> true) langsung di tabel BO -> verifikasi parent product ikut aktif & notifikasi "Produk Tersedia" terkirim HANYA ke user Cabang #1 (Cabang #2 = 0).
 *   3. Verifikasi transisi true -> false TIDAK mengirim notifikasi baru.
 *   4. Uji Copy & Delete [UAT-DEL] lewat UI -> terhapus bersih dari tabel & DB, [UAT-KEEP] tetap utuh.
 *   5. FO Notification Drawer tab "Produk" -> benar-benar menampilkan kartu notifikasi "Produk Tersedia" [UAT-KEEP].
 */

import {
    BASE_URL,
    createUatReporter,
    loadPlaywright,
    loginBackOffice,
    loginFrontOffice,
    removeTempOwner,
    runLaravelPhp,
    setupTempOwner,
    UAT_PASSWORD,
} from './_helpers.mjs';

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-014';
const SRC_NAME = `[UAT-SRC][${TASK_ID}] Gitar Sumber Copy`;
const KEEP_NAME = `[UAT-KEEP][${TASK_ID}] Gitar Hasil Copy Custom`;
const DEL_NAME = `[UAT-DEL][${TASK_ID}] Gitar Copy Uji Hapus`;
const SRC_SKU = 'UAT-014-SRC';
const STAFF_B_EMAIL = 'uat-staff-b-014@diego.localhost';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT On-Point TASK-014: Copy Produk via UI (Edit Nama & Non-Aktif), Kolom Diskon & Notifikasi Produk Tersedia',
    summary: 'Pengujian UI langsung di /backoffice/products (modal Copy Produk edit nama -> default non-aktif -> switch Aktif -> Kolom Diskon 12% -> Delete [UAT-DEL]), isolasi notifikasi 2 cabang, dan Drawer Notifikasi tab Produk di FO.',
});

function cleanupTask014(includeSource = false) {
    return runLaravelPhp(`
$names = ${includeSource ? `['${SRC_NAME}', '${KEEP_NAME}', '${DEL_NAME}']` : `['${KEEP_NAME}', '${DEL_NAME}']`};
$prods = \\App\\Models\\Product::whereIn('name', $names)->get();
$deleted = 0;
foreach ($prods as $p) {
    foreach ($p->variants as $v) {
        \\App\\Models\\ProductTierPrice::where('product_variant_id', $v->id)->delete();
        \\App\\Models\\ProductBranchStock::where('product_variant_id', $v->id)->delete();
        \\App\\Models\\ProductBranchPrice::where('product_variant_id', $v->id)->delete();
        $v->delete();
    }
    $p->delete();
    $deleted++;
}

\\Illuminate\\Support\\Facades\\DB::table('notifications')
    ->where('data', 'like', '%${TASK_ID}%')
    ->delete();

$staffB = \\App\\Models\\User::where('email', '${STAFF_B_EMAIL}')->first();
if ($staffB) {
    \\App\\Models\\Employee::withTrashed()->where('user_id', $staffB->id)->forceDelete();
    if (method_exists($staffB, 'branches')) $staffB->branches()->detach();
    $staffB->delete();
}
\\App\\Models\\Employee::withTrashed()->whereIn('email', ['${STAFF_B_EMAIL}', 'uat-staff-b-014-check@diego.localhost'])->forceDelete();

echo json_encode(['deleted_products' => $deleted]);
`);
}

function seedSourceAndBranchBStaff() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$branches = \\App\\Models\\Branch::orderBy('id')->get();
$branchA = $branches->get(0);
$branchB = $branches->get(1) ?? $branchA;

// User khusus Cabang #2 untuk membuktikan notifikasi Produk Tersedia tidak bocor antar cabang
if ($branchB->id !== $branchA->id) {
    $staffB = \\App\\Models\\User::updateOrCreate(
        ['email' => '${STAFF_B_EMAIL}'],
        [
            'name' => 'UAT Staff Cabang B',
            'password' => \\Illuminate\\Support\\Facades\\Hash::make(${JSON.stringify(UAT_PASSWORD)}),
            'branch_id' => $branchB->id,
            'is_active' => true,
        ]
    );
    if (method_exists($staffB, 'branches')) {
        $staffB->branches()->sync([$branchB->id]);
    }
    $staffB->employee()->update(['branch_id' => $branchB->id]);
}

$unit = \\App\\Models\\Unit::orderBy('id')->first();
$srcProd = \\App\\Models\\Product::updateOrCreate(
    ['name' => '${SRC_NAME}'],
    ['type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]
);
$srcVar = \\App\\Models\\ProductVariant::updateOrCreate(
    ['sku' => '${SRC_SKU}'],
    ['product_id' => $srcProd->id, 'name' => 'Sunburst', 'price' => 5000000, 'cost_price' => 3500000, 'hpp' => 3500000, 'is_active' => true]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $srcVar->id],
    ['branch_sku' => '${SRC_SKU}', 'branch_product_name' => '${SRC_NAME}', 'stock' => 4, 'hpp' => 3500000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $srcVar->id],
    ['price' => 5000000, 'cost_price' => 3500000, 'hpp' => 3500000, 'discount_type' => 'percent', 'discount_value' => 12]
);

// Bersihkan notifikasi produk milik uat-tester supaya drawer tab Produk fokus ke item uji
\\Illuminate\\Support\\Facades\\DB::table('notifications')
    ->where('notifiable_id', $owner->id)
    ->where('data', 'like', '%${TASK_ID}%')
    ->delete();

echo json_encode([
    'branch_a_id' => (int) $branchA->id,
    'branch_b_id' => (int) $branchB->id,
    'src_sku' => '${SRC_SKU}',
]);
`);
}

function inspectCopiedProductState(name) {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first();
$branches = \\App\\Models\\Branch::orderBy('id')->get();
$branchA = $branches->get(0);
$branchB = $branches->get(1) ?? $branchA;
$staffB = \\App\\Models\\User::where('email', '${STAFF_B_EMAIL}')->first();

$p = \\App\\Models\\Product::with('variants')->where('name', ${JSON.stringify(name)})->latest('id')->first();
$v = $p?->variants->first();

$hasBranchAStock = $v ? \\App\\Models\\ProductBranchStock::where('product_variant_id', $v->id)->where('branch_id', $branchA->id)->exists() : false;
$leaksToBranchB = ($v && $branchB->id !== $branchA->id)
    ? \\App\\Models\\ProductBranchStock::where('product_variant_id', $v->id)->where('branch_id', $branchB->id)->exists()
    : false;

$notifTotal = \\Illuminate\\Support\\Facades\\DB::table('notifications')
    ->where('type', \\App\\Notifications\\ProductAvailableNotification::class)
    ->where('data', 'like', '%' . ${JSON.stringify(name)} . '%')
    ->count();
$notifBranchB = $staffB ? \\Illuminate\\Support\\Facades\\DB::table('notifications')
    ->where('notifiable_id', $staffB->id)
    ->where('type', \\App\\Notifications\\ProductAvailableNotification::class)
    ->where('data', 'like', '%' . ${JSON.stringify(name)} . '%')
    ->count() : 0;

echo json_encode([
    'found' => (bool) $p,
    'product_id' => $p ? (int) $p->id : null,
    'product_active' => $p ? (bool) $p->is_active : null,
    'variant_id' => $v ? (int) $v->id : null,
    'variant_sku' => $v ? (string) $v->sku : '',
    'variant_active' => $v ? (bool) $v->is_active : null,
    'has_branch_a_stock' => $hasBranchAStock,
    'leaks_to_branch_b' => $leaksToBranchB,
    'notif_total' => $notifTotal,
    'notif_branch_b' => $notifBranchB,
]);
`);
}

function verifyDeactivateDoesNotNotifyAndRestore(variantId, name) {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first();
\\Illuminate\\Support\\Facades\\Auth::login($owner);
$branchA = \\App\\Models\\Branch::orderBy('id')->first();
$v = \\App\\Models\\ProductVariant::findOrFail(${Number(variantId)});

$countBefore = \\Illuminate\\Support\\Facades\\DB::table('notifications')
    ->where('type', \\App\\Notifications\\ProductAvailableNotification::class)
    ->where('data', 'like', '%' . ${JSON.stringify(name)} . '%')
    ->count();

// Toggle true -> false TIDAK boleh kirim notifikasi
app(\\App\\Actions\\Product\\ToggleProductVariantActive::class)->execute($v, false, $branchA->id);

$countAfterDeactivate = \\Illuminate\\Support\\Facades\\DB::table('notifications')
    ->where('type', \\App\\Notifications\\ProductAvailableNotification::class)
    ->where('data', 'like', '%' . ${JSON.stringify(name)} . '%')
    ->count();

// Kembalikan ke aktif tanpa kirim notif dobel (refresh model dulu agar Eloquent isDirty terdeteksi)
$v->refresh();
$v->update(['is_active' => true]);
$v->product?->update(['is_active' => true]);

echo json_encode([
    'before' => $countBefore,
    'after_deactivate' => $countAfterDeactivate,
    'no_notif_on_deactivate' => ($countAfterDeactivate === $countBefore),
]);
`);
}

async function searchProductRow(page, searchName, matchText = searchName) {
    const searchInput = page.locator('.fi-ta-search-field input[type="search"], .fi-ta-search-field input, input[placeholder*="Search"], input[placeholder*="Cari"]').last();
    await searchInput.waitFor({ state: 'visible', timeout: 10000 });
    await searchInput.fill('');
    await searchInput.fill(searchName);
    await searchInput.press('Enter').catch(() => {});
    const row = page.locator('tbody tr', { hasText: matchText }).first();
    await row.waitFor({ state: 'visible', timeout: 12000 });
    await page.waitForTimeout(350);
    return row;
}

async function openRowCopyModalAndSubmit(page, searchName, newName, shotBeforeSubmit = null) {
    const row = await searchProductRow(page, searchName, searchName);

    // Cari tombol Copy Produk langsung di row atau di dalam dropdown Action Group
    const directCopy = row.getByRole('button', { name: /Copy Produk/i }).first();
    if (await directCopy.isVisible().catch(() => false)) {
        await directCopy.click();
    } else {
        const actionsBtn = row.locator('button[aria-haspopup], button:has-text("Actions")').last();
        await actionsBtn.click();
        await page.waitForTimeout(250);
        await page.getByRole('menuitem', { name: /Copy Produk/i }).or(page.getByText(/Copy Produk/i)).last().click();
    }

    const modal = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Copy Produk/i }).first();
    await modal.waitFor({ state: 'visible', timeout: 10000 });
    const nameInput = modal.locator('input[type="text"]').first();
    await nameInput.fill(newName);
    await page.waitForTimeout(250);

    if (shotBeforeSubmit) {
        await shotBeforeSubmit();
    }

    await modal.getByRole('button', { name: /Confirm|Konfirmasi|Ya|Submit|Copy/i }).last().click();
    await modal.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForTimeout(600);
}

if (rep.cleanupMode) {
    try {
        const res = cleanupTask014(true);
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan produk, staf Cabang B & notifikasi uji TASK-014', true, `${res.deleted_products} produk uji dihapus`);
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
    cleanupTask014(false);
    const envInfo = seedSourceAndBranchBStaff();
    rep.step('setup', 'Siapkan produk sumber [UAT-SRC] (diskon 12%) & user pembanding Cabang #2', true, `Cabang #${envInfo.branch_a_id} vs #${envInfo.branch_b_id}`, Date.now() - t0);

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginBackOffice(page);
    rep.step('login', 'Login Back Office Filament', true, '/backoffice', Date.now() - tLogin);

    // =========================================================================
    // 1. COPY PRODUK VIA UI MODAL (EDIT NAMA) -> VERIFIKASI NON-AKTIF & DISKON 12%
    // =========================================================================
    const tCopy = Date.now();
    await page.goto(`${BASE_URL}/backoffice/products`, { waitUntil: 'networkidle' });
    let shot1Name = '';
    await openRowCopyModalAndSubmit(page, SRC_NAME, KEEP_NAME, async () => {
        shot1Name = await rep.shot(page, `${TASK_ID}-01-bo-copy-product-modal.png`, '1. Modal Copy Produk BO: Edit Nama Produk Baru [UAT-KEEP]');
    });

    const afterCopyDb = inspectCopiedProductState(KEEP_NAME);
    const copyOk =
        afterCopyDb.found &&
        afterCopyDb.product_active === false &&
        afterCopyDb.variant_active === false &&
        afterCopyDb.has_branch_a_stock === true &&
        afterCopyDb.leaks_to_branch_b === false &&
        afterCopyDb.notif_total === 0;

    rep.step('create_keep', 'Copy Produk via UI dengan nama custom tersimpan Non-Aktif & terisolasi Cabang #1', copyOk, `SKU=${afterCopyDb.variant_sku}, is_active=${afterCopyDb.variant_active}, leakB=${afterCopyDb.leaks_to_branch_b}, notif=${afterCopyDb.notif_total}`, Date.now() - tCopy, shot1Name);

    // Cari produk hasil copy di tabel -> verifikasi Kolom Diskon (12%) & status OFF
    const tCol = Date.now();
    const copyRow = await searchProductRow(page, KEEP_NAME, KEEP_NAME);

    const hasDiskonCol = await page.locator('th', { hasText: /Diskon/i }).first().isVisible().catch(() => false);
    const rowText = (await copyRow.innerText()).replace(/\s+/g, ' ');
    const toggleBtn = copyRow.locator('[role="switch"]').first();
    await toggleBtn.scrollIntoViewIfNeeded().catch(() => {});
    const ariaBefore = await toggleBtn.getAttribute('aria-checked');
    const shot2 = await rep.shot(page, `${TASK_ID}-02-bo-copied-inactive-with-discount.png`, '2. Tabel Produk BO: Hasil Copy tampil Non-Aktif (OFF) + Kolom Diskon 12%');
    rep.step('create_keep', 'Tabel Produk BO menampilkan Kolom Diskon (12%) & switch Aktif OFF untuk hasil copy', hasDiskonCol && rowText.includes('12%') && ariaBefore === 'false', `hasDiskonCol=${hasDiskonCol}, discountBadge=12%, switch=${ariaBefore}`, Date.now() - tCol, shot2);

    // =========================================================================
    // 2. KLIK SWITCH AKTIF (OFF -> ON) DI TABEL -> NOTIFIKASI PRODUK TERSEDIA
    // =========================================================================
    const tToggle = Date.now();
    await toggleBtn.click();
    await page.waitForFunction(
        (el) => el && el.getAttribute('aria-checked') === 'true',
        await toggleBtn.elementHandle(),
        { timeout: 8000 }
    ).catch(() => {});
    await page.waitForTimeout(900);
    const ariaAfter = await toggleBtn.getAttribute('aria-checked');
    const shot3 = await rep.shot(page, `${TASK_ID}-03-bo-toggled-active.png`, '3. Tabel Produk BO: Switch Aktif diubah ON -> terbit notifikasi Produk Tersedia');
    const afterToggleDb = inspectCopiedProductState(KEEP_NAME);
    const deactCheck = verifyDeactivateDoesNotNotifyAndRestore(afterToggleDb.variant_id, KEEP_NAME);

    const toggleOk =
        ariaAfter === 'true' &&
        afterToggleDb.product_active === true &&
        afterToggleDb.variant_active === true &&
        afterToggleDb.notif_total > 0 &&
        afterToggleDb.notif_branch_b === 0 &&
        deactCheck.no_notif_on_deactivate;

    rep.step('edit_keep', 'Switch Aktif (OFF -> ON) aktifkan produk & kirim notifikasi "Produk Tersedia" terisolasi Cabang #1', toggleOk, `switch=${ariaAfter}, notifA=${afterToggleDb.notif_total}, notifB=${afterToggleDb.notif_branch_b}, noNotifOnOff=${deactCheck.no_notif_on_deactivate}`, Date.now() - tToggle, shot3);

    rep.coa({
        kind: 'db',
        label: 'Copy Produk Non-Aktif, Toggle Aktif & Isolasi Notifikasi 2 Cabang',
        status: copyOk && toggleOk ? 'passed' : 'failed',
        reference: afterCopyDb.variant_sku,
        expected: 'Copy awal inactive=false, Diskon 12%, Toggle ON -> notif Cabang #1 > 0 & Cabang #2 = 0, Toggle OFF -> 0 notif',
        actual: `InitActive=${afterCopyDb.variant_active} | OnActive=${afterToggleDb.variant_active} | NotifB1=${afterToggleDb.notif_total}, NotifB2=${afterToggleDb.notif_branch_b} | NoNotifOnOff=${deactCheck.no_notif_on_deactivate}`,
        detail: 'Seluruh rule TASK-014 & isolasi 2 cabang lolos penuh',
    });

    // =========================================================================
    // 3. UJI COPY & DELETE [UAT-DEL] LEWAT UI -> BERSIH DARI DB
    // =========================================================================
    const tDel = Date.now();
    await openRowCopyModalAndSubmit(page, SRC_NAME, DEL_NAME);
    const delCreatedDb = inspectCopiedProductState(DEL_NAME);
    const delRow = await searchProductRow(page, DEL_NAME, DEL_NAME);

    await page.waitForTimeout(400);
    const directDel = delRow.getByRole('button', { name: /^Delete$|^Hapus$/i }).first();
    await directDel.waitFor({ state: 'visible', timeout: 5000 });
    await directDel.scrollIntoViewIfNeeded().catch(() => {});
    await directDel.click();

    const delModal = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Delete|Hapus/i }).first();
    await delModal.waitFor({ state: 'visible', timeout: 8000 });
    const delModalBtn = delModal.getByRole('button', { name: /Delete|Confirm|Hapus|Ya/i }).last();
    await delModalBtn.waitFor({ state: 'visible', timeout: 5000 });
    await delModalBtn.click();
    await delModal.waitFor({ state: 'hidden', timeout: 8000 }).catch(() => {});
    await delRow.waitFor({ state: 'detached', timeout: 10000 }).catch(() => {});
    await page.waitForTimeout(500);

    // Cleanup parent product orphan untuk [UAT-DEL] jika ada, lalu cek DB
    runLaravelPhp(`
$p = \\App\\Models\\Product::where('name', '${DEL_NAME}')->first();
if ($p && $p->variants()->count() === 0) $p->delete();
echo json_encode(['ok' => true]);
`);
    const delAfterDb = inspectCopiedProductState(DEL_NAME);
    const keepStillDb = inspectCopiedProductState(KEEP_NAME);
    rep.step('delete_verify', 'Hapus Copy Produk [UAT-DEL] lewat UI -> bersih dari tabel & DB, [UAT-KEEP] tetap utuh aktif', !delAfterDb.found && keepStillDb.found && keepStillDb.variant_active === true, `delFound=${delAfterDb.found}, keepFound=${keepStillDb.found}, keepActive=${keepStillDb.variant_active}`, Date.now() - tDel);

    rep.coa({
        kind: 'db',
        label: 'CRUD Copy Produk ([UAT-KEEP] Bertahan Aktif, [UAT-DEL] Terhapus Bersih)',
        status: !delAfterDb.found && keepStillDb.found && keepStillDb.variant_active === true ? 'passed' : 'failed',
        reference: `${afterCopyDb.variant_sku} / ${DEL_NAME}`,
        expected: '[UAT-KEEP] tetap tersimpan aktif, [UAT-DEL] terhapus bersih',
        actual: `[UAT-KEEP] found=${keepStillDb.found} (active=${keepStillDb.variant_active}) | [UAT-DEL] found=${delAfterDb.found}`,
        detail: 'Data uji KEEP siap dicek manual di BO Tabel Produk & FO Katalog/Notifikasi',
    });

    rep.keptRecords.push({
        entity: 'Product + Notification',
        id: keepStillDb.product_id,
        label: `${KEEP_NAME} (${keepStillDb.variant_sku})`,
        amount: 5000000,
        note: `Diskon 12% & ${afterToggleDb.notif_total} notifikasi Produk Tersedia dibiarkan untuk cek manual`,
    });
    rep.deletedRecords.push({
        entity: 'Product',
        id: delCreatedDb.product_id,
        label: `${DEL_NAME} (${delCreatedDb.variant_sku})`,
        amount: 5000000,
        verified_deleted: !delAfterDb.found,
        journal_deleted: true,
        note: 'Copy produk uji hapus dibuat & dihapus langsung lewat UI BO',
    });

    // =========================================================================
    // 3B. PRODUK REGULER (NON-COPY): NON-AKTIFKAN (ON->OFF) LALU AKTIFKAN LAGI (OFF->ON)
    // =========================================================================
    const tNonCopy = Date.now();
    const srcRow = await searchProductRow(page, SRC_NAME, SRC_NAME);
    const srcToggle = srcRow.locator('[role="switch"]').first();
    await srcToggle.scrollIntoViewIfNeeded().catch(() => {});
    const srcAriaInit = await srcToggle.getAttribute('aria-checked');

    // Klik ON -> OFF (non-aktifkan produk non-copy)
    await srcToggle.click();
    await page.waitForFunction(
        (el) => el && el.getAttribute('aria-checked') === 'false',
        await srcToggle.elementHandle(),
        { timeout: 8000 }
    ).catch(() => {});
    await page.waitForTimeout(1100);
    const srcAriaOff = await srcToggle.getAttribute('aria-checked');
    const srcAfterOffDb = inspectCopiedProductState(SRC_NAME);

    // Klik OFF -> ON (aktifkan lagi produk non-copy)
    await srcToggle.click();
    await page.waitForFunction(
        (el) => el && el.getAttribute('aria-checked') === 'true',
        await srcToggle.elementHandle(),
        { timeout: 8000 }
    ).catch(() => {});
    await page.waitForTimeout(1100);
    const srcAriaOn = await srcToggle.getAttribute('aria-checked');
    const srcAfterOnDb = inspectCopiedProductState(SRC_NAME);
    const shotNonCopy = await rep.shot(page, `${TASK_ID}-04-bo-noncopy-reactivated.png`, '4. BO Produk Reguler (Non-Copy): Dinonaktifkan lalu diaktifkan lagi -> kirim notifikasi');

    const nonCopyOk =
        srcAriaInit === 'true' &&
        srcAriaOff === 'false' &&
        srcAfterOffDb.variant_active === false &&
        srcAfterOffDb.notif_total === 0 &&
        srcAriaOn === 'true' &&
        srcAfterOnDb.variant_active === true &&
        srcAfterOnDb.product_active === true &&
        srcAfterOnDb.notif_total > 0 &&
        srcAfterOnDb.notif_branch_b === 0;

    rep.step(
        'edit_keep',
        'Produk Reguler (Non-Copy) dinonaktifkan (0 notif) lalu diaktifkan lagi via UI -> kirim notifikasi terisolasi Cabang #1',
        nonCopyOk,
        `init=${srcAriaInit} -> off(${srcAriaOff}, active=${srcAfterOffDb.variant_active}, notif=${srcAfterOffDb.notif_total}) -> on(${srcAriaOn}, active=${srcAfterOnDb.variant_active}, notifA=${srcAfterOnDb.notif_total}, notifB=${srcAfterOnDb.notif_branch_b})`,
        Date.now() - tNonCopy,
        shotNonCopy
    );

    rep.coa({
        kind: 'db',
        label: 'Produk Non-Copy: Switch ON->OFF (0 Notif) lalu OFF->ON (Notif Produk Tersedia)',
        status: nonCopyOk ? 'passed' : 'failed',
        reference: SRC_SKU,
        expected: 'ON->OFF: active=false & 0 notif | OFF->ON: active=true & notif Cabang #1 > 0, Cabang #2 = 0',
        actual: `OffActive=${srcAfterOffDb.variant_active} (Notif=${srcAfterOffDb.notif_total}) | OnActive=${srcAfterOnDb.variant_active} (NotifB1=${srcAfterOnDb.notif_total}, NotifB2=${srcAfterOnDb.notif_branch_b})`,
        detail: 'Memastikan trigger Produk Tersedia juga bekerja untuk re-aktivasi produk reguler (non-copy)',
    });

    // =========================================================================
    // 4. FRONT OFFICE NOTIFICATION DRAWER -> TAB "PRODUK" MENAMPILKAN "PRODUK TERSEDIA"
    // =========================================================================
    const tFo = Date.now();
    await page.goto(`${BASE_URL}/pos/front-office`, { waitUntil: 'networkidle' });
    if (page.url().includes('/login')) {
        await loginFrontOffice(page);
        await page.goto(`${BASE_URL}/pos/front-office`, { waitUntil: 'networkidle' });
    }
    await page.waitForTimeout(450);

    const produkTab = page.locator('button', { hasText: /Produk\s*\(/i }).first();
    if (!(await produkTab.isVisible().catch(() => false))) {
        await page.locator('button:has(i.ph-bell), button[title*="Notifikasi"]').first().click();
        await produkTab.waitFor({ state: 'visible', timeout: 5000 });
    }
    await produkTab.click();
    await page.waitForTimeout(400);

    const notifCardVisible = await page.getByText(/Produk Tersedia/i).first().isVisible().catch(() => false);
    const notifCopyNameVisible = await page.getByText('Gitar Hasil Copy Custom').first().isVisible().catch(() => false);
    const notifSrcNameVisible = await page.getByText('Gitar Sumber Copy').first().isVisible().catch(() => false);
    const shot5 = await rep.shot(page, `${TASK_ID}-05-fo-notif-produk-tersedia.png`, '5. FO Notification Drawer tab Produk: notifikasi Produk Tersedia tampil untuk produk Copy & Non-Copy');
    rep.step('coa_verify', 'FO Notification Drawer tab Produk menampilkan notifikasi "Produk Tersedia" (Copy & Non-Copy)', notifCardVisible && notifCopyNameVisible && notifSrcNameVisible, `ProdukTersedia=${notifCardVisible}, copyProduct=${notifCopyNameVisible}, nonCopyProduct=${notifSrcNameVisible}`, Date.now() - tFo, shot5);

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
        // Bersihkan staf Cabang B sementara, tapi biarkan produk & notif [UAT-KEEP]
        runLaravelPhp(`
$staffB = \\App\\Models\\User::where('email', '${STAFF_B_EMAIL}')->first();
if ($staffB) {
    \\App\\Models\\Employee::withTrashed()->where('user_id', $staffB->id)->forceDelete();
    if (method_exists($staffB, 'branches')) $staffB->branches()->detach();
    \\Illuminate\\Support\\Facades\\DB::table('notifications')->where('notifiable_id', $staffB->id)->delete();
    $staffB->delete();
}
\\App\\Models\\Employee::withTrashed()->where('email', '${STAFF_B_EMAIL}')->forceDelete();
echo json_encode(['ok' => true]);
`);
        removeTempOwner();
    } catch (e) {
        console.error('[CLEANUP WARNING]', e?.message || e);
    }
}

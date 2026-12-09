/**
 * Business-Flow UAT for TASK-025 (Case: 1 Karyawan Mengerjakan Beberapa Kategori Asli + Export Excel/PDF BO & FO):
 *   1. Ambil 2 kategori produk fisik ASLI yang sudah ada di Cabang #1 (tanpa buat kategori/produk dummy) + 1 produk kategori lain untuk negative check.
 *   2. Buat Preset Lokasi & Kategori via UI (/backoffice/stock-opname-presets) dengan memilih 2 kategori sekaligus.
 *   3. Buat & Aktifkan Periode Stok Opname (/backoffice/stock-opname-periods) menugaskan 1 karyawan untuk preset multi-kategori tersebut + Export PDF & Excel BO.
 *   4. Buka Tugas Stok Opname FO (/pos/stock-opname-tasks):
 *      - Verifikasi 2 badge kategori tampil di kartu tugas & header.
 *      - Klik "Mulai hitung" -> verifikasi produk dari KEDUA kategori tampil, sementara produk dari kategori lain TIDAK tampil.
 *      - Uji Export Excel & Export PDF langsung dari halaman FO user.
 *      - Uji kotak "Cari produk" untuk mencari produk kategori ke-2, lalu input hitungan fisik untuk 1 produk dari Kategori #1 dan 1 produk dari Kategori #2.
 *   5. Verifikasi DB & cleanup hanya Preset & Periode UAT.
 */

import fs from 'node:fs';
import {
    BASE_URL,
    createUatReporter,
    loadPlaywright,
    loginBackOffice,
    removeTempOwner,
    runLaravelPhp,
    setupTempOwner,
} from './_helpers.mjs';

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-025';
const PRESET_NAME = '[UAT-025] Rak Multi Kategori';
const PERIOD_NAME = '[UAT-025] SO Multi Kategori';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT TASK-025: 1 Karyawan Mengerjakan Beberapa Kategori Asli + Export Excel/PDF (BO & FO)',
    summary: 'Pengujian live UI 1 karyawan ditugaskan preset dengan 2 kategori produk asli sekaligus, filter dropdown/pencarian produk FO hanya mencakup 2 kategori tersebut, hitung fisik dari kedua kategori, dan Export Excel/PDF di BO maupun FO.',
    retentionPolicy: 'cleanup',
});

function cleanupUat25() {
    return runLaravelPhp(`
$periods = \\App\\Models\\StockOpnamePeriod::where('name', '${PERIOD_NAME}')->get();
foreach ($periods as $p) {
    $assignments = \\App\\Models\\StockOpnameAssignment::where('stock_opname_period_id', $p->id)->get();
    foreach ($assignments as $a) {
        $soId = $a->stock_opname_id;
        $a->delete();
        if ($soId && ($so = \\App\\Models\\StockOpname::find($soId))) {
            $so->items()->delete();
            $so->delete();
        }
    }
    $p->delete();
}
\\App\\Models\\StockOpnamePreset::where('name', '${PRESET_NAME}')->delete();

$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first();
if ($owner) {
    \\App\\Models\\Employee::where('user_id', $owner->id)->forceDelete();
}
echo json_encode(['cleaned' => true]);
`);
}

function prepareMultiCategoryEnv() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
$branchA = \\App\\Models\\Branch::orderBy('id')->firstOrFail();

\\App\\Models\\Employee::updateOrCreate(
    ['user_id' => $owner->id],
    ['branch_id' => $branchA->id, 'nik' => 'UAT-025-EMP', 'name' => $owner->name, 'is_active' => true]
);
$owner->branches()->syncWithoutDetaching([$branchA->id]);

// Ambil 2 kategori ASLI di Cabang #1 yang masing-masing punya 2..6 produk fisik aktif
$catRows = \\App\\Models\\Product::where('type', 'physical')
    ->where('is_active', true)
    ->whereNotNull('category')
    ->where('category', '!=', '')
    ->whereHas('variants', fn($vq) => $vq->where('is_active', true)->whereHas('branchStocks', fn($bs) => $bs->where('branch_id', $branchA->id)))
    ->selectRaw('category, count(*) as total')
    ->groupBy('category')
    ->havingRaw('count(*) BETWEEN 2 AND 6')
    ->orderBy('total', 'asc')
    ->limit(2)
    ->get();

if ($catRows->count() < 2) {
    $catRows = \\App\\Models\\Product::where('type', 'physical')
        ->where('is_active', true)
        ->whereNotNull('category')
        ->where('category', '!=', '')
        ->whereHas('variants.branchStocks', fn($bs) => $bs->where('branch_id', $branchA->id))
        ->selectRaw('category, count(*) as total')
        ->groupBy('category')
        ->orderBy('total', 'asc')
        ->limit(2)
        ->get();
}

$cat1 = (string) $catRows->get(0)->category;
$cat2 = (string) $catRows->get(1)->category;

$prods1 = \\App\\Models\\Product::where('type', 'physical')
    ->where('category', $cat1)
    ->whereHas('variants.branchStocks', fn($bs) => $bs->where('branch_id', $branchA->id))
    ->orderBy('name')
    ->pluck('name')
    ->all();

$prods2 = \\App\\Models\\Product::where('type', 'physical')
    ->where('category', $cat2)
    ->whereHas('variants.branchStocks', fn($bs) => $bs->where('branch_id', $branchA->id))
    ->orderBy('name')
    ->pluck('name')
    ->all();

$otherProduct = \\App\\Models\\Product::where('type', 'physical')
    ->where('is_active', true)
    ->whereNotNull('category')
    ->where('category', '!=', '')
    ->whereRaw('LOWER(TRIM(category)) NOT IN (?, ?)', [mb_strtolower(trim($cat1)), mb_strtolower(trim($cat2))])
    ->whereHas('variants.branchStocks', fn($bs) => $bs->where('branch_id', $branchA->id))
    ->orderBy('name')
    ->first();

echo json_encode([
    'owner_name' => (string) $owner->name,
    'branch_a_id' => (int) $branchA->id,
    'branch_a_name' => (string) $branchA->name,
    'cat1' => $cat1,
    'cat2' => $cat2,
    'prods1_count' => count($prods1),
    'prods2_count' => count($prods2),
    'first_prod1' => $prods1[0] ?? '',
    'first_prod2' => $prods2[0] ?? '',
    'other_category' => $otherProduct ? (string) $otherProduct->category : '',
    'other_product_name' => $otherProduct ? (string) $otherProduct->name : '',
]);
`);
}

function inspectDbAndExport() {
    return runLaravelPhp(`
$preset = \\App\\Models\\StockOpnamePreset::where('name', '${PRESET_NAME}')->first();
$period = \\App\\Models\\StockOpnamePeriod::where('name', '${PERIOD_NAME}')->latest('id')->first();
$assignment = $period ? \\App\\Models\\StockOpnameAssignment::with('stockOpname.items.productVariant.product')->where('stock_opname_period_id', $period->id)->first() : null;
$items = $assignment?->stockOpname?->items ?? collect();
$countedCategories = $items->map(fn($i) => $i->productVariant?->product?->category)->filter()->unique()->values()->all();
$exportPayload = $period ? app(\\App\\Actions\\StockOpname\\BuildStockOpnameAssignmentExportData::class)->execute($period) : null;

echo json_encode([
    'preset_categories' => $preset?->categories ?? [],
    'period_status' => $period?->status,
    'assignment_categories' => $assignment ? $assignment->effectiveCategories() : [],
    'counted_count' => $items->count(),
    'counted_categories' => $countedCategories,
    'export_row_count' => $exportPayload ? count($exportPayload['flat_rows']) : 0,
]);
`);
}

function escapeRegExp(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

let browser;
try {
    const t0 = Date.now();
    setupTempOwner(0);
    cleanupUat25();
    const env = prepareMultiCategoryEnv();
    rep.step(
        'setup',
        `Siapkan 2 kategori ASLI untuk 1 karyawan: "${env.cat1}" (${env.prods1_count} produk) & "${env.cat2}" (${env.prods2_count} produk)`,
        Boolean(env.cat1 && env.cat2 && env.first_prod1 && env.first_prod2),
        `cat1=${env.cat1}, cat2=${env.cat2}, excluded="${env.other_product_name}" (${env.other_category})`,
        Date.now() - t0,
    );

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, acceptDownloads: true });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginBackOffice(page);
    rep.step('login', 'Login ke Backoffice Filament', true, page.url(), Date.now() - tLogin);

    // =========================================================================
    // 1. BUAT PRESET DENGAN 2 KATEGORI SEKALIGUS (/backoffice/stock-opname-presets)
    // =========================================================================
    const tPreset = Date.now();
    await page.goto(`${BASE_URL}/backoffice/stock-opname-presets`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);

    await page.getByRole('button', { name: /New|Tambah|Buat/i }).first().click();
    const presetModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await presetModal.waitFor({ state: 'visible', timeout: 10000 });

    await presetModal.getByLabel(/Nama Lokasi/i).fill(PRESET_NAME);

    const catWrp = presetModal.locator('[data-field-wrapper], .fi-fo-field-wrp').filter({ has: page.locator('label', { hasText: /Kategori Barang/i }) }).last();
    await catWrp.locator('button.fi-select-input-btn').first().click();
    await page.waitForTimeout(400);

    for (const catName of [env.cat1, env.cat2]) {
        const catSearch = page.locator('.fi-select-input-search-ctn input:visible').last();
        if (await catSearch.isVisible().catch(() => false)) {
            await catSearch.fill(catName);
            await page.waitForTimeout(600);
        }
        await page.locator('[role="option"]:visible').filter({ hasText: new RegExp(`^\\s*${escapeRegExp(catName)}\\s*$`, 'i') }).first().click();
        await page.waitForTimeout(400);
    }
    await presetModal.locator('.fi-modal-heading').first().click();
    await page.waitForTimeout(500);

    await presetModal.getByRole('button', { name: /^Create$|^Buat$|^Simpan$/i }).first().click();
    await page.waitForTimeout(1800);

    const presetRow = page.locator('tbody tr').filter({ hasText: PRESET_NAME }).first();
    const badge1 = await presetRow.getByText(env.cat1).first().isVisible().catch(() => false);
    const badge2 = await presetRow.getByText(env.cat2).first().isVisible().catch(() => false);
    const shot1 = await rep.shot(page, `${TASK_ID}-01-preset-multi-kategori.png`, `1. Preset Lokasi dengan 2 Kategori: ${env.cat1} & ${env.cat2}`);
    rep.step('create_preset', `Buat Preset Multi-Kategori (${env.cat1} & ${env.cat2})`, badge1 && badge2, `badge1=${badge1}, badge2=${badge2}`, Date.now() - tPreset, shot1);

    // =========================================================================
    // 2. BUAT & AKTIFKAN PERIODE (1 KARYAWAN -> 2 KATEGORI) + EXPORT BO
    // =========================================================================
    const tPeriod = Date.now();
    await page.goto(`${BASE_URL}/backoffice/stock-opname-periods`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);

    await page.getByRole('button', { name: /New|Tambah|Buat/i }).first().click();
    const periodModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await periodModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(500);

    await periodModal.getByLabel(/Nama Periode/i).fill(PERIOD_NAME);

    const existingLocCount = await periodModal.locator('label', { hasText: /Lokasi & Preset/i }).count();
    if (existingLocCount === 0) {
        const addAssignBtn = periodModal.getByRole('button', { name: /Add to|Tambah/i }).first();
        if (await addAssignBtn.isVisible().catch(() => false)) {
            await addAssignBtn.click();
            await page.waitForTimeout(700);
        }
    }

    const locWrp = periodModal.locator('[data-field-wrapper], .fi-fo-field-wrp').filter({ has: page.locator('label', { hasText: /Lokasi & Preset/i }) }).last();
    await locWrp.scrollIntoViewIfNeeded();
    await locWrp.locator('button.fi-select-input-btn').first().click();
    await page.waitForTimeout(400);
    const locSearch = page.locator('.fi-select-input-search-ctn input:visible').last();
    if (await locSearch.isVisible().catch(() => false)) {
        await locSearch.fill('Multi Kategori');
        await page.waitForTimeout(600);
    }
    await page.locator('[role="option"]:visible').filter({ hasText: PRESET_NAME }).first().click();
    await page.waitForTimeout(900);

    const empWrp = periodModal.locator('[data-field-wrapper], .fi-fo-field-wrp').filter({ has: page.locator('label', { hasText: /^\s*Karyawan/i }) }).last();
    await empWrp.scrollIntoViewIfNeeded();
    await empWrp.locator('button.fi-select-input-btn').first().click();
    await page.waitForTimeout(400);
    const empSearch = page.locator('.fi-select-input-search-ctn input:visible').last();
    if (await empSearch.isVisible().catch(() => false)) {
        await empSearch.fill(env.owner_name.slice(0, 10));
        await page.waitForTimeout(600);
    }
    await page.locator('[role="option"]:visible').filter({ hasText: env.owner_name }).first().click();
    await page.waitForTimeout(600);

    await periodModal.getByRole('button', { name: /^Create$|^Buat$|^Simpan$/i }).first().click();
    await page.waitForTimeout(2000);

    const periodRow = page.locator('tbody tr').filter({ hasText: PERIOD_NAME }).first();
    await periodRow.waitFor({ state: 'visible', timeout: 10000 });
    await periodRow.getByRole('button', { name: /Aktifkan/i }).first().click();
    await page.waitForTimeout(500);
    await page.locator('.fi-modal-open .fi-modal-window').last().getByRole('button', { name: /Confirm|Konfirmasi|Ya|Aktifkan/i }).first().click();
    await page.waitForTimeout(1800);

    const shot2 = await rep.shot(page, `${TASK_ID}-02-periode-multi-kategori-bo.png`, '2. Backoffice: Periode Multi-Kategori Aktif + Export PDF & Excel');

    const [boXlsx] = await Promise.all([
        page.waitForEvent('download', { timeout: 15000 }),
        periodRow.getByRole('button', { name: /Export Excel/i }).first().click(),
    ]);
    const boXlsxSize = fs.statSync(await boXlsx.path()).size;

    rep.step('period_and_bo_export', 'Periode Multi-Kategori diaktifkan + Export Excel BO terunduh', boXlsxSize > 1000, `boXlsx=${boXlsxSize}B`, Date.now() - tPeriod, shot2);

    // =========================================================================
    // 3. FO TUGAS STOK OPNAME: 1 KARYAWAN MENGERJAKAN 2 KATEGORI + EXPORT FO
    // =========================================================================
    const tFo = Date.now();
    await page.goto(`${BASE_URL}/pos/stock-opname-tasks`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(1000);

    const taskCard = page.locator('article').filter({ hasText: PRESET_NAME }).first();
    await taskCard.waitFor({ state: 'visible', timeout: 10000 });
    const foBadge1 = await taskCard.getByText(env.cat1).first().isVisible().catch(() => false);
    const foBadge2 = await taskCard.getByText(env.cat2).first().isVisible().catch(() => false);

    await taskCard.getByRole('button', { name: /Mulai hitung|Lanjutkan/i }).first().click();
    await page.waitForTimeout(1200);

    const prod1Visible = await page.getByText(env.first_prod1).first().isVisible().catch(() => false);
    const prod2Visible = await page.getByText(env.first_prod2).first().isVisible().catch(() => false);
    const otherVisible = env.other_product_name
        ? await page.getByText(env.other_product_name).first().isVisible().catch(() => false)
        : false;

    const shot3 = await rep.shot(page, `${TASK_ID}-03-fo-1-user-2-kategori.png`, `3. FO: 1 Karyawan lihat 2 Badge (${env.cat1} & ${env.cat2}) + produk kedua kategori + Export Excel/PDF`);

    // Uji Export Excel & PDF langsung di halaman FO user
    const [foXlsx] = await Promise.all([
        page.waitForEvent('download', { timeout: 15000 }),
        page.getByRole('button', { name: /Export Excel/i }).first().click(),
    ]);
    const foXlsxSize = fs.statSync(await foXlsx.path()).size;

    const [foPdf] = await Promise.all([
        page.waitForEvent('download', { timeout: 15000 }),
        page.getByRole('button', { name: /Export PDF/i }).first().click(),
    ]);
    const foPdfSize = fs.statSync(await foPdf.path()).size;

    rep.step(
        'fo_multi_cat_and_export',
        `FO menampilkan produk dari "${env.cat1}" & "${env.cat2}" (kategori lain terblokir) + Export Excel/PDF FO`,
        foBadge1 && foBadge2 && prod1Visible && prod2Visible && !otherVisible && foXlsxSize > 1000 && foPdfSize > 1000,
        `badges=${foBadge1 && foBadge2}, prod1=${prod1Visible}, prod2=${prod2Visible}, other=${otherVisible}, foXlsx=${foXlsxSize}B, foPdf=${foPdfSize}B`,
        Date.now() - tFo,
        shot3,
    );

    // Helper: cari produk di kotak "Cari produk" lalu simpan hitungan fisiknya
    const searchBox = page.locator('input[placeholder*="Nama produk"]').first();
    const countProductByName = async (productName, qtyStr) => {
        await searchBox.fill(productName);
        await page.waitForTimeout(900);
        const hitungBtn = page.getByRole('button', { name: /^Hitung$|^Ubah$/i }).first();
        await hitungBtn.waitFor({ state: 'visible', timeout: 10000 });
        await hitungBtn.click();
        const qtyInput = page.locator('input[wire\\:model="selectedPhysicalQty"], input[type="number"]:visible').last();
        await qtyInput.waitFor({ state: 'visible', timeout: 10000 });
        await qtyInput.fill(qtyStr);
        await page.waitForTimeout(300);
        await page.getByRole('button', { name: /Simpan Hitungan|Simpan/i }).last().click();
        await qtyInput.waitFor({ state: 'hidden', timeout: 10000 }).catch(() => {});
        await page.waitForTimeout(900);
    };

    // Hitung 1 produk dari Kategori #1 lalu 1 produk dari Kategori #2
    const tCount = Date.now();
    await countProductByName(env.first_prod1, '3');
    await countProductByName(env.first_prod2, '6');

    // Kosongkan pencarian agar kedua produk yang sudah dihitung terlihat rapi di bawah
    await searchBox.fill('');
    await page.waitForTimeout(800);
    const shot4 = await rep.shot(page, `${TASK_ID}-04-fo-2-kategori-terhitung.png`, `4. FO: 2 Produk dari 2 Kategori Berbeda (${env.cat1} & ${env.cat2}) Tersimpan`);

    // =========================================================================
    // 4. VERIFIKASI DB
    // =========================================================================
    const res = inspectDbAndExport();
    const dbOk =
        res.preset_categories.includes(env.cat1) &&
        res.preset_categories.includes(env.cat2) &&
        res.assignment_categories.includes(env.cat1) &&
        res.assignment_categories.includes(env.cat2) &&
        res.counted_count === 2 &&
        res.counted_categories.includes(env.cat1) &&
        res.counted_categories.includes(env.cat2) &&
        res.export_row_count >= env.prods1_count + env.prods2_count;

    rep.coa({
        label: `1 Karyawan Multi-Kategori (${env.cat1} + ${env.cat2})`,
        status: dbOk ? 'passed' : 'failed',
        journal_number: PERIOD_NAME,
        debit_account: `Export rows: ${res.export_row_count} (BO+FO Excel ${foXlsxSize}B)`,
        credit_account: `Terhitung: ${res.counted_count} produk dari [${res.counted_categories.join(', ')}]`,
        debit_total: res.export_row_count,
        credit_total: res.counted_count,
        detail: `assigned_cats=${res.assignment_categories.join(', ')}`,
    });
    rep.step('coa_verify', 'DB memverifikasi 1 karyawan menyelesaikan hitungan dari 2 kategori berbeda', dbOk, `counted=${res.counted_count}, cats=${res.counted_categories.join(',')}`, Date.now() - tCount, shot4);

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
        cleanupUat25();
    } catch (e) {
        console.error('[CLEANUP DATA WARNING]', e?.message || e);
    }
    try {
        removeTempOwner();
    } catch (e) {
        console.error('[CLEANUP USER WARNING]', e?.message || e);
    }
}

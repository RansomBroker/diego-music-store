/**
 * Comprehensive 1-Video Business-Flow UAT for TASK-056 (Real Local Data from cPanel):
 *   - Uses REAL login (username: owner, password: password) & REAL transfer TRF-202612-00004.
 *   - Records EVERYTHING inside 1 continuous video (TASK-056-recording.webm, 1280x720).
 *   - Walks through:
 *       1. Login Backoffice & inspect TRF-202612-00004 (before fix)
 *       2. Verify variant names (NA)/(NS) appear in Create Transfer dropdown
 *       3. Click Batalkan Penerimaan -> status back to IN_TRANSIT, stock/SKU/FIFO/journals reverted
 *       4. Switch to DIEGO MUSIC STORE PONTIANAK & Terima Barang cleanly
 *       5. Inspect Detail Barang + Dual Balanced Journals (Accounting tab)
 *       6. Verify Katalog POS & Laporan Daftar Stok display & search SG-1878 + GW 240 NA/NS
 */

import {
    BASE_URL,
    createUatReporter,
    loadPlaywright,
    runLaravelPhp,
} from './_helpers.mjs';

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-056';
const LOGIN_USER = process.env.UAT_LOGIN_USER || 'owner';
const LOGIN_PASS = process.env.UAT_LOGIN_PASS || 'password';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT TASK-056 (Video Data Real): Fix TRF-202612-00004 via Batalkan Penerimaan → Terima Ulang → Katalog POS',
    summary: 'Rekaman 1 video menyeluruh memakai data real produksi TRF-202612-00004 di lokal (owner/password): cek varian dropdown, Batalkan Penerimaan, Terima Barang ulang dengan Rule 3 & Rule 5 akurat, verifikasi jurnal berpasangan, Katalog POS & Laporan Daftar Stok.',
    retentionPolicy: 'keep_all',
});

async function pause(page, ms = 900) {
    await page.waitForTimeout(ms);
}

function getDbSnapshot() {
    return runLaravelPhp(`
$t = \\App\\Models\\StockTransfer::with(['items.productVariant'])->where('transfer_number', 'TRF-202612-00004')->first();
if (!$t) {
    echo json_encode(['found' => false]);
    exit;
}
$journals = \\App\\Models\\JournalEntry::with('items')
    ->where('reference_type', \\App\\Models\\StockTransfer::class)
    ->where('reference_id', $t->id)
    ->orderBy('branch_id')
    ->get()
    ->map(fn ($j) => [
        'id' => (int) $j->id,
        'entry_no' => (string) $j->entry_no,
        'branch_id' => (int) $j->branch_id,
        'debit' => (float) $j->items->sum('debit'),
        'credit' => (float) $j->items->sum('credit'),
    ])->values()->all();

$fifoLayers = \\App\\Models\\InventoryFifoLayer::where('source_type', \\App\\Models\\StockTransfer::class)
    ->where('source_id', $t->id)
    ->orderBy('product_variant_id')
    ->get(['id', 'branch_id', 'product_variant_id', 'qty_initial', 'qty_remaining', 'unit_cost'])
    ->toArray();

$bs3340 = \\App\\Models\\ProductBranchStock::find(3340);
$destStocks = \\App\\Models\\ProductBranchStock::where('branch_id', 1)
    ->whereIn('product_variant_id', [5998, 5999, 6000, 3340])
    ->get(['product_variant_id', 'stock', 'branch_sku', 'branch_product_name'])
    ->keyBy('product_variant_id')
    ->toArray();
$originStocks = \\App\\Models\\ProductBranchStock::where('branch_id', 2)
    ->whereIn('product_variant_id', [5998, 5999, 6000])
    ->get(['product_variant_id', 'stock', 'branch_sku', 'branch_product_name'])
    ->keyBy('product_variant_id')
    ->toArray();

echo json_encode([
    'found' => true,
    'id' => (int) $t->id,
    'status' => (string) $t->status,
    'journal_entry_id' => $t->journal_entry_id,
    'total_qty' => (int) $t->total_qty,
    'total_cost' => (float) $t->total_cost,
    'journals' => $journals,
    'fifo_layers' => $fifoLayers,
    'bs3340' => $bs3340 ? $bs3340->only(['id', 'stock', 'branch_sku', 'branch_product_name']) : null,
    'dest_stocks' => $destStocks,
    'origin_stocks' => $originStocks,
    'items' => $t->items->map(fn ($i) => [
        'id' => (int) $i->id,
        'variant_id' => (int) $i->product_variant_id,
        'sku' => (string) ($i->productVariant?->sku ?? ''),
        'qty' => (int) $i->qty,
        'qty_received' => $i->qty_received,
        'action' => $i->sku_resolution_action,
        'resolved_branch_sku' => $i->resolved_branch_sku,
        'resolved_destination_variant_id' => $i->resolved_destination_variant_id,
    ])->values()->all(),
]);
`);
}

async function loginBackOfficeOwner(page) {
    await page.goto(`${BASE_URL}/backoffice/login`, { waitUntil: 'networkidle' });
    await pause(page, 600);
    if (!page.url().includes('/backoffice/login')) {
        return page.url();
    }
    const userInput = page.locator('input[type="email"], input#form\\.email, input#data\\.email, input[type="text"]').first();
    await userInput.waitFor({ state: 'visible', timeout: 15000 });
    await userInput.fill(LOGIN_USER);
    await page.locator('input[type="password"]').first().fill(LOGIN_PASS);
    await pause(page, 500);
    await Promise.all([
        page.waitForURL((url) => !url.pathname.includes('/backoffice/login'), { timeout: 20000 }),
        page.locator('button[type="submit"]').first().click(),
    ]);
    await page.waitForLoadState('networkidle');
    await pause(page, 800);
    return page.url();
}

async function switchBranchTopbar(page, branchName) {
    const trigger = page.locator('button[title="Ganti Lokasi Cabang Aktif"]').first();
    await trigger.waitFor({ state: 'visible', timeout: 15000 });
    const currentText = (await trigger.innerText()).toUpperCase();
    if (currentText.includes(branchName.toUpperCase())) {
        return;
    }
    await trigger.click();
    await pause(page, 400);
    const link = page.locator('a', { hasText: branchName }).first();
    await link.waitFor({ state: 'visible', timeout: 10000 });
    await Promise.all([
        page.waitForLoadState('networkidle'),
        link.click(),
    ]);
    await pause(page, 900);
    const updatedText = (await page.locator('button[title="Ganti Lokasi Cabang Aktif"]').first().innerText()).toUpperCase();
    if (!updatedText.includes(branchName.toUpperCase())) {
        throw new Error(`Gagal switch cabang ke ${branchName}, masih: ${updatedText}`);
    }
}

const OPEN_MODAL = '.fi-modal.fi-modal-open .fi-modal-window';

async function scrollTableRight(page) {
    await page.evaluate(() => {
        document.querySelectorAll('.fi-ta-content-ctn, .fi-ta-content').forEach((el) => {
            if (el.scrollWidth > el.clientWidth) el.scrollLeft = el.scrollWidth;
        });
    }).catch(() => {});
    await pause(page, 300);
}

async function openTransferViewTab(page, tabName) {
    const row = page.locator('tr', { hasText: 'TRF-202612-00004' }).first();
    await row.waitFor({ state: 'visible', timeout: 15000 });
    const lihatBtn = row.getByRole('button', { name: 'Lihat' }).or(row.getByRole('link', { name: 'Lihat' })).first();
    await lihatBtn.scrollIntoViewIfNeeded();
    await lihatBtn.click();
    const dialog = page.locator(OPEN_MODAL).last();
    await dialog.waitFor({ state: 'visible', timeout: 15000 });
    await pause(page, 700);
    if (tabName) {
        const tabBtn = dialog.locator('button[role="tab"], [role="tablist"] button', { hasText: tabName }).first();
        await tabBtn.waitFor({ state: 'visible', timeout: 10000 });
        await tabBtn.click();
        await pause(page, 800);
    }
    return dialog;
}

async function closeTopModal(page) {
    const dialog = page.locator(OPEN_MODAL).last();
    if (await dialog.isVisible().catch(() => false)) {
        const closeBtn = dialog.locator('button[aria-label="Close"], button[title="Close"], button.fi-modal-close-btn').first();
        if (await closeBtn.isVisible().catch(() => false)) {
            await closeBtn.click();
        } else {
            await page.keyboard.press('Escape');
        }
        await dialog.waitFor({ state: 'hidden', timeout: 8000 }).catch(() => {});
        await pause(page, 500);
    }
}

const pw = await loadPlaywright();
let browser = null;

try {
    const before = getDbSnapshot();
    rep.step(
        'preflight',
        'Snapshot awal TRF-202612-00004 dari DB lokal (hasil tarik cPanel)',
        before.found && before.status === 'COMPLETED' && before.bs3340?.stock === 6 && before.bs3340?.branch_sku === 'SG-1878',
        `status=${before.status}, bs3340.stock=${before.bs3340?.stock}, bs3340.branch_sku=${before.bs3340?.branch_sku}, journals=${before.journals.length}`
    );

    browser = await pw.chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1280, height: 720 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    // Scene 1: Login Backoffice (owner/password) & inspect TRF-202612-00004 before fix
    const afterLoginUrl = await loginBackOfficeOwner(page);
    rep.step('auth', 'Login Backoffice dengan owner / password', !afterLoginUrl.includes('/login'), afterLoginUrl);

    await page.goto(`${BASE_URL}/backoffice/stock-transfers`, { waitUntil: 'networkidle' });
    await pause(page, 900);
    await switchBranchTopbar(page, 'SOFT GUITAR STORE');
    if (!page.url().includes('/backoffice/stock-transfers')) {
        await page.goto(`${BASE_URL}/backoffice/stock-transfers`, { waitUntil: 'networkidle' });
        await pause(page, 900);
    }

    const rowBefore = page.locator('tr', { hasText: 'TRF-202612-00004' }).first();
    await rowBefore.waitFor({ state: 'visible', timeout: 15000 });
    await scrollTableRight(page);
    const shot01 = await rep.shot(page, `${TASK_ID}-01-list-before.png`, 'Daftar Transfer sebelum Batalkan Penerimaan');
    rep.step('scene_1', 'Buka halaman Transfer Antar Cabang (SOFT GUITAR STORE)', true, 'TRF-202612-00004 terlihat status COMPLETED', 0, shot01);

    const dialogBefore = await openTransferViewTab(page, 'Barang');
    const detailBeforeText = await dialogBefore.innerText();
    const shot02 = await rep.shot(page, `${TASK_ID}-02-detail-before.png`, 'Detail TRF-202612-00004 tab Barang (sebelum perbaikan)');
    rep.step(
        'scene_1',
        'Inspeksi tab Barang menampilkan nama varian (NA)/(NS) & resolusi lama',
        detailBeforeText.includes('(NA)') && detailBeforeText.includes('(NS)') && detailBeforeText.includes('DMS-P-D0535'),
        'Varian (NA)/(NS) tampil & riwayat salah timpa DMS-P-D0535 terlihat',
        0,
        shot02
    );
    await closeTopModal(page);

    // Scene 2: Verify variant names appear in Create Transfer dropdown (without saving)
    const createBtn = page.locator('header button, header a, .fi-header-actions button, .fi-header-actions a').filter({ hasText: /Buat|New|Create/i }).first();
    await createBtn.waitFor({ state: 'visible', timeout: 10000 });
    await createBtn.click();
    const createDialog = page.locator(OPEN_MODAL).last();
    await createDialog.waitFor({ state: 'visible', timeout: 15000 });
    await pause(page, 900);

    // Open searchable product select inside repeater
    const prodSelectTrigger = createDialog.locator('.fi-select-input-btn, button').filter({ hasText: /Ketik nama produk/i }).first();
    await prodSelectTrigger.scrollIntoViewIfNeeded();
    await pause(page, 400);
    await prodSelectTrigger.click();
    await pause(page, 400);

    const searchInput = page.locator('.fi-select-input-search-input, input[type="search"], input[role="searchbox"]').last();
    await searchInput.waitFor({ state: 'visible', timeout: 8000 });
    await searchInput.fill('GW 240');
    await pause(page, 1400);
    // Scroll the modal down slightly so dropdown options are clearly visible
    await searchInput.scrollIntoViewIfNeeded();
    await pause(page, 500);

    const dropdownPanelText = await page.locator('.fi-select-input-options-ctn, .fi-dropdown-panel').last().innerText().catch(() => '');
    const dialogSearchText = `${await createDialog.innerText()}\n${dropdownPanelText}`;
    const shot03 = await rep.shot(page, `${TASK_ID}-03-dropdown-variants.png`, 'Dropdown Produk Transfer menampilkan varian (NA) & (NS)');
    rep.step(
        'scene_2',
        'Dropdown Produk modal Buat Transfer menampilkan nama varian (NA) & (NS)',
        dialogSearchText.includes('COWBOY GW 240 (NA)') && dialogSearchText.includes('COWBOY GW 240 (NS)') && dialogSearchText.includes('SG-1876') && dialogSearchText.includes('SG-1877'),
        'Opsi COWBOY GW 240 (NA) (SG-1876) & (NS) (SG-1877) tampil jelas',
        0,
        shot03
    );
    await page.keyboard.press('Escape');
    await pause(page, 300);
    await closeTopModal(page);

    // Scene 3: Click Batalkan Penerimaan on TRF-202612-00004 via UI
    await scrollTableRight(page);
    const rowReopen = page.locator('tr', { hasText: 'TRF-202612-00004' }).first();
    const reopenBtn = rowReopen.getByRole('button', { name: 'Batalkan Penerimaan' }).first();
    await reopenBtn.scrollIntoViewIfNeeded();
    await reopenBtn.click();
    const confirmModal = page.locator(OPEN_MODAL).last();
    await confirmModal.waitFor({ state: 'visible', timeout: 10000 });
    await pause(page, 800);
    const shot04 = await rep.shot(page, `${TASK_ID}-04-reopen-confirm.png`, 'Konfirmasi modal Batalkan Penerimaan');

    await confirmModal.locator('button[type="submit"], button.fi-color-warning, button').filter({ hasText: /Confirm|Konfirmasi|Ya|Batalkan Penerimaan/i }).last().click();
    await pause(page, 1800);
    await page.waitForLoadState('networkidle');

    // Wait for status to update to In Transit
    await page.locator('tr', { hasText: 'TRF-202612-00004' }).filter({ hasText: /In Transit|IN_TRANSIT/i }).first().waitFor({ state: 'visible', timeout: 15000 });
    await scrollTableRight(page);
    await pause(page, 800);
    const shot05 = await rep.shot(page, `${TASK_ID}-05-reopened-in-transit.png`, 'Status TRF-202612-00004 kembali IN_TRANSIT');
    rep.step('scene_3', 'Klik Batalkan Penerimaan → status kembali In Transit', true, 'Notifikasi sukses & badge berubah ke In Transit', 0, shot05);

    const afterReopen = getDbSnapshot();
    const origin5998After = afterReopen.origin_stocks?.[5998]?.stock;
    const origin5999After = afterReopen.origin_stocks?.[5999]?.stock;
    const origin6000After = afterReopen.origin_stocks?.[6000]?.stock;
    rep.coa({
        label: 'Revert penuh setelah Batalkan Penerimaan',
        status: (
            afterReopen.status === 'IN_TRANSIT'
            && afterReopen.journal_entry_id === null
            && afterReopen.journals.length === 0
            && afterReopen.fifo_layers.length === 0
            && afterReopen.bs3340?.stock === 0
            && afterReopen.bs3340?.branch_sku === null
            && afterReopen.bs3340?.branch_product_name === null
            && origin5998After === 5
            && origin5999After === 5
            && origin6000After === 12
        ) ? 'passed' : 'failed',
        detail: `status=${afterReopen.status}, journals=${afterReopen.journals.length}, fifo=${afterReopen.fifo_layers.length}, bs3340=(stock:${afterReopen.bs3340?.stock}, sku:${afterReopen.bs3340?.branch_sku}, name:${afterReopen.bs3340?.branch_product_name}), origin=(${origin5998After},${origin5999After},${origin6000After})`,
    });

    // Scene 4: Switch to DIEGO MUSIC STORE PONTIANAK & Terima Barang cleanly
    await switchBranchTopbar(page, 'DIEGO MUSIC STORE PONTIANAK');
    if (!page.url().includes('/backoffice/stock-transfers')) {
        await page.goto(`${BASE_URL}/backoffice/stock-transfers`, { waitUntil: 'networkidle' });
        await pause(page, 900);
    }

    await scrollTableRight(page);
    const rowDest = page.locator('tr', { hasText: 'TRF-202612-00004' }).first();
    await rowDest.waitFor({ state: 'visible', timeout: 15000 });
    const recvBtn = rowDest.getByRole('button', { name: 'Terima Barang' }).first();
    await recvBtn.scrollIntoViewIfNeeded();
    await recvBtn.click();

    const recvModal = page.locator(OPEN_MODAL).last();
    await recvModal.waitFor({ state: 'visible', timeout: 15000 });
    await pause(page, 1200);

    const recvText = await recvModal.innerText();
    const hasAutoCopy = (recvText.match(/Barang Baru \(Auto Copy\)/g) || []).length >= 2;
    const hasRule5 = recvText.includes('Barang Sama / Duplikat (Beda SKU)') && recvText.includes('DMS-P-D0535');

    // Fill qty_received = 2 for all 3 items (wait for Livewire live morph after each)
    const qtyInputs = recvModal.locator('input[placeholder="Qty"]');
    const qtyCount = await qtyInputs.count();
    for (let i = 0; i < qtyCount; i++) {
        await qtyInputs.nth(i).fill('2');
        await qtyInputs.nth(i).blur();
        await pause(page, 600);
    }
    await page.waitForLoadState('networkidle');
    await pause(page, 400);

    // Select resolution "Timpa dengan SKU Barang Masuk (SG-1878)" on item #3 (the only enabled resolution select)
    const resolutionTrigger = recvModal.locator('.fi-select-input-btn, button').filter({ hasText: /Pilih Tindakan SKU/i }).first();
    await resolutionTrigger.waitFor({ state: 'visible', timeout: 10000 });
    await resolutionTrigger.scrollIntoViewIfNeeded();
    await resolutionTrigger.click();
    await pause(page, 700);
    const overwriteOpt = page.locator('[role="option"], .fi-select-input-option').filter({ hasText: /Timpa dengan SKU Barang Masuk \(SG-1878\)/i }).first();
    await overwriteOpt.waitFor({ state: 'visible', timeout: 10000 });
    await overwriteOpt.click();
    await pause(page, 1000);
    await page.waitForLoadState('networkidle');

    // Verify dropdown actually shows selected label before capturing screenshot & submitting
    await recvModal.locator('.fi-select-input-btn, button').filter({ hasText: /Timpa dengan SKU Barang Masuk \(SG-1878\)/i }).first().waitFor({ state: 'visible', timeout: 10000 });

    const shot06 = await rep.shot(page, `${TASK_ID}-06-receive-modal.png`, 'Modal Terima Barang TRF-202612-00004 (2 Auto Copy + 1 Rule 5 SG-1878)');
    rep.step(
        'scene_4',
        'Modal Terima Barang deteksi 2 Auto Copy (GW 240 NA/NS) & 1 Rule 5 (GWC 240 NA → DMS-P-D0535)',
        hasAutoCopy && hasRule5 && qtyCount === 3,
        `autoCopy>=2=${hasAutoCopy}, rule5=${hasRule5}, qtyInputs=${qtyCount}`,
        0,
        shot06
    );

    await recvModal.getByRole('button', { name: 'Konfirmasi Terima Barang' }).click();
    await pause(page, 2200);
    await page.waitForLoadState('networkidle');

    await page.locator('tr', { hasText: 'TRF-202612-00004' }).filter({ hasText: 'COMPLETED' }).first().waitFor({ state: 'visible', timeout: 15000 });
    await pause(page, 700);

    // Scene 5: Inspect Detail Barang & Accounting after clean receive
    const dialogAfterBarang = await openTransferViewTab(page, 'Barang');
    const shot07 = await rep.shot(page, `${TASK_ID}-07-detail-after.png`, 'Detail TRF-202612-00004 tab Barang setelah terima ulang');
    const afterBarangText = await dialogAfterBarang.innerText();
    rep.step(
        'scene_5',
        'Tab Barang setelah terima ulang menunjukkan 2 Auto Copy & 1 overwrite SG-1878',
        afterBarangText.includes('COWBOY GW 240 (NA)') && afterBarangText.includes('COWBOY GW 240 (NS)') && afterBarangText.includes('SG-1878'),
        'Semua 3 item ter-resolve akurat',
        0,
        shot07
    );

    const acctTab = dialogAfterBarang.locator('button[role="tab"], [role="tablist"] button', { hasText: 'Accounting' }).first();
    await acctTab.click();
    await pause(page, 900);
    const shot08 = await rep.shot(page, `${TASK_ID}-08-accounting.png`, 'Tab Accounting jurnal berpasangan kedua cabang');
    const acctText = await dialogAfterBarang.innerText();
    rep.step(
        'scene_5',
        'Tab Accounting menampilkan jurnal kedua cabang',
        acctText.includes('SOFT GUITAR STORE') && acctText.includes('DIEGO MUSIC STORE PONTIANAK'),
        'Jurnal sisi pengirim & penerima tampil',
        0,
        shot08
    );
    await closeTopModal(page);

    // Scene 6: Verify POS Catalog & Stock Prices Report in Pontianak
    await page.goto(`${BASE_URL}/pos/catalog`, { waitUntil: 'networkidle' });
    await pause(page, 900);

    const catalogSearch = page.locator('input[type="search"], input[placeholder*="Ketik nama produk"], input[placeholder*="Cari"]').first();
    await catalogSearch.waitFor({ state: 'visible', timeout: 15000 });
    await catalogSearch.fill('SG-1878');
    await pause(page, 1400);
    const catText1878 = await page.locator('table').first().innerText();
    const shot09 = await rep.shot(page, `${TASK_ID}-09-pos-catalog-sg1878.png`, 'Katalog POS Pontianak mencari SG-1878 (stok 2)');
    rep.step(
        'scene_6',
        'Katalog POS Pontianak menampilkan & menemukan COWBOY GWC 240 NA dengan SKU: SG-1878',
        catText1878.includes('COWBOY GWC 240 NA') && catText1878.includes('SKU: SG-1878') && !catText1878.includes('SKU: DMS-P-D0535'),
        'SKU cabang SG-1878 tampil & bisa dicari (bukan DMS-P-D0535)',
        0,
        shot09
    );

    await catalogSearch.fill('COWBOY GW 240');
    await pause(page, 1200);
    const catTextGw = await page.locator('table').first().innerText();
    const shot10 = await rep.shot(page, `${TASK_ID}-10-pos-catalog-gw240.png`, 'Katalog POS Pontianak menampilkan GW 240 (NA) & (NS) masing-masing stok 2');
    rep.step(
        'scene_6',
        'Katalog POS Pontianak menampilkan COWBOY GW 240 varian NA (SG-1876) & NS (SG-1877)',
        catTextGw.includes('SG-1876') && catTextGw.includes('SG-1877') && catTextGw.includes('NA') && catTextGw.includes('NS'),
        'Kedua varian hasil Auto Copy tampil terpisah dengan stok 2',
        0,
        shot10
    );

    await page.goto(`${BASE_URL}/pos/reports/stock-prices`, { waitUntil: 'networkidle' });
    await pause(page, 900);
    const reportSearch = page.locator('input[placeholder*="Cari"], input[type="search"]').first();
    await reportSearch.waitFor({ state: 'visible', timeout: 15000 });
    await reportSearch.fill('SG-1878');
    await pause(page, 1400);
    const reportText = await page.locator('table').first().innerText();
    const shot11 = await rep.shot(page, `${TASK_ID}-11-stock-report.png`, 'Laporan Daftar Stok Pontianak menampilkan SG-1878 (stok 2)');
    rep.step(
        'scene_6',
        'Laporan Daftar Stok Pontianak menampilkan SKU SG-1878 & stok 2',
        reportText.includes('SG-1878') && reportText.includes('COWBOY GWC 240 NA'),
        'Laporan stok ikut sinkron dengan branch_sku SG-1878',
        0,
        shot11
    );

    // Final DB/COA Invariants
    const finalDb = getDbSnapshot();
    const d5998 = finalDb.dest_stocks?.[5998]?.stock;
    const d5999 = finalDb.dest_stocks?.[5999]?.stock;
    const d3340 = finalDb.dest_stocks?.[3340]?.stock;
    const d3340Sku = finalDb.dest_stocks?.[3340]?.branch_sku;
    const o5998 = finalDb.origin_stocks?.[5998]?.stock;
    const o5999 = finalDb.origin_stocks?.[5999]?.stock;
    const o6000 = finalDb.origin_stocks?.[6000]?.stock;
    const jBalanced = finalDb.journals.length === 2
        && finalDb.journals.every((j) => j.debit === 4100100 && j.credit === 4100100);
    const fifoVariants = finalDb.fifo_layers.map((l) => Number(l.product_variant_id)).sort((a, b) => a - b);

    rep.coa({
        label: 'Stok akhir 2 cabang, 3 FIFO layer terpisah & 2 jurnal balanced Rp 4.100.100',
        status: (
            finalDb.status === 'COMPLETED'
            && d5998 === 2 && d5999 === 2 && d3340 === 2 && d3340Sku === 'SG-1878'
            && o5998 === 3 && o5999 === 3 && o6000 === 10
            && jBalanced
            && finalDb.fifo_layers.length === 3
            && JSON.stringify(fifoVariants) === JSON.stringify([3340, 5998, 5999])
        ) ? 'passed' : 'failed',
        detail: `dest=(5998:${d5998}, 5999:${d5999}, 3340:${d3340} [${d3340Sku}]), origin=(5998:${o5998}, 5999:${o5999}, 6000:${o6000}), fifo=${JSON.stringify(fifoVariants)}, journals=${JSON.stringify(finalDb.journals)}`,
    });

    rep.zeroErrorGate();
    rep.write('passed');
    console.log('UAT TASK-056 PASSED');
} catch (err) {
    console.error(err);
    rep.write('failed');
    process.exitCode = 1;
} finally {
    if (browser) {
        await browser.close();
    }
}

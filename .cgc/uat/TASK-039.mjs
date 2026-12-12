/**
 * Business-Flow UAT for TASK-039:
 *   Menguji transaksi nyata produksi yang disinkronkan ke lokal:
 *   TRF-202612-00003 (DIEGO MUSIC STORE PONTIANAK -> SOFT GUITAR STORE, 13 item, 98 qty, Rp 7.599.355).
 *   Memastikan:
 *   1. Modal Terima Barang mendeteksi seluruh 13 item tanpa false-positive Rule 5
 *      (termasuk [DMS-P-2266] SCORPION ACOUSTIC SA180 CG dan [DMS-P-0945] ORPHEE QA150 10-50).
 *   2. Pengisian Qty Terima semua 13 item dan klik Konfirmasi Terima Barang via UI berhasil COMPLETED.
 *   3. Mutasi stok 2 cabang & dual balanced journal Rp 7.599.355 akurat serta zero error.
 */

import {
    BASE_URL,
    createUatReporter,
    loadPlaywright,
    loginBackOffice,
    removeTempOwner,
    runLaravelPhp,
    setupTempOwner,
} from './_helpers.mjs';

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-039';
const TARGET_TRF = 'TRF-202612-00003';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT Transaksi Nyata TRF-202612-00003: Terima Barang 13 Item Tanpa False Duplicate',
    summary: 'Pengujian live UI modal Terima Barang pada data produksi tersinkron (TRF-202612-00003, 13 item / 98 qty), verifikasi bebas false-positive Rule 5 & mid-loop error, mutasi stok 2 cabang, dan dual jurnal Rp 7.599.355.',
});

function inspectTargetTransferBefore() {
    return runLaravelPhp(`
$trf = \\App\\Models\\StockTransfer::with(['fromBranch', 'toBranch', 'items.productVariant.product'])
    ->where('transfer_number', '${TARGET_TRF}')
    ->first();

if (!$trf) {
    throw new \\RuntimeException('Transaksi ${TARGET_TRF} tidak ditemukan di DB lokal. Sinkronkan DB produksi terlebih dahulu.');
}
if ($trf->status !== 'IN_TRANSIT') {
    throw new \\RuntimeException('Status ${TARGET_TRF} saat ini ' . $trf->status . ' (harus IN_TRANSIT untuk uji Terima Barang).');
}

$items = [];
foreach ($trf->items as $item) {
    $fromStock = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $trf->from_branch_id)
        ->where('product_variant_id', $item->product_variant_id)
        ->value('stock');
    $toStock = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $trf->to_branch_id)
        ->where('product_variant_id', $item->product_variant_id)
        ->value('stock');
    $items[] = [
        'item_id' => (int) $item->id,
        'variant_id' => (int) $item->product_variant_id,
        'sku' => (string) ($item->productVariant?->sku ?? ''),
        'name' => (string) ($item->productVariant?->product?->name ?? ''),
        'qty' => (int) $item->qty,
        'from_stock_before' => $fromStock,
        'to_stock_before' => $toStock,
    ];
}

echo json_encode([
    'id' => (int) $trf->id,
    'transfer_number' => (string) $trf->transfer_number,
    'from_branch_id' => (int) $trf->from_branch_id,
    'from_branch' => (string) ($trf->fromBranch?->name ?? ''),
    'to_branch_id' => (int) $trf->to_branch_id,
    'to_branch' => (string) ($trf->toBranch?->name ?? ''),
    'total_qty' => (int) $trf->total_qty,
    'total_cost' => (float) $trf->total_cost,
    'items' => $items,
]);
`);
}

function verifyTargetTransferAfter(beforeInfo) {
    const beforeItemsJson = JSON.stringify(beforeInfo.items);
    return runLaravelPhp(`
$trf = \\App\\Models\\StockTransfer::with(['items'])
    ->where('transfer_number', '${TARGET_TRF}')
    ->firstOrFail();

$beforeItems = json_decode(${JSON.stringify(beforeItemsJson)}, true);
$itemsById = $trf->items->keyBy('id');

$allQtyMatch = true;
$allStocksAccurate = true;
$autoCopiedCount = 0;
$directCount = 0;

foreach ($beforeItems as $b) {
    $item = $itemsById->get($b['item_id']);
    if (!$item || (int) $item->qty_received !== (int) $b['qty'] || $item->discrepancy_status !== 'match') {
        $allQtyMatch = false;
    }
    if ($item?->sku_resolution_action === 'auto_copied') $autoCopiedCount++;
    if ($item?->sku_resolution_action === 'direct') $directCount++;

    $fromAfter = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $trf->from_branch_id)
        ->where('product_variant_id', $b['variant_id'])
        ->value('stock');
    $toAfter = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $trf->to_branch_id)
        ->where('product_variant_id', $b['variant_id'])
        ->value('stock');

    if ($fromAfter !== ($b['from_stock_before'] - $b['qty']) || $toAfter !== ($b['to_stock_before'] + $b['qty'])) {
        $allStocksAccurate = false;
    }
}

$jeOrigin = \\App\\Models\\JournalEntry::with('items')
    ->where('reference_type', \\App\\Models\\StockTransfer::class)
    ->where('reference_id', $trf->id)
    ->where('branch_id', $trf->from_branch_id)
    ->latest('id')
    ->first();

$jeDest = \\App\\Models\\JournalEntry::with('items')
    ->where('reference_type', \\App\\Models\\StockTransfer::class)
    ->where('reference_id', $trf->id)
    ->where('branch_id', $trf->to_branch_id)
    ->latest('id')
    ->first();

echo json_encode([
    'status' => (string) $trf->status,
    'total_qty' => (int) $trf->total_qty,
    'total_cost' => (int) round((float) $trf->total_cost),
    'item_count' => $trf->items->count(),
    'all_qty_match' => $allQtyMatch,
    'all_stocks_accurate' => $allStocksAccurate,
    'auto_copied_count' => $autoCopiedCount,
    'direct_count' => $directCount,
    'origin_journal_no' => $jeOrigin ? (string) $jeOrigin->entry_no : '',
    'dest_journal_no' => $jeDest ? (string) $jeDest->entry_no : '',
    'origin_debit' => $jeOrigin ? (int) round((float) $jeOrigin->items->sum('debit')) : 0,
    'origin_credit' => $jeOrigin ? (int) round((float) $jeOrigin->items->sum('credit')) : 0,
    'dest_debit' => $jeDest ? (int) round((float) $jeDest->items->sum('debit')) : 0,
    'dest_credit' => $jeDest ? (int) round((float) $jeDest->items->sum('credit')) : 0,
]);
`);
}

if (rep.cleanupMode) {
    try {
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan user UAT sementara', true, 'Untuk mereset TRF-202612-00003 ke IN_TRANSIT, re-import prod_dump.sql.gz');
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
    setupTempOwner(1);
    const beforeInfo = inspectTargetTransferBefore();
    rep.step(
        'setup',
        `Snapshot transaksi nyata ${TARGET_TRF} (${beforeInfo.items.length} item, ${beforeInfo.total_qty} qty)`,
        beforeInfo.items.length === 13,
        `${beforeInfo.from_branch} -> ${beforeInfo.to_branch}, nilai Rp ${beforeInfo.total_cost}`,
        Date.now() - t0
    );

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginBackOffice(page);
    rep.step('login', 'Login Back Office Filament', true, beforeInfo.to_branch, Date.now() - tLogin);

    const tModal = Date.now();
    await page.goto(`${BASE_URL}/backoffice/stock-transfers`, { waitUntil: 'networkidle' });

    const switcherBtn = page.locator('button[title="Ganti Lokasi Cabang Aktif"]').first();
    await switcherBtn.waitFor({ state: 'visible', timeout: 8000 });
    await switcherBtn.click();
    await page.waitForTimeout(250);
    const destBranchLink = page.locator('a', { hasText: beforeInfo.to_branch }).first();
    await destBranchLink.waitFor({ state: 'visible', timeout: 5000 });
    await Promise.all([
        page.waitForLoadState('networkidle'),
        destBranchLink.click(),
    ]);
    await page.waitForTimeout(450);

    if (!page.url().includes('/backoffice/stock-transfers')) {
        await page.goto(`${BASE_URL}/backoffice/stock-transfers`, { waitUntil: 'networkidle' });
    }

    const trfRow = page.locator('tbody tr', { hasText: TARGET_TRF }).first();
    await trfRow.waitFor({ state: 'visible', timeout: 10000 });

    const terimaBtn = trfRow.getByRole('button', { name: /Terima Barang/i }).first();
    await terimaBtn.waitFor({ state: 'visible', timeout: 8000 });
    await terimaBtn.click();

    const modal = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Terima Barang Transfer Antar Cabang/i }).first();
    await modal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(500);

    const modalText = await modal.innerText();
    const inputValuesText = (await modal.locator('input').evaluateAll((els) => els.map((e) => e.value || ''))).join(' | ');
    const hasNoFalseRule5 = !/Barang Sama \/ Duplikat \(Beda SKU\)/i.test(modalText);
    const hasSa180AutoCopy = inputValuesText.includes('SCORPION ACOUSTIC SA180 CG') && inputValuesText.includes('DMS-P-2266');
    const hasQa150 = inputValuesText.includes('ORPHEE QA150 10-50') && inputValuesText.includes('DMS-P-0945');
    const enabledResolutionCount = await modal.locator('button.fi-select-input-btn:not([disabled])').count();
    const qtyInputs = modal.locator('input[placeholder="Qty"]');
    const qtyCount = await qtyInputs.count();

    for (let i = 0; i < Math.min(qtyCount, beforeInfo.items.length); i++) {
        await qtyInputs.nth(i).fill(String(beforeInfo.items[i].qty));
        await qtyInputs.nth(i).dispatchEvent('change');
        await qtyInputs.nth(i).blur();
        await page.waitForTimeout(120);
    }
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(500);

    const shot1 = await rep.shot(page, `${TASK_ID}-01-modal-terima-real-13-items.png`, '1. Modal Terima Barang TRF-202612-00003 (13 item): bebas false-positive Rule 5');
    rep.step(
        'create_keep',
        'Modal Terima Barang TRF-202612-00003 tampilkan 13 item aman tanpa false-positive Rule 5 & isi seluruh Qty Terima',
        qtyCount === 13 && hasNoFalseRule5 && hasSa180AutoCopy && hasQa150 && enabledResolutionCount === 0,
        `qtyInputs=${qtyCount}, noRule5=${hasNoFalseRule5}, enabledResolutions=${enabledResolutionCount}`,
        Date.now() - tModal,
        shot1
    );

    const tComplete = Date.now();
    await modal.getByRole('button', { name: /Konfirmasi Terima Barang/i }).last().click();
    await modal.waitFor({ state: 'hidden', timeout: 25000 });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(600);

    const bodyTextAfter = await page.locator('body').innerText();
    const hasSuccessToast = /Barang Berhasil Diterima/i.test(bodyTextAfter);
    const hasFailureToast = /Gagal Menerima Barang/i.test(bodyTextAfter);
    const shot2 = await rep.shot(page, `${TASK_ID}-02-trf-completed.png`, '2. Daftar Transfer BO: TRF-202612-00003 berhasil COMPLETED tanpa error');

    const afterDb = verifyTargetTransferAfter(beforeInfo);
    const expectedCost = Math.round(beforeInfo.total_cost);
    const dbOk =
        afterDb.status === 'COMPLETED' &&
        afterDb.item_count === 13 &&
        afterDb.total_qty === 98 &&
        afterDb.total_cost === expectedCost &&
        afterDb.all_qty_match &&
        afterDb.all_stocks_accurate &&
        afterDb.auto_copied_count === 11 &&
        afterDb.direct_count === 2 &&
        afterDb.origin_debit === expectedCost &&
        afterDb.origin_credit === expectedCost &&
        afterDb.dest_debit === expectedCost &&
        afterDb.dest_credit === expectedCost;

    rep.step(
        'edit_keep',
        'Konfirmasi Terima Barang TRF-202612-00003 sukses COMPLETED via UI -> 13 stok & dual jurnal Rp 7.599.355 akurat',
        hasSuccessToast && !hasFailureToast && dbOk,
        `toastSuccess=${hasSuccessToast}, status=${afterDb.status}, autoCopy=${afterDb.auto_copied_count}, direct=${afterDb.direct_count}, stocksOk=${afterDb.all_stocks_accurate}`,
        Date.now() - tComplete,
        shot2
    );

    rep.coa({
        label: `Penerimaan ${TARGET_TRF} (13 item / 98 qty) & Dual Jurnal 2 Cabang`,
        status: dbOk ? 'passed' : 'failed',
        journal_number: `${afterDb.origin_journal_no} / ${afterDb.dest_journal_no}`,
        debit_account: `${beforeInfo.from_branch} (Piutang Antar Cabang)`,
        credit_account: `${beforeInfo.to_branch} (Persediaan Masuk)`,
        debit_total: afterDb.origin_debit,
        credit_total: afterDb.dest_credit,
        detail: `autoCopied=${afterDb.auto_copied_count}, direct=${afterDb.direct_count}, allStocksAccurate=${afterDb.all_stocks_accurate}`,
    });

    rep.keptRecords.push({
        entity: 'StockTransfer',
        id: beforeInfo.id,
        label: `${TARGET_TRF} (${beforeInfo.from_branch} -> ${beforeInfo.to_branch})`,
        amount: expectedCost,
        note: 'Transfer nyata produksi diuji COMPLETED via UI pada DB lokal tersinkron',
    });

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
        removeTempOwner();
    } catch (e) {
        console.error('[CLEANUP USER WARNING]', e?.message || e);
    }
}

/**
 * Business-Flow UAT for TASK-021:
 *   1. Buat Master Satuan Konversi via UI (/backoffice/units): "Box 12" (base = Pieces, faktor = 12).
 *   2. Buat Purchase Order (PO) via Modal (/backoffice/purchase-orders):
 *      - Verifikasi dropdown Satuan memuat seluruh satuan aktif (Pieces, Box 12 (isi 12), Pack, Set, Unit).
 *      - Pilih "Box 12 (isi 12)" + Qty = 2 -> verifikasi Qty Dasar = 24 -> Simpan PO + Toast.
 *   3. Buat & Post Transaksi Pembelian via Modal (/backoffice/purchase-transactions):
 *      - Verifikasi dropdown Satuan memuat seluruh satuan aktif.
 *      - Pilih "Box 12 (isi 12)" + Qty Diterima = 2 -> verifikasi Qty Terkecil = 24 -> Simpan & Post.
 *   4. Verifikasi DB & Isolasi 2 Cabang:
 *      - Stok Cabang #1 naik tepat +24 pcs (5 -> 29), Cabang #2 tetap 5 pcs.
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-021';
const UAT_SKU = 'UAT-021-BOX';
const UAT_UNIT_CODE = 'box12-uat21';
const UAT_UNIT_NAME = 'Box 12 (UAT-021)';
const UAT_INV = 'INV-UAT-021-BOX12';
const UAT_PO_NOTES = '[UAT-021] PO Satuan Konversi Box 12';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT TASK-021: Satuan Konversi (1 Box = 12 Pcs) pada Master Satuan, PO & Transaksi Pembelian BO',
    summary: 'Pengujian live UI pembuatan satuan konversi Box 12 (isi 12 Pcs), input PO & Transaksi Pembelian dengan satuan non-Pieces, kalkulasi Qty Terkecil otomatis (2 x 12 = 24), posting stok +24 pcs di Cabang #1, dan isolasi Cabang #2.',
    retentionPolicy: 'cleanup',
});

function cleanupUatData() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first() ?? \\App\\Models\\User::orderBy('id')->first();
if ($owner) \\Illuminate\\Support\\Facades\\Auth::login($owner);

$pts = \\App\\Models\\PurchaseTransaction::where('invoice_number', '${UAT_INV}')->get();
foreach ($pts as $pt) {
    if ($pt->status === 'posted') {
        try {
            app(\\App\\Actions\\Procurement\\RevertPurchaseTransactionPosting::class)->execute($pt);
            $pt->refresh();
        } catch (\\Throwable $e) {}
    }
    try {
        app(\\App\\Actions\\Procurement\\DeletePurchaseTransaction::class)->execute($pt);
    } catch (\\Throwable $e) {
        \\App\\Models\\JournalEntry::where('reference_type', 'PurchaseTransaction')->where('reference_id', $pt->id)->each(function ($je) {
            $je->items()->delete();
            $je->delete();
        });
        $pt->details()->delete();
        $pt->delete();
    }
}

$pos = \\App\\Models\\PurchaseOrder::where('notes', '${UAT_PO_NOTES}')->get();
foreach ($pos as $po) {
    $po->items()->delete();
    $po->delete();
}

$variant = \\App\\Models\\ProductVariant::where('sku', '${UAT_SKU}')->first();
if ($variant) {
    $prod = $variant->product;
    \\App\\Models\\StockMovement::where('product_variant_id', $variant->id)->delete();
    \\App\\Models\\ProductBranchStock::where('product_variant_id', $variant->id)->delete();
    \\App\\Models\\ProductBranchPrice::where('product_variant_id', $variant->id)->delete();
    $variant->delete();
    if ($prod && $prod->variants()->count() === 0) $prod->delete();
}

\\App\\Models\\Unit::where('code', '${UAT_UNIT_CODE}')->delete();

echo json_encode(['cleaned' => true]);
`);
}

function seedUatProduct() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$branches = \\App\\Models\\Branch::orderBy('id')->get();
$branchA = $branches->get(0);
$branchB = $branches->get(1) ?? $branchA;
$supplier = \\App\\Models\\Supplier::orderBy('id')->firstOrFail();
$pcs = \\App\\Models\\Unit::where('code', 'pcs')->first() ?? \\App\\Models\\Unit::orderBy('id')->firstOrFail();

$product = \\App\\Models\\Product::updateOrCreate(
    ['name' => '[UAT-021] Senar Gitar Akustik'],
    ['type' => 'physical', 'category' => 'Aksesoris', 'unit_id' => $pcs->id, 'is_active' => true]
);
$variant = \\App\\Models\\ProductVariant::updateOrCreate(
    ['sku' => '${UAT_SKU}'],
    [
        'product_id' => $product->id,
        'name' => '0.10 Bronze',
        'price' => 75000,
        'cost_price' => 45000,
        'hpp' => 45000,
        'is_active' => true,
    ]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $variant->id],
    ['branch_sku' => '${UAT_SKU}', 'branch_product_name' => '[UAT-021] Senar Gitar Akustik', 'stock' => 5, 'hpp' => 45000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $variant->id],
    ['price' => 75000, 'cost_price' => 45000, 'hpp' => 45000]
);
if ($branchB->id !== $branchA->id) {
    \\App\\Models\\ProductBranchStock::updateOrCreate(
        ['branch_id' => $branchB->id, 'product_variant_id' => $variant->id],
        ['branch_sku' => '${UAT_SKU}', 'branch_product_name' => '[UAT-021] Senar Gitar Akustik', 'stock' => 5, 'hpp' => 45000]
    );
    \\App\\Models\\ProductBranchPrice::updateOrCreate(
        ['branch_id' => $branchB->id, 'product_variant_id' => $variant->id],
        ['price' => 80000, 'cost_price' => 45000, 'hpp' => 45000]
    );
}

echo json_encode([
    'branch_a_id' => (int) $branchA->id,
    'branch_a_name' => (string) $branchA->name,
    'branch_b_id' => (int) $branchB->id,
    'branch_b_name' => (string) $branchB->name,
    'supplier_id' => (int) $supplier->id,
    'supplier_name' => (string) $supplier->name,
    'pcs_id' => (int) $pcs->id,
    'pcs_name' => (string) $pcs->name,
    'variant_id' => (int) $variant->id,
]);
`);
}

function inspectResults(env) {
    return runLaravelPhp(`
$unit = \\App\\Models\\Unit::where('code', '${UAT_UNIT_CODE}')->first();
$po = \\App\\Models\\PurchaseOrder::with('items')->where('notes', '${UAT_PO_NOTES}')->latest('id')->first();
$pt = \\App\\Models\\PurchaseTransaction::with('details')->where('invoice_number', '${UAT_INV}')->latest('id')->first();

$stockA = \\App\\Models\\ProductBranchStock::where('branch_id', ${Number(env.branch_a_id)})
    ->where('product_variant_id', ${Number(env.variant_id)})
    ->value('stock');
$stockB = \\App\\Models\\ProductBranchStock::where('branch_id', ${Number(env.branch_b_id)})
    ->where('product_variant_id', ${Number(env.variant_id)})
    ->value('stock');

echo json_encode([
    'unit_id' => $unit ? (int) $unit->id : null,
    'unit_factor' => $unit ? (float) $unit->conversion_factor : null,
    'po_number' => $po?->po_number,
    'po_item_unit_id' => $po?->items?->first()?->unit_id ? (int) $po->items->first()->unit_id : null,
    'po_item_qty' => $po?->items?->first()?->quantity ? (float) $po->items->first()->quantity : null,
    'pt_no' => $pt?->transaction_no,
    'pt_status' => $pt?->status,
    'pt_detail_unit_id' => $pt?->details?->first()?->unit_id ? (int) $pt->details->first()->unit_id : null,
    'pt_detail_qty_received' => $pt?->details?->first()?->qty_received ? (float) $pt->details->first()->qty_received : null,
    'stock_a' => (float) $stockA,
    'stock_b' => (float) $stockB,
]);
`);
}

async function selectSupplierInModal(page, modal, supplierId, supplierName) {
    const fieldWrp = modal.locator('[data-field-wrapper], .fi-fo-field-wrp').filter({ hasText: /^Supplier|Supplier\*/i }).first();
    const nativeSel = fieldWrp.locator('select').first();
    if (await nativeSel.isVisible().catch(() => false)) {
        await nativeSel.selectOption(String(supplierId));
        await page.waitForTimeout(400);
        return;
    }
    const btn = fieldWrp.locator('button.fi-select-input-btn').first();
    await btn.click();
    await page.waitForTimeout(400);
    const searchInput = page.locator('.fi-select-input-search-ctn input:visible').last();
    if (await searchInput.isVisible().catch(() => false)) {
        await searchInput.fill(supplierName.slice(0, 8));
        await page.waitForTimeout(700);
    }
    const opt = page.locator('[role="option"]:visible').filter({ hasText: supplierName.slice(0, 8) }).first();
    await opt.waitFor({ state: 'visible', timeout: 8000 });
    await opt.click();
    await page.waitForTimeout(600);
}

let browser;
let env;
try {
    const t0 = Date.now();
    setupTempOwner(0);
    cleanupUatData();
    env = seedUatProduct();
    rep.step('setup', 'Siapkan user UAT & produk uji 2 cabang (stok awal 5 pcs)', true, `${env.branch_a_name} & ${env.branch_b_name}`, Date.now() - t0);

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginBackOffice(page);
    rep.step('login', 'Login ke Backoffice Filament', true, page.url(), Date.now() - tLogin);

    // =========================================================================
    // 1. BUAT MASTER SATUAN KONVERSI: Box 12 (UAT-021) = 12 Pieces
    // =========================================================================
    const tUnit = Date.now();
    await page.goto(`${BASE_URL}/backoffice/units`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);

    await page.getByRole('button', { name: /New|Tambah|Buat/i }).first().click();
    const unitModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await unitModal.waitFor({ state: 'visible', timeout: 10000 });

    await unitModal.getByLabel(/Nama Satuan/i).fill(UAT_UNIT_NAME);
    await unitModal.getByLabel(/Kode Satuan/i).fill(UAT_UNIT_CODE);
    await unitModal.getByLabel(/Satuan Dasar Acuan/i).selectOption(String(env.pcs_id));
    await page.waitForTimeout(500);
    const factorInput = unitModal.getByLabel(/Faktor Konversi/i);
    await factorInput.fill('12');
    await page.waitForTimeout(500);

    const shot1 = await rep.shot(page, `${TASK_ID}-01-master-satuan-konversi-box12.png`, '1. Buat Master Satuan Konversi: Box 12 = 12 Pieces');
    await unitModal.getByRole('button', { name: /^Create$|^Buat$|^Simpan$/i }).first().click();
    await page.waitForTimeout(1500);

    const unitVisibleInTable = await page.getByText(UAT_UNIT_NAME).first().isVisible().catch(() => false);
    rep.step('create_unit', 'Buat Master Satuan Konversi "Box 12 (UAT-021)" (1 Box = 12 Pcs)', unitVisibleInTable, `visible=${unitVisibleInTable}`, Date.now() - tUnit, shot1);

    // =========================================================================
    // 2. BUAT PURCHASE ORDER (PO) DENGAN SATUAN KONVERSI Box 12 (isi 12)
    // =========================================================================
    const tPo = Date.now();
    await page.goto(`${BASE_URL}/backoffice/purchase-orders`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);

    await page.getByRole('button', { name: /New|Tambah|Buat/i }).first().click();
    const poModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await poModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(600);

    // Pilih Supplier
    await selectSupplierInModal(page, poModal, env.supplier_id, env.supplier_name);

    // Isi Notes PO untuk identifikasi
    const poNotes = poModal.getByLabel(/Catatan|Notes/i).first();
    if (await poNotes.isVisible().catch(() => false)) {
        await poNotes.fill(UAT_PO_NOTES);
    }

    // Pilih Produk/Varian di repeater PO
    const poProductBtn = poModal.locator('button.fi-select-input-btn').filter({ hasText: /Pilih Produk/i }).first();
    await poProductBtn.scrollIntoViewIfNeeded();
    await poProductBtn.click();
    await page.waitForTimeout(400);
    const poProdSearch = page.locator('.fi-select-input-search-ctn input:visible').last();
    await poProdSearch.fill(UAT_SKU);
    await page.waitForTimeout(800);
    await page.locator('[role="option"]:visible').filter({ hasText: UAT_SKU }).first().click();

    // Tunggu afterStateUpdated product_variant_id selesai mengisi satuan default (Pieces)
    const poUnitSelect = poModal.locator('select').filter({ has: page.locator('option', { hasText: /Box 12/i }) }).first();
    await poUnitSelect.waitFor({ state: 'visible', timeout: 8000 });
    await page.waitForFunction(
        (pcsId) => {
            const sels = Array.from(document.querySelectorAll('.fi-modal-open select'));
            const sel = sels.find((s) => Array.from(s.options).some((o) => /Box 12/i.test(o.textContent || '')));
            return sel && String(sel.value) === String(pcsId);
        },
        env.pcs_id,
        { timeout: 10000 }
    );
    await page.waitForTimeout(300);
    const poUnitOptions = await poUnitSelect.locator('option').allTextContents();
    const boxOptVal = await poUnitSelect.locator('option', { hasText: /Box 12/i }).first().getAttribute('value');
    await poUnitSelect.selectOption(boxOptVal);
    await page.waitForFunction(
        () => {
            const el = document.querySelector('.fi-modal-open input[placeholder="Qty Dasar"]');
            return el && String(el.value).includes('12');
        },
        { timeout: 8000 }
    ).catch(() => {});

    // Isi Qty = 2 -> tunggu Qty Dasar otomatis = 24
    const poQtyInput = poModal.locator('input[placeholder="Qty"]').first();
    await poQtyInput.fill('2');
    await poQtyInput.press('Tab');
    await page.waitForFunction(
        () => {
            const el = document.querySelector('.fi-modal-open input[placeholder="Qty Dasar"]');
            return el && String(el.value).includes('24');
        },
        { timeout: 8000 }
    ).catch(() => {});
    await page.waitForTimeout(400);

    const poQtyBaseVal = await poModal.locator('input[placeholder="Qty Dasar"]').first().inputValue().catch(() => '');
    const shot2 = await rep.shot(page, `${TASK_ID}-02-po-satuan-konversi-box12.png`, '2. Modal PO: Satuan Box 12 (isi 12), Qty 2 -> Qty Dasar 24 pcs');

    await poModal.getByRole('button', { name: /^Create$|^Buat$|^Simpan$/i }).first().click();
    await page.waitForTimeout(1800);

    const poOk = poUnitOptions.length >= 4 && String(poQtyBaseVal).includes('24');
    rep.step(
        'create_po',
        'PO memilih satuan konversi Box 12 (isi 12), Qty 2 -> Qty Dasar 24 pcs',
        poOk,
        `unitOptions=${poUnitOptions.length} (${poUnitOptions.filter(Boolean).join(', ')}), qtyBase=${poQtyBaseVal}`,
        Date.now() - tPo,
        shot2,
    );

    // =========================================================================
    // 3. BUAT & POST TRANSAKSI PEMBELIAN DENGAN SATUAN KONVERSI Box 12 (isi 12)
    // =========================================================================
    const tPt = Date.now();
    await page.goto(`${BASE_URL}/backoffice/purchase-transactions`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);

    await page.getByRole('button', { name: /New|Tambah|Buat/i }).first().click();
    const ptModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await ptModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(600);

    // Pilih Supplier
    await selectSupplierInModal(page, ptModal, env.supplier_id, env.supplier_name);

    // Isi Nomor Invoice Supplier
    const invInput = ptModal.getByLabel(/Nomor Invoice|No\. Invoice/i).first();
    if (await invInput.isVisible().catch(() => false)) {
        await invInput.fill(UAT_INV);
    }

    // Pilih Produk/Varian
    const ptProductBtn = ptModal.locator('button.fi-select-input-btn').filter({ hasText: /Pilih Produk/i }).first();
    await ptProductBtn.scrollIntoViewIfNeeded();
    await ptProductBtn.click();
    await page.waitForTimeout(400);
    const ptProdSearch = page.locator('.fi-select-input-search-ctn input:visible').last();
    await ptProdSearch.fill(UAT_SKU);
    await page.waitForTimeout(800);
    await page.locator('[role="option"]:visible').filter({ hasText: UAT_SKU }).first().click();

    // Tunggu afterStateUpdated product_variant_id selesai mengisi satuan default (Pieces)
    const ptUnitSelect = ptModal.locator('select').filter({ has: page.locator('option', { hasText: /Box 12/i }) }).first();
    await ptUnitSelect.waitFor({ state: 'visible', timeout: 8000 });
    await page.waitForFunction(
        (pcsId) => {
            const sels = Array.from(document.querySelectorAll('.fi-modal-open select'));
            const sel = sels.find((s) => Array.from(s.options).some((o) => /Box 12/i.test(o.textContent || '')));
            return sel && String(sel.value) === String(pcsId);
        },
        env.pcs_id,
        { timeout: 10000 }
    );
    await page.waitForTimeout(300);
    const ptUnitOptions = await ptUnitSelect.locator('option').allTextContents();
    const ptBoxOptVal = await ptUnitSelect.locator('option', { hasText: /Box 12/i }).first().getAttribute('value');
    await ptUnitSelect.selectOption(ptBoxOptVal);
    await page.waitForFunction(
        () => {
            const el = document.querySelector('.fi-modal-open input[placeholder="Qty Terkecil"]');
            return el && String(el.value).includes('12');
        },
        { timeout: 8000 }
    ).catch(() => {});

    // Isi Qty Terima = 2 -> tunggu Qty Terkecil otomatis = 24
    const qtyRecInput = ptModal.locator('input[placeholder="Qty Terima"]').first();
    await qtyRecInput.fill('2');
    await qtyRecInput.press('Tab');
    await page.waitForFunction(
        () => {
            const el = document.querySelector('.fi-modal-open input[placeholder="Qty Terkecil"]');
            return el && String(el.value).includes('24');
        },
        { timeout: 8000 }
    ).catch(() => {});
    await page.waitForTimeout(400);

    const ptQtyBaseVal = await ptModal.locator('input[placeholder="Qty Terkecil"]').first().inputValue().catch(() => '');
    const shot3 = await rep.shot(page, `${TASK_ID}-03-pembelian-satuan-konversi-box12.png`, '3. Modal Transaksi Pembelian: Satuan Box 12 (isi 12), Qty Diterima 2 -> Qty Terkecil 24');

    await ptModal.getByRole('button', { name: /^Create$|^Buat$|^Simpan$/i }).first().click();
    await page.waitForTimeout(2000);

    // Klik Post di baris transaksi paling atas (defaultSort id desc -> terbaru di atas!)
    const firstRow = page.locator('tbody tr').first();
    const postBtn = firstRow.getByRole('button', { name: /^Post$/i }).first();
    await postBtn.waitFor({ state: 'visible', timeout: 10000 });
    await postBtn.click();
    await page.waitForTimeout(500);
    const confirmPost = page.locator('.fi-modal-open .fi-modal-window').last().getByRole('button', { name: /Confirm|Konfirmasi|Ya|Post/i }).first();
    await confirmPost.click();
    await page.waitForTimeout(1800);

    const shot4 = await rep.shot(page, `${TASK_ID}-04-pembelian-posted-terbaru-di-atas.png`, '4. Transaksi Pembelian Posted + Toast Notifikasi + Urutan Terbaru di Atas');

    const ptUiOk = ptUnitOptions.length >= 4 && String(ptQtyBaseVal) === '24';
    rep.step(
        'create_and_post_pt',
        'Transaksi Pembelian memilih Box 12 (isi 12), Qty Diterima 2 -> Qty Terkecil 24 & Posted',
        ptUiOk,
        `unitOptions=${ptUnitOptions.length}, qtyBase=${ptQtyBaseVal}`,
        Date.now() - tPt,
        shot3,
    );

    // =========================================================================
    // 4. VERIFIKASI DB & ISOLASI 2 CABANG
    // =========================================================================
    const tDb = Date.now();
    const res = inspectResults(env);
    const dbOk =
        res.unit_factor === 12 &&
        res.po_item_unit_id === res.unit_id &&
        res.po_item_qty === 2 &&
        res.pt_status === 'posted' &&
        res.pt_detail_unit_id === res.unit_id &&
        res.pt_detail_qty_received === 2 &&
        res.stock_a === 29 &&
        res.stock_b === 5;

    rep.coa({
        label: 'Konversi Stok Pembelian (2 Box x 12 = +24 Pcs) & Isolasi 2 Cabang',
        status: dbOk ? 'passed' : 'failed',
        journal_number: `${res.po_number || '-'} / ${res.pt_no || '-'}`,
        debit_account: `Cabang A (${env.branch_a_name}): 5 -> ${res.stock_a} pcs`,
        credit_account: `Cabang B (${env.branch_b_name}): tetap ${res.stock_b} pcs`,
        debit_total: res.stock_a,
        credit_total: res.stock_b,
        detail: `unit_factor=${res.unit_factor}, po_unit=${res.po_item_unit_id}, pt_unit=${res.pt_detail_unit_id}, pt_status=${res.pt_status}`,
    });
    rep.step('coa_verify', 'DB memverifikasi PO & Pembelian memakai Box 12, stok Cabang A = 29 (+24), Cabang B = 5', dbOk, `stockA=${res.stock_a}, stockB=${res.stock_b}`, Date.now() - tDb, shot4);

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
        cleanupUatData();
    } catch (e) {
        console.error('[CLEANUP DATA WARNING]', e?.message || e);
    }
    try {
        removeTempOwner();
    } catch (e) {
        console.error('[CLEANUP USER WARNING]', e?.message || e);
    }
}

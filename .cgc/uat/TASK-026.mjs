/**
 * Business-Flow UAT for TASK-026:
 *   Rekonsiliasi Ongkir Ekspedisi (Produk & Vendor ASLI dari Database):
 *   1. Buat PO (Approved) memakai produk asli + Pembebanan Ongkir Pihak Ke-3 (KARYA AGUNG PERKASA)
 *      + No. Resi Ekspedisi "RESI-UAT26-PO01" + Ongkir Rp 100.000.
 *   2. Buat 2 Transaksi Pembelian (Posted):
 *      - PT #1 dari PO #1 (verifikasi No. Resi "RESI-UAT26-PO01" otomatis ter-copy dari PO).
 *      - PT #2 langsung tanpa PO memakai produk asli + No. Resi "RESI-UAT26-DIR02" + Ongkir Rp 200.000.
 *      - Verifikasi kolom No. Resi tampil & searchable di tabel Transaksi Pembelian.
 *   3. Pelunasan Hutang Ekspedisi (/backoffice/supplier-payments) dengan 2 kasus selisih sekaligus:
 *      - RESI-UAT26-PO01 (estimasi Rp 100.000) -> dibayar aktual Rp 125.000 (Selisih Tambah +Rp 25.000).
 *      - RESI-UAT26-DIR02 (estimasi Rp 200.000) -> dibayar aktual Rp 180.000 + centang "Lunas Final" (Selisih Kurang -Rp 20.000).
 *      - Total Bayar Kas/Bank = Rp 305.000, Pokok Utang Ongkir Dilunasi = Rp 300.000, Selisih Net = +Rp 5.000.
 *   4. Verifikasi Jurnal COA & DB:
 *      - Debit 211601002 HUTANG ONGKIR = 300.000
 *      - Debit 511201001 BIAYA ANGKUT PEMBELIAN = 5.000
 *      - Kredit Kas/Bank = 305.000 (100% balanced)
 *      - Sisa hutang ongkir kedua PT = Rp 0 & saldo hutang vendor kembali tepat ke saldo awal.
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-026';
const RESI_PO = 'RESI-UAT26-PO01';
const RESI_DIR = 'RESI-UAT26-DIR02';
const INV_PO = 'INV-UAT26-PO01';
const INV_DIR = 'INV-UAT26-DIR02';
const PAY_REF = 'REF-UAT26-SELISIH';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT TASK-026: Rekonsiliasi No. Resi (PO & Pembelian Langsung) + Pelunasan Ongkir dengan Selisih Tambah & Kurang',
    summary: 'Pengujian live UI memakai produk & vendor ekspedisi asli: input No. Resi di PO (otomatis ter-copy ke Pembelian) & Pembelian langsung, pelunasan 2 tagihan ongkir dengan selisih tambah (+Rp 25.000) & selisih kurang final (-Rp 20.000), serta verifikasi jurnal balanced ke COA 211601002 & 511201001.',
    retentionPolicy: 'cleanup',
});

function cleanupUat26() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first() ?? \\App\\Models\\User::orderBy('id')->first();
if ($owner) \\Illuminate\\Support\\Facades\\Auth::login($owner);

// 1. Cancel & delete UAT SupplierPayments first
$payments = \\App\\Models\\SupplierPayment::where('payment_reference', '${PAY_REF}')->get();
foreach ($payments as $sp) {
    if ($sp->status === 'posted') {
        try {
            app(\\App\\Actions\\SupplierPayment\\CancelSupplierPayment::class)->execute($sp);
            $sp->refresh();
        } catch (\\Throwable $e) {}
    }
    \\App\\Models\\JournalEntry::where('reference_type', 'SupplierPayment')->where('reference_id', $sp->id)->each(function ($je) {
        $je->items()->delete();
        $je->delete();
    });
    $sp->items()->delete();
    $sp->delete();
}

// 2. Revert & delete UAT PurchaseTransactions
$pts = \\App\\Models\\PurchaseTransaction::whereIn('shipping_receipt_no', ['${RESI_PO}', '${RESI_DIR}'])
    ->orWhereIn('invoice_number', ['${INV_PO}', '${INV_DIR}'])
    ->get();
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
        \\App\\Models\\JournalEntry::whereIn('reference_type', ['Purchase', 'PurchaseTransaction'])->where('reference_id', $pt->id)->each(function ($je) {
            $je->items()->delete();
            $je->delete();
        });
        $pt->details()->delete();
        $pt->delete();
    }
}

// 3. Delete UAT PurchaseOrders
$pos = \\App\\Models\\PurchaseOrder::where('shipping_receipt_no', '${RESI_PO}')->get();
foreach ($pos as $po) {
    $po->items()->delete();
    $po->delete();
}

echo json_encode(['cleaned' => true]);
`);
}

function prepareRealEnv() {
    return runLaravelPhp(`
$branch = \\App\\Models\\Branch::orderBy('id')->firstOrFail();

$supplier = \\App\\Models\\Supplier::whereRaw('UPPER(status) = ?', ['SUPPLIER'])
    ->orderBy('id')
    ->firstOrFail();

$vendor = \\App\\Models\\Supplier::whereRaw('UPPER(status) = ?', ['VENDOR'])
    ->where('payable_account_code', \\App\\Models\\Supplier::PAYABLE_CODE_SHIPPING)
    ->orderBy('id')
    ->first();
if (!$vendor) {
    $vendor = \\App\\Models\\Supplier::whereRaw('UPPER(status) = ?', ['VENDOR'])->orderBy('id')->firstOrFail();
}

$variant = \\App\\Models\\ProductVariant::with('product')
    ->where('is_active', true)
    ->whereHas('product', fn($q) => $q->where('type', 'physical')->where('is_active', true))
    ->whereHas('branchStocks', fn($q) => $q->where('branch_id', $branch->id))
    ->orderBy('id')
    ->firstOrFail();

$bankAcc = \\App\\Helpers\\AccountHelper::cashAndBankQuery($branch->id)->orderBy('code')->firstOrFail();

echo json_encode([
    'branch_id' => (int) $branch->id,
    'branch_name' => $branch->name,
    'supplier_id' => (int) $supplier->id,
    'supplier_name' => $supplier->name,
    'vendor_id' => (int) $vendor->id,
    'vendor_name' => $vendor->name,
    'vendor_debt_before' => (float) $vendor->outstanding_debt,
    'variant_id' => (int) $variant->id,
    'sku' => $variant->sku,
    'product_name' => $variant->product->name,
    'bank_id' => (int) $bankAcc->id,
    'bank_code' => $bankAcc->code,
    'bank_name' => $bankAcc->name,
]);
`);
}

function verifyDbAndCoa() {
    return runLaravelPhp(`
$po = \\App\\Models\\PurchaseOrder::where('shipping_receipt_no', '${RESI_PO}')->latest('id')->first();
$ptPo = \\App\\Models\\PurchaseTransaction::where('shipping_receipt_no', '${RESI_PO}')->latest('id')->first();
$ptDir = \\App\\Models\\PurchaseTransaction::where('shipping_receipt_no', '${RESI_DIR}')->latest('id')->first();
$sp = \\App\\Models\\SupplierPayment::with(['items', 'supplier'])->where('payment_reference', '${PAY_REF}')->latest('id')->first();

$je = $sp?->journal_entry_id
    ? \\App\\Models\\JournalEntry::with('items.account')->find($sp->journal_entry_id)
    : null;

$debitTotal = $je ? (int) $je->items->sum('debit') : 0;
$creditTotal = $je ? (int) $je->items->sum('credit') : 0;
$apDebit = $je ? (int) $je->items->filter(fn($i) => $i->account?->code === '211601002')->sum('debit') : 0;
$freightDebit = $je ? (int) $je->items->filter(fn($i) => $i->account?->code === '511201001')->sum('debit') : 0;
$freightCredit = $je ? (int) $je->items->filter(fn($i) => $i->account?->code === '511201001')->sum('credit') : 0;
$cashCredit = $je ? (int) $je->items->filter(fn($i) => $i->account_id === $sp->account_id)->sum('credit') : 0;

$itemPo = $sp?->items->firstWhere('purchase_transaction_id', $ptPo?->id);
$itemDir = $sp?->items->firstWhere('purchase_transaction_id', $ptDir?->id);

echo json_encode([
    'po_number' => $po?->po_number,
    'po_resi' => $po?->shipping_receipt_no,
    'pt_po_no' => $ptPo?->transaction_no,
    'pt_po_resi' => $ptPo?->shipping_receipt_no,
    'pt_po_remaining_shipping' => $ptPo ? $ptPo->getRemainingShippingUnpaidAmount() : -1,
    'pt_dir_no' => $ptDir?->transaction_no,
    'pt_dir_resi' => $ptDir?->shipping_receipt_no,
    'pt_dir_remaining_shipping' => $ptDir ? $ptDir->getRemainingShippingUnpaidAmount() : -1,
    'sp_no' => $sp?->payment_no,
    'sp_status' => $sp?->status,
    'sp_total_amount' => $sp ? (int) $sp->total_amount : 0,
    'item_po_adj' => $itemPo ? (int) $itemPo->adjustment_amount : null,
    'item_po_final' => $itemPo ? (bool) $itemPo->is_final_settlement : false,
    'item_dir_adj' => $itemDir ? (int) $itemDir->adjustment_amount : null,
    'item_dir_final' => $itemDir ? (bool) $itemDir->is_final_settlement : false,
    'vendor_debt_after' => $sp?->supplier ? (float) $sp->supplier->fresh()->outstanding_debt : -1,
    'je_no' => $je?->entry_no,
    'je_debit' => $debitTotal,
    'je_credit' => $creditTotal,
    'ap_debit' => $apDebit,
    'freight_debit' => $freightDebit,
    'freight_credit' => $freightCredit,
    'cash_credit' => $cashCredit,
]);
`);
}

async function selectFilamentOption(page, modal, labelRegex, searchText, optionMatchText) {
    const labeled = modal.getByLabel(labelRegex).first();
    if (await labeled.isVisible().catch(() => false)) {
        const tag = await labeled.evaluate((el) => el.tagName.toLowerCase()).catch(() => '');
        if (tag === 'select') {
            await labeled.scrollIntoViewIfNeeded();
            const optVal = await labeled.locator('option').evaluateAll((opts, txt) => {
                const found = opts.find((o) => (o.textContent || '').toLowerCase().includes(txt.toLowerCase()));
                return found ? found.value : null;
            }, optionMatchText);
            if (optVal !== null) {
                await labeled.selectOption(optVal);
                await page.waitForTimeout(600);
                return;
            }
        }
    }

    const wrp = modal.locator('[data-field-wrapper], .fi-fo-field-wrp')
        .filter({ has: page.locator('label', { hasText: labelRegex }) })
        .last();
    await wrp.scrollIntoViewIfNeeded();
    const nativeSel = wrp.locator('select').first();
    if (await nativeSel.isVisible().catch(() => false)) {
        const optVal = await nativeSel.locator('option').evaluateAll((opts, txt) => {
            const found = opts.find((o) => (o.textContent || '').toLowerCase().includes(txt.toLowerCase()));
            return found ? found.value : null;
        }, optionMatchText);
        if (optVal !== null) {
            await nativeSel.selectOption(optVal);
            await page.waitForTimeout(600);
            return;
        }
    }
    const btn = wrp.locator('button.fi-select-input-btn').first();
    await btn.click();
    await page.waitForTimeout(400);
    const searchInput = page.locator('.fi-select-input-search-ctn input:visible').last();
    if (searchText && await searchInput.isVisible().catch(() => false)) {
        await searchInput.fill(searchText);
        await page.waitForTimeout(700);
    }
    const opt = page.locator('[role="option"]:visible').filter({ hasText: optionMatchText }).first();
    await opt.waitFor({ state: 'visible', timeout: 8000 });
    await opt.click();
    await page.waitForTimeout(700);
}

let browser;
try {
    const t0 = Date.now();
    setupTempOwner(0);
    cleanupUat26();
    const env = prepareRealEnv();
    rep.step(
        'setup',
        `Siapkan produk & vendor ASLI: [${env.sku}] ${env.product_name} | Vendor: ${env.vendor_name}`,
        Boolean(env.variant_id && env.vendor_id && env.supplier_id && env.bank_id),
        `branch=${env.branch_name}, supplier=${env.supplier_name}, bank=${env.bank_code}`,
        Date.now() - t0,
    );

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginBackOffice(page);
    rep.step('login', 'Login ke Backoffice Filament', true, page.url(), Date.now() - tLogin);

    // =========================================================================
    // 1. BUAT PO (APPROVED) DENGAN NO. RESI EKSPEDISI & ONGKIR Rp 100.000
    // =========================================================================
    const tPo = Date.now();
    await page.goto(`${BASE_URL}/backoffice/purchase-orders`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);

    await page.getByRole('button', { name: /New|Tambah|Buat/i }).first().click();
    const poModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await poModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(600);

    await selectFilamentOption(page, poModal, /^\s*Supplier/i, env.supplier_name.slice(0, 8), env.supplier_name.slice(0, 8));
    await selectFilamentOption(page, poModal, /^\s*Status/i, '', 'Approved');

    // Seksi Informasi Pengiriman (Logistik)
    await selectFilamentOption(page, poModal, /Pembebanan Ongkir/i, '', 'Pihak Ke-3');
    await selectFilamentOption(page, poModal, /Vendor Ekspedisi/i, env.vendor_name.slice(0, 8), env.vendor_name.slice(0, 8));

    const poResiInput = poModal.getByLabel(/No\. Resi Ekspedisi/i).first();
    await poResiInput.scrollIntoViewIfNeeded();
    await poResiInput.fill(RESI_PO);

    const poOngkirInput = poModal.getByLabel(/Biaya Kirim \(Ongkir\)/i).first();
    await poOngkirInput.fill('100000');
    await poOngkirInput.blur();
    await page.waitForTimeout(400);

    // Pilih produk asli di repeater PO
    const poProdBtn = poModal.locator('button.fi-select-input-btn').filter({ hasText: /Pilih Produk/i }).first();
    await poProdBtn.scrollIntoViewIfNeeded();
    await poProdBtn.click();
    await page.waitForTimeout(400);
    const poProdSearch = page.locator('.fi-select-input-search-ctn input:visible').last();
    await poProdSearch.fill(env.sku);
    await page.waitForTimeout(900);
    await page.locator('[role="option"]:visible').filter({ hasText: env.sku }).first().click();
    await page.waitForTimeout(900);

    const poPriceInput = poModal.locator('input[placeholder*="Harga"]').first();
    if (await poPriceInput.isVisible().catch(() => false)) {
        const curVal = (await poPriceInput.inputValue()).replace(/\D/g, '');
        if (!curVal || Number(curVal) <= 0) {
            await poPriceInput.fill('500000');
            await poPriceInput.blur();
            await page.waitForTimeout(300);
        }
    }

    await poResiInput.scrollIntoViewIfNeeded();
    const shot1 = await rep.shot(page, `${TASK_ID}-01-po-dengan-no-resi.png`, `1. PO Approved dengan No. Resi ${RESI_PO} & Ongkir Rp 100.000`);

    await poModal.getByRole('button', { name: /^Create$|^Buat$|^Simpan$/i }).first().click();
    await poModal.waitFor({ state: 'hidden', timeout: 15000 });
    await page.waitForTimeout(1200);

    const poCreated = runLaravelPhp(`
$po = \\App\\Models\\PurchaseOrder::where('shipping_receipt_no', '${RESI_PO}')->latest('id')->first();
echo json_encode(['po_number' => $po?->po_number, 'status' => $po?->status, 'resi' => $po?->shipping_receipt_no]);
`);
    rep.step(
        'create_po_with_resi',
        `Buat PO Approved (${poCreated.po_number}) dengan No. Resi ${RESI_PO} & Ongkir Rp 100.000`,
        Boolean(poCreated.po_number && poCreated.resi === RESI_PO),
        `po=${poCreated.po_number}, status=${poCreated.status}, resi=${poCreated.resi}`,
        Date.now() - tPo,
        shot1,
    );

    // =========================================================================
    // 2. BUAT 2 TRANSAKSI PEMBELIAN (POSTED): DARI PO #1 + LANGSUNG TANPA PO
    // =========================================================================
    const tPt = Date.now();
    await page.goto(`${BASE_URL}/backoffice/purchase-transactions`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);

    // 2a. PT #1 dari PO #1 (verifikasi No. Resi otomatis ter-copy)
    await page.getByRole('button', { name: /New|Tambah|Buat/i }).first().click();
    let ptModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await ptModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(600);

    await selectFilamentOption(page, ptModal, /Purchase Order|Rujukan PO/i, poCreated.po_number, poCreated.po_number);
    await page.waitForTimeout(1200);

    const copiedResiVal = await ptModal.getByLabel(/No\. Resi Ekspedisi/i).first().inputValue();
    const invInput1 = ptModal.getByLabel(/Nomor Faktur|Invoice/i).first();
    if (await invInput1.isVisible().catch(() => false)) {
        await invInput1.fill(INV_PO);
    }
    await ptModal.getByRole('button', { name: /^Create$|^Buat$|^Simpan$/i }).first().click();
    await ptModal.waitFor({ state: 'hidden', timeout: 15000 });
    await page.waitForTimeout(1500);

    // 2b. PT #2 langsung tanpa PO (produk asli + No. Resi RESI-UAT26-DIR02 + Ongkir Rp 200.000)
    await page.getByRole('button', { name: /New|Tambah|Buat/i }).first().click();
    ptModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await ptModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(600);

    await selectFilamentOption(page, ptModal, /^\s*Supplier/i, env.supplier_name.slice(0, 8), env.supplier_name.slice(0, 8));
    await selectFilamentOption(page, ptModal, /Jenis Pembelian/i, '', 'Kredit');
    const tempoInput = ptModal.getByLabel(/Tempo/i).first();
    if (await tempoInput.isVisible().catch(() => false)) {
        await tempoInput.fill('30');
        await tempoInput.blur();
        await page.waitForTimeout(500);
    }
    const invInput2 = ptModal.getByLabel(/Nomor Faktur|Invoice/i).first();
    if (await invInput2.isVisible().catch(() => false)) {
        await invInput2.fill(INV_DIR);
    }

    await selectFilamentOption(page, ptModal, /Pembebanan Ongkir/i, '', 'Pihak Ke-3');
    await selectFilamentOption(page, ptModal, /Vendor Ekspedisi/i, env.vendor_name.slice(0, 8), env.vendor_name.slice(0, 8));

    const ptResiInput2 = ptModal.getByLabel(/No\. Resi Ekspedisi/i).first();
    await ptResiInput2.scrollIntoViewIfNeeded();
    await ptResiInput2.fill(RESI_DIR);

    const ptOngkirInput2 = ptModal.getByLabel(/Biaya Kirim \(Ongkir\)/i).first();
    await ptOngkirInput2.fill('200000');
    await ptOngkirInput2.blur();
    await page.waitForTimeout(400);

    const ptProdBtn = ptModal.locator('button.fi-select-input-btn').filter({ hasText: /Pilih Produk/i }).first();
    await ptProdBtn.scrollIntoViewIfNeeded();
    await ptProdBtn.click();
    await page.waitForTimeout(400);
    const ptProdSearch = page.locator('.fi-select-input-search-ctn input:visible').last();
    await ptProdSearch.fill(env.sku);
    await page.waitForTimeout(900);
    await page.locator('[role="option"]:visible').filter({ hasText: env.sku }).first().click();
    await page.waitForTimeout(900);

    const qtyRecvInput = ptModal.locator('input[placeholder*="Qty Terima"]').first();
    if (await qtyRecvInput.isVisible().catch(() => false)) {
        await qtyRecvInput.fill('2');
        await qtyRecvInput.blur();
        await page.waitForTimeout(300);
    }
    const buyPriceInput = ptModal.locator('input[placeholder*="Harga Beli"]').first();
    if (await buyPriceInput.isVisible().catch(() => false)) {
        const curBuy = (await buyPriceInput.inputValue()).replace(/\D/g, '');
        if (!curBuy || Number(curBuy) <= 0) {
            await buyPriceInput.fill('500000');
            await buyPriceInput.blur();
            await page.waitForTimeout(300);
        }
    }

    await ptModal.getByRole('button', { name: /^Create$|^Buat$|^Simpan$/i }).first().click();
    await ptModal.waitFor({ state: 'hidden', timeout: 15000 });
    await page.waitForTimeout(1500);

    // Cari "RESI-UAT26" di tabel Transaksi Pembelian, lalu Post kedua transaksi
    const tableSearch = page.locator('input[type="search"]').first();
    await tableSearch.fill('RESI-UAT26');
    await page.waitForTimeout(1200);

    for (const resiCode of [RESI_PO, RESI_DIR]) {
        const ptRow = page.locator('tbody tr').filter({ hasText: resiCode }).first();
        await ptRow.waitFor({ state: 'visible', timeout: 10000 });
        const postBtn = ptRow.getByRole('button', { name: /Post/i }).first();
        if (await postBtn.isVisible().catch(() => false)) {
            await postBtn.click();
            const confirmModal = page.locator('.fi-modal-open .fi-modal-window').last();
            await confirmModal.waitFor({ state: 'visible', timeout: 8000 });
            await confirmModal.getByRole('button', { name: /Post|Confirm|Konfirmasi|Ya/i }).last().click();
            await confirmModal.waitFor({ state: 'hidden', timeout: 15000 }).catch(() => {});
            await page.waitForTimeout(1200);
        }
    }

    const resi1InTable = await page.getByText(RESI_PO).first().isVisible().catch(() => false);
    const resi2InTable = await page.getByText(RESI_DIR).first().isVisible().catch(() => false);
    const shot2 = await rep.shot(page, `${TASK_ID}-02-tabel-pembelian-no-resi.png`, `2. Tabel Transaksi Pembelian menampilkan & mencari No. Resi (${RESI_PO} & ${RESI_DIR})`);

    rep.step(
        'create_pt_from_po_and_direct',
        `Buat PT #1 dari PO (No. Resi auto-copy=${copiedResiVal}) & PT #2 langsung (${RESI_DIR})`,
        copiedResiVal === RESI_PO && resi1InTable && resi2InTable,
        `copiedResi=${copiedResiVal}, resi1InTable=${resi1InTable}, resi2InTable=${resi2InTable}`,
        Date.now() - tPt,
        shot2,
    );

    // =========================================================================
    // 3. PELUNASAN HUTANG EKSPEDISI DENGAN 2 KASUS SELISIH (TAMBAH & KURANG)
    // =========================================================================
    const tPay = Date.now();
    await page.goto(`${BASE_URL}/backoffice/supplier-payments`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(800);

    await page.getByRole('button', { name: /New|Tambah|Buat/i }).first().click();
    const payModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await payModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(600);

    await selectFilamentOption(page, payModal, /Supplier \/ Vendor/i, env.vendor_name.slice(0, 8), env.vendor_name.slice(0, 8));
    await page.waitForTimeout(1200);
    await selectFilamentOption(page, payModal, /Akun Kas \/ Bank/i, env.bank_code, env.bank_code);

    const refInput = payModal.getByLabel(/Referensi Pembayaran/i).first();
    await refInput.fill(PAY_REF);
    await selectFilamentOption(page, payModal, /^\s*Status/i, '', 'Posted');

    // Cari baris repeater yang memuat RESI-UAT26-PO01 (estimasi 100.000 -> bayar 125.000 = +25.000 Tambah)
    const rowPo = payModal.locator('.sp-items-grid').filter({ hasText: RESI_PO }).first();
    await rowPo.waitFor({ state: 'visible', timeout: 10000 });
    await rowPo.scrollIntoViewIfNeeded();
    const rowPoPaidInput = rowPo.locator('input[type="text"]').first();
    await rowPoPaidInput.fill('125000');
    await rowPoPaidInput.blur();
    await page.waitForTimeout(900);

    // Cari baris repeater yang memuat RESI-UAT26-DIR02 (estimasi 200.000 -> bayar 180.000 + centang Lunas Final = -20.000 Kurang)
    const rowDir = payModal.locator('.sp-items-grid').filter({ hasText: RESI_DIR }).first();
    await rowDir.waitFor({ state: 'visible', timeout: 10000 });
    await rowDir.scrollIntoViewIfNeeded();
    const rowDirPaidInput = rowDir.locator('input[type="text"]').first();
    await rowDirPaidInput.fill('180000');
    await rowDirPaidInput.blur();
    await page.waitForTimeout(1000);

    // Centang checkbox "Lunas Final" pada baris RESI-UAT26-DIR02
    const finalCheckbox = rowDir.getByLabel(/Lunas Final/i).first();
    await finalCheckbox.waitFor({ state: 'visible', timeout: 8000 });
    await finalCheckbox.check();
    await page.waitForTimeout(900);

    const overLabelVisible = await rowPo.getByText(/25\.000.*Tambah/i).first().isVisible().catch(() => false);
    const underLabelVisible = await rowDir.getByText(/20\.000.*Kurang/i).first().isVisible().catch(() => false);
    const summaryAdjVisible = await payModal.getByText(/Selisih Ongkir \(COA 511201001\)/i).first().isVisible().catch(() => false);

    // Scroll ke ringkasan agar kedua baris + ringkasan terlihat jelas di screenshot
    await payModal.getByText(/Ringkasan Pembayaran/i).first().scrollIntoViewIfNeeded();
    await page.waitForTimeout(400);
    const shot3 = await rep.shot(page, `${TASK_ID}-03-pelunasan-ongkir-selisih.png`, '3. Pelunasan Ongkir: +Rp 25.000 (Tambah) & -Rp 20.000 (Kurang Final) + Ringkasan COA 511201001');

    await payModal.getByRole('button', { name: /^Create$|^Buat$|^Simpan$/i }).first().click();
    await payModal.waitFor({ state: 'hidden', timeout: 15000 });
    await page.waitForTimeout(1500);

    const shot4 = await rep.shot(page, `${TASK_ID}-04-pelunasan-posted.png`, '4. Pelunasan Hutang Ekspedisi berhasil diposting (Rp 305.000)');

    rep.step(
        'settle_shipping_with_adjustments',
        'Pelunasan 2 resi ongkir sekaligus: +Rp 25.000 (Tambah) & -Rp 20.000 (Kurang Final) -> Posted',
        overLabelVisible && underLabelVisible && summaryAdjVisible,
        `overLabel=${overLabelVisible}, underLabel=${underLabelVisible}, summaryAdj=${summaryAdjVisible}`,
        Date.now() - tPay,
        shot3,
    );

    // =========================================================================
    // 4. VERIFIKASI DATABASE, SALDO HUTANG VENDOR & JURNAL COA (211601002 & 511201001)
    // =========================================================================
    const tCoa = Date.now();
    const db = verifyDbAndCoa();
    const debtRestoredExact = Math.abs(db.vendor_debt_after - env.vendor_debt_before) < 0.01;
    const coaOk = db.sp_status === 'posted'
        && db.sp_total_amount === 305000
        && db.item_po_adj === 25000
        && db.item_po_final === true
        && db.item_dir_adj === -20000
        && db.item_dir_final === true
        && db.pt_po_remaining_shipping === 0
        && db.pt_dir_remaining_shipping === 0
        && db.je_debit === 305000
        && db.je_credit === 305000
        && db.ap_debit === 300000
        && db.freight_debit === 5000
        && db.cash_credit === 305000
        && debtRestoredExact;

    rep.coa({
        label: 'Pelunasan Ongkir Multi-Resi + Selisih Net (+25rb - 20rb = +5rb)',
        status: coaOk ? 'passed' : 'failed',
        journal_number: db.je_no || '-',
        debit_account: `211601002 HUTANG ONGKIR (300.000) + 511201001 BIAYA ANGKUT PEMBELIAN (5.000)`,
        creditAccount: `${env.bank_code} ${env.bank_name} (305.000)`,
        credit_account: `${env.bank_code} ${env.bank_name} (305.000)`,
        debit_total: db.je_debit,
        credit_total: db.je_credit,
        detail: `remPO=${db.pt_po_remaining_shipping}, remDir=${db.pt_dir_remaining_shipping}, vendorDebtBefore=${env.vendor_debt_before}, after=${db.vendor_debt_after}`,
    });

    rep.step(
        'coa_verify',
        'Verifikasi Jurnal Balanced (Debit 305.000 = Kredit 305.000), Sisa Ongkir = 0 & Saldo Vendor Akurat',
        coaOk,
        `je=${db.je_no}, D=${db.je_debit}, K=${db.je_credit}, apD=${db.ap_debit}, freightD=${db.freight_debit}, adjPO=${db.item_po_adj}, adjDir=${db.item_dir_adj}, debtExact=${debtRestoredExact}`,
        Date.now() - tCoa,
        shot4,
    );

    rep.zeroErrorGate();
    rep.write('passed');
    console.log(`\nBUSINESS-FLOW UAT ${TASK_ID} PASSED`);
} catch (err) {
    console.error('[UAT ERROR]', err?.message || err);
    rep.write('failed');
    process.exitCode = 1;
} finally {
    if (browser) await browser.close().catch(() => {});
    try { cleanupUat26(); } catch (e) { console.error('[CLEANUP DATA WARNING]', e?.message || e); }
    try { removeTempOwner(); } catch (e) { console.error('[CLEANUP USER WARNING]', e?.message || e); }
}

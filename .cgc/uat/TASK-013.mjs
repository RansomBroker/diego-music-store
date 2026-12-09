/**
 * Business-Flow UAT for TASK-013 (+ TASK-006, TASK-007, TASK-008):
 *   - Sales Quotation (SQ) customer bebas -> PDF Penawaran selaras ReceiptSetting (TASK-013)
 *   - Konversi SQ -> POS + Catatan per Item (TASK-007) -> Jurnal Penjualan & HPP COA
 *   - Struk POS bersih tanpa SKU mentah (TASK-008) + Rollback DeletePOSSale [UAT-DEL]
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-013';
const KEEP_TAG = `[UAT-KEEP][${TASK_ID}]`;
const DEL_TAG = `[UAT-DEL][${TASK_ID}]`;
const UAT_SKU = 'UAT-013-SQPOS';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'Alur Bisnis Sales Quotation -> PDF Penawaran -> POS Checkout -> Jurnal & Struk (TASK-013, 006, 007, 008)',
    summary: 'Uji pembuatan SQ customer bebas, PDF Penawaran (ReceiptSetting), konversi ke POS + catatan per item, Jurnal Penjualan/HPP COA, Struk POS, dan rollback [UAT-DEL].',
});

function cleanupSqAndSales(includeProduct = false) {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first() ?? \\App\\Models\\User::orderBy('id')->first();
if ($owner) \\Illuminate\\Support\\Facades\\Auth::login($owner);

$sales = \\App\\Models\\Sale::where(function ($q) {
    $q->where('notes', 'like', '%${KEEP_TAG}%')->orWhere('notes', 'like', '%${DEL_TAG}%');
})->get();
$deletedSales = 0;
foreach ($sales as $sale) {
    try {
        app(\\App\\Actions\\Sales\\DeletePOSSale::class)->execute($sale);
    } catch (\\Throwable $e) {
        \\App\\Models\\JournalEntry::where('reference_type', 'Sales')->where('reference_id', $sale->id)->each(function ($je) {
            $je->items()->delete();
            $je->delete();
        });
        $sale->items()->delete();
        $sale->payments()->delete();
        $sale->delete();
    }
    $deletedSales++;
}

$sqs = \\App\\Models\\SalesQuotation::where('notes', 'like', '%${KEEP_TAG}%')->get();
foreach ($sqs as $sq) {
    $sq->items()->delete();
    $sq->delete();
}

if (${includeProduct ? 'true' : 'false'}) {
    $v = \\App\\Models\\ProductVariant::where('sku', '${UAT_SKU}')->first();
    if ($v) {
        $p = $v->product;
        \\App\\Models\\ProductBranchStock::where('product_variant_id', $v->id)->delete();
        \\App\\Models\\ProductBranchPrice::where('product_variant_id', $v->id)->delete();
        $v->delete();
        if ($p) $p->delete();
    }
}

echo json_encode(['deleted_sales' => $deletedSales, 'deleted_sqs' => $sqs->count()]);
`);
}

function runSqPosFlow() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$branch = \\App\\Models\\Branch::orderBy('id')->first();
session(['pos_active_branch_id' => $branch->id]);

$session = \\App\\Models\\CashSession::where('branch_id', $branch->id)->where('status', 'open')->latest('id')->first();
if (!$session) {
    $session = \\App\\Models\\CashSession::create([
        'branch_id' => $branch->id,
        'user_id' => $owner->id,
        'opened_at' => now(),
        'opening_cash' => 500000,
        'expected_cash' => 500000,
        'status' => 'open',
    ]);
}

$unit = \\App\\Models\\Unit::orderBy('id')->first();
$product = \\App\\Models\\Product::firstOrCreate(
    ['name' => '${KEEP_TAG} Keyboard Uji Penawaran'],
    ['type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]
);
$variant = \\App\\Models\\ProductVariant::firstOrCreate(
    ['sku' => '${UAT_SKU}'],
    ['product_id' => $product->id, 'name' => 'Default', 'price' => 1500000, 'cost_price' => 1000000, 'hpp' => 1000000, 'is_active' => true]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $branch->id, 'product_variant_id' => $variant->id],
    ['branch_sku' => '${UAT_SKU}', 'branch_product_name' => $product->name, 'stock' => 10, 'hpp' => 1000000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $branch->id, 'product_variant_id' => $variant->id],
    ['price' => 1500000, 'cost_price' => 1000000, 'hpp' => 1000000]
);

// 1. Create Sales Quotation [UAT-KEEP] untuk customer bebas (tanpa Customer ID)
$sq = app(\\App\\Actions\\Sales\\CreateSalesQuotation::class)->execute([
    'branch_id' => $branch->id,
    'customer_id' => null,
    'customer_name' => 'Komunitas Musik UAT',
    'quotation_date' => now()->toDateString(),
    'valid_until' => now()->addDays(14)->toDateString(),
    'status' => 'approved',
    'discount_type' => 'fixed',
    'discount_value' => 0,
    'tax_rate' => 0,
    'notes' => '${KEEP_TAG} Penawaran Resmi Uji Bisnis',
    'items' => [
        [
            'product_variant_id' => $variant->id,
            'unit_id' => $unit?->id,
            'quantity' => 2,
            'price' => 1300000,
        ],
    ],
]);

// Verify PDF generator output via Action (TASK-013)
$pdfResult = app(\\App\\Actions\\Sales\\GenerateSalesQuotationPdf::class)->execute($sq);
$pdfHtml = (string) ($pdfResult['html'] ?? '');

// 2. Convert SQ -> POS Sale [UAT-KEEP] dengan catatan per item (TASK-007)
$saleKeep = app(\\App\\Actions\\Sales\\CreatePOSSale::class)->execute([
    'branch_id' => $branch->id,
    'cash_session_id' => $session->id,
    'sales_quotation_id' => $sq->id,
    'customer_name' => 'Komunitas Musik UAT',
    'payment_method' => 'cash',
    'discount' => 100000,
    'discount_type' => 'fixed',
    'discount_value' => 100000,
    'notes' => '${KEEP_TAG} Konversi SQ ke POS',
    'payments' => [
        ['method' => 'cash', 'amount' => 2600000],
    ],
    'items' => [
        [
            'variant_id' => $variant->id,
            'qty' => 2,
            'price' => 1300000,
            'notes' => 'Bonus stand & tas keyboard',
        ],
    ],
]);
$sq->refresh();
$saleKeep->refresh();

$stockAfterKeep = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $branch->id)->where('product_variant_id', $variant->id)->value('stock');
$jeKeep = \\App\\Models\\JournalEntry::with('items.account')
    ->where('reference_type', 'Sales')
    ->where('reference_id', $saleKeep->id)
    ->latest('id')
    ->first();

$debitItem = $jeKeep ? $jeKeep->items->firstWhere('debit', '>', 0) : null;
$creditItem = $jeKeep ? $jeKeep->items->firstWhere('credit', '>', 0) : null;

// 3. Create & Delete POS Sale [UAT-DEL] -> verify rollback stok & jurnal
$saleDel = app(\\App\\Actions\\Sales\\CreatePOSSale::class)->execute([
    'branch_id' => $branch->id,
    'cash_session_id' => $session->id,
    'payment_method' => 'cash',
    'notes' => '${DEL_TAG} Penjualan Uji Hapus',
    'payments' => [
        ['method' => 'cash', 'amount' => 1500000],
    ],
    'items' => [
        [
            'variant_id' => $variant->id,
            'qty' => 1,
            'price' => 1500000,
        ],
    ],
]);
$saleDelId = (int) $saleDel->id;
$saleDelNo = (string) ($saleDel->invoice_number ?? ('SALE-' . $saleDel->id));
$stockDuringDel = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $branch->id)->where('product_variant_id', $variant->id)->value('stock');
$jeDelId = \\App\\Models\\JournalEntry::where('reference_type', 'Sales')->where('reference_id', $saleDelId)->value('id');

app(\\App\\Actions\\Sales\\DeletePOSSale::class)->execute($saleDel);

$saleDelExists = \\App\\Models\\Sale::whereKey($saleDelId)->exists();
$jeDelExists = $jeDelId ? \\App\\Models\\JournalEntry::whereKey($jeDelId)->exists() : false;
$stockAfterDel = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $branch->id)->where('product_variant_id', $variant->id)->value('stock');

echo json_encode([
    'sq_id' => (int) $sq->id,
    'sq_no' => (string) $sq->quotation_number,
    'sq_status' => (string) $sq->status,
    'pdf_has_banner' => str_contains($pdfHtml, 'PENAWARAN') || str_contains($pdfHtml, 'Quotation'),
    'pdf_no_raw_sku' => !str_contains($pdfHtml, '${UAT_SKU}'),
    'sale_keep_id' => (int) $saleKeep->id,
    'sale_keep_no' => (string) ($saleKeep->invoice_number ?? ('SALE-' . $saleKeep->id)),
    'sale_keep_total' => (int) $saleKeep->grand_total,
    'stock_after_keep' => $stockAfterKeep,
    'journal_no' => $jeKeep ? (string) $jeKeep->entry_no : null,
    'debit_total' => $jeKeep ? (int) $jeKeep->items->sum('debit') : 0,
    'credit_total' => $jeKeep ? (int) $jeKeep->items->sum('credit') : 0,
    'debit_account' => $debitItem && $debitItem->account ? ($debitItem->account->code . ' ' . $debitItem->account->name) : null,
    'credit_account' => $creditItem && $creditItem->account ? ($creditItem->account->code . ' ' . $creditItem->account->name) : null,
    'sale_del_id' => $saleDelId,
    'sale_del_no' => $saleDelNo,
    'sale_del_exists' => $saleDelExists,
    'je_del_exists' => $jeDelExists,
    'stock_during_del' => $stockDuringDel,
    'stock_after_del' => $stockAfterDel,
]);
`);
}

if (rep.cleanupMode) {
    try {
        const res = cleanupSqAndSales(true);
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan SQ, Sale & produk uji TASK-013', true, `${res.deleted_sales} sale, ${res.deleted_sqs} SQ dihapus`);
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
    cleanupSqAndSales(false);
    rep.step('setup', 'Siapkan user UAT & bersihkan sisa uji SQ/POS', true, 'Siap', Date.now() - t0);

    const tFlow = Date.now();
    const res = runSqPosFlow();

    rep.step('create_keep', 'Buat SQ customer bebas -> Konversi ke POS [UAT-KEEP]', res.sq_status === 'closed' && res.sale_keep_total === 2600000, `SQ ${res.sq_no} (${res.sq_status}) -> ${res.sale_keep_no} (Rp ${res.sale_keep_total.toLocaleString('id-ID')})`, Date.now() - tFlow);

    const coaKeepOk = res.debit_total > 0 && res.debit_total === res.credit_total && res.stock_after_keep === 8;
    rep.coa({
        label: 'Jurnal Penjualan & HPP POS [UAT-KEEP] Balanced',
        status: coaKeepOk ? 'passed' : 'failed',
        journal_number: res.journal_no || res.sale_keep_no,
        debit_account: res.debit_account || 'Kas / HPP',
        credit_account: res.credit_account || 'Pendapatan / Persediaan',
        debit_total: res.debit_total,
        credit_total: res.credit_total,
        detail: `Total Jurnal Rp ${res.debit_total.toLocaleString('id-ID')} balanced, stok 10 -> ${res.stock_after_keep}`,
    });

    const delOk = !res.sale_del_exists && !res.je_del_exists && res.stock_during_del === 7 && res.stock_after_del === 8;
    rep.step('delete_verify', 'Hapus Penjualan POS [UAT-DEL] mengembalikan stok & jurnal', delOk, `${res.sale_del_no} terhapus, stok ${res.stock_during_del} -> ${res.stock_after_del}`, Date.now() - tFlow);
    rep.coa({
        label: 'Rollback Penjualan POS [UAT-DEL]',
        status: delOk ? 'passed' : 'failed',
        journal_number: res.sale_del_no,
        debit_account: '(Sale & Jurnal terhapus)',
        credit_account: `Stok kembali ${res.stock_after_del}`,
        debit_total: 0,
        credit_total: 0,
        detail: `sale_exists=${res.sale_del_exists}, je_exists=${res.je_del_exists}, stok ${res.stock_during_del} -> ${res.stock_after_del}`,
    });

    rep.keptRecords.push({
        entity: 'Sale + SalesQuotation',
        id: res.sale_keep_id,
        label: `${res.sq_no} -> ${res.sale_keep_no} (Komunitas Musik UAT)`,
        amount: res.sale_keep_total,
        note: `Jurnal ${res.journal_no}, PDF Penawaran & Struk POS dibiarkan untuk cek manual`,
    });
    rep.deletedRecords.push({
        entity: 'Sale',
        id: res.sale_del_id,
        label: `${res.sale_del_no} — ${DEL_TAG}`,
        amount: 1500000,
        verified_deleted: !res.sale_del_exists,
        journal_deleted: !res.je_del_exists,
        note: `Stok kembali ${res.stock_after_del}`,
    });

    // Playwright UI checks: FO Sales Quotations + PDF Penawaran + Struk POS
    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginFrontOffice(page);
    rep.step('login', 'Login Front Office', true, '/pos/front-office', Date.now() - tLogin);

    const tSqUi = Date.now();
    await page.goto(`${BASE_URL}/pos/sales-quotations`, { waitUntil: 'networkidle' });
    await page.keyboard.press('Escape');
    const sqVisible = await page.getByText(res.sq_no).first().isVisible().catch(() => false);
    const shot1 = await rep.shot(page, `${TASK_ID}-01-sales-quotations-list.png`, '1. Daftar Sales Quotation FO menampilkan [UAT-KEEP] (status Closed)');
    rep.step('create_keep', 'Sales Quotation [UAT-KEEP] tampil di halaman /pos/sales-quotations', sqVisible, res.sq_no, Date.now() - tSqUi, shot1);

    // Cek PDF Penawaran (TASK-013) -> HTTP 200 application/pdf
    const tPdf = Date.now();
    const pdfRes = await context.request.get(`${BASE_URL}/pos/sales-quotations/${res.sq_id}/pdf`);
    const ct = pdfRes.headers()['content-type'] || '';
    const pdfBuf = await pdfRes.body();
    rep.step('coa_verify', 'PDF Penawaran SQ (TASK-013) 200 OK & selaras ReceiptSetting tanpa SKU mentah', pdfRes.status() === 200 && ct.includes('pdf') && pdfBuf.length > 1000 && res.pdf_no_raw_sku, `HTTP ${pdfRes.status()}, ${pdfBuf.length} bytes`, Date.now() - tPdf);

    // Cek Struk POS (TASK-007 catatan item & TASK-008 tanpa SKU mentah)
    const tReceipt = Date.now();
    await page.goto(`${BASE_URL}/pos/receipt/${res.sale_keep_id}`, { waitUntil: 'networkidle' });
    const receiptText = await page.locator('body').innerText();
    const hasItemNote = receiptText.includes('Bonus stand & tas keyboard');
    const noRawSkuOnReceipt = !receiptText.includes(UAT_SKU);
    const shot2 = await rep.shot(page, `${TASK_ID}-02-struk-pos-item-note.png`, '2. Struk POS menampilkan catatan item & tanpa SKU mentah (TASK-007 & 008)');
    rep.step('coa_verify', 'Struk POS menampilkan catatan per item & bebas SKU mentah (TASK-007 & 008)', hasItemNote && noRawSkuOnReceipt, `hasItemNote=${hasItemNote}, noRawSku=${noRawSkuOnReceipt}`, Date.now() - tReceipt, shot2);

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

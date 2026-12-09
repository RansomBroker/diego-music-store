/**
 * Business-Flow UAT for TASK-007:
 *   "Tampilkan Catatan per Item POS pada Struk & Dokumen Cetak"
 *
 * Menguji secara end-to-end:
 *   1. Persistensi `sale_items.notes` lewat `CreatePOSSale` & `UpdatePOSSale` (`[UAT-KEEP]` dibiarkan di DB):
 *        - Item 1 memiliki catatan: `SN: UAT-998877 - Free setting senar + Gigbag <ok>`
 *        - Item 2 tidak memiliki catatan (whitespace `'   '`, lalu `null`) -> DILARANG mencetak baris `Catatan:` kosong.
 *   2. Verifikasi Jurnal COA Penjualan & HPP `[UAT-KEEP]` balanced, dan rollback Penjualan `[UAT-DEL]`.
 *   3. Verifikasi seluruh template cetak POS via Playwright browser & request:
 *        - `/pos/receipt/{id}` (Thermal browser receipt: Catatan: tepat 1x, anti-XSS escaped `&lt;ok&gt;`)
 *        - `/pos/receipt/{id}?format=invoice` (Invoice cetak: Catatan: tepat 1x)
 *        - `/pos/receipt/{id}/raw-text` (ESC/POS direct print text: `200 text/plain`, `Catatan:` tepat 1x)
 *        - `/pos/receipt-draft?format=bill|large|invoice&data=...` (Draft Bill/Large/Invoice sebelum bayar)
 *        - Render HTML `pos.receipt-pdf` (PDF template) memiliki `Catatan:` tepat 1x.
 *   4. Verifikasi UI Live POS Kasir (`/pos`) -> tambah item ke keranjang & ketik catatan per item di UI -> clear cart.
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-007';
const KEEP_TAG = `[UAT-KEEP][${TASK_ID}]`;
const DEL_TAG = `[UAT-DEL][${TASK_ID}]`;
const SKU_NOTE = 'UAT-007-NOTE';
const SKU_EMPTY = 'UAT-007-EMPTY';
const PROD_NOTE_NAME = `${KEEP_TAG} Gitar Akustik Setting Senar`;
const PROD_EMPTY_NAME = `${KEEP_TAG} Pick Gitar Standar`;

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT Catatan per Item POS pada Struk, Invoice, Draft & Thermal ESC/POS (TASK-007)',
    summary: 'Verifikasi persistensi sale_items.notes via Create/UpdatePOSSale, tampilan Struk Thermal, Invoice, Draft Bill/Large/Invoice, Raw ESC/POS Text (hanya cetak item bernote, anti-XSS), POS Cart UI, serta Jurnal COA & rollback [UAT-DEL].',
});

function cleanupTask007(includeKeep = false) {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first() ?? \\App\\Models\\User::orderBy('id')->first();
if ($owner) \\Illuminate\\Support\\Facades\\Auth::login($owner);

$tags = ${includeKeep ? `['${KEEP_TAG}', '${DEL_TAG}']` : `['${DEL_TAG}']`};
$sales = \\App\\Models\\Sale::where(function ($q) use ($tags) {
    foreach ($tags as $t) $q->orWhere('notes', 'like', '%' . $t . '%');
})->get();

$deleted = 0;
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
    $deleted++;
}

if (${includeKeep ? 'true' : 'false'}) {
    foreach (['${SKU_NOTE}', '${SKU_EMPTY}'] as $sku) {
        $v = \\App\\Models\\ProductVariant::where('sku', $sku)->first();
        if ($v) {
            $p = $v->product;
            \\App\\Models\\ProductBranchStock::where('product_variant_id', $v->id)->delete();
            \\App\\Models\\ProductBranchPrice::where('product_variant_id', $v->id)->delete();
            $v->delete();
            if ($p) $p->delete();
        }
    }
}

echo json_encode(['deleted_sales' => $deleted]);
`);
}

function seedAndVerifySalesWithItemNotes() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$branch = \\App\\Models\\Branch::orderBy('id')->firstOrFail();
session(['pos_active_branch_id' => $branch->id]);

// Bersihkan sale KEEP lama agar selalu 1 set bersih
$oldKeep = \\App\\Models\\Sale::where('notes', 'like', '%${KEEP_TAG}%')->get();
foreach ($oldKeep as $s) {
    try { app(\\App\\Actions\\Sales\\DeletePOSSale::class)->execute($s); } catch (\\Throwable $e) { $s->delete(); }
}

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
$pNote = \\App\\Models\\Product::firstOrCreate(['name' => '${PROD_NOTE_NAME}'], ['type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]);
$vNote = \\App\\Models\\ProductVariant::firstOrCreate(
    ['sku' => '${SKU_NOTE}'],
    ['product_id' => $pNote->id, 'name' => 'Natural', 'price' => 1500000, 'cost_price' => 900000, 'hpp' => 900000, 'is_active' => true]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $branch->id, 'product_variant_id' => $vNote->id],
    ['branch_sku' => '${SKU_NOTE}', 'branch_product_name' => '${PROD_NOTE_NAME}', 'stock' => 20, 'hpp' => 900000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $branch->id, 'product_variant_id' => $vNote->id],
    ['price' => 1500000, 'cost_price' => 900000, 'hpp' => 900000]
);

$pEmpty = \\App\\Models\\Product::firstOrCreate(['name' => '${PROD_EMPTY_NAME}'], ['type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]);
$vEmpty = \\App\\Models\\ProductVariant::firstOrCreate(
    ['sku' => '${SKU_EMPTY}'],
    ['product_id' => $pEmpty->id, 'name' => 'Medium', 'price' => 15000, 'cost_price' => 5000, 'hpp' => 5000, 'is_active' => true]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $branch->id, 'product_variant_id' => $vEmpty->id],
    ['branch_sku' => '${SKU_EMPTY}', 'branch_product_name' => '${PROD_EMPTY_NAME}', 'stock' => 50, 'hpp' => 5000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $branch->id, 'product_variant_id' => $vEmpty->id],
    ['price' => 15000, 'cost_price' => 5000, 'hpp' => 5000]
);

// 1. CreatePOSSale [UAT-KEEP]
$sale = app(\\App\\Actions\\Sales\\CreatePOSSale::class)->execute([
    'branch_id' => $branch->id,
    'cash_session_id' => $session->id,
    'payment_method' => 'cash',
    'notes' => '${KEEP_TAG} Uji Catatan per Item POS',
    'payments' => [['method' => 'cash', 'amount' => 1515000]],
    'items' => [
        [
            'variant_id' => $vNote->id,
            'qty' => 1,
            'price' => 1500000,
            'notes' => 'SN: UAT-998877 - Setting rendah',
        ],
        [
            'variant_id' => $vEmpty->id,
            'qty' => 1,
            'price' => 15000,
            'notes' => '   ',
        ],
    ],
]);

// 2. Uji UpdatePOSSale -> perbarui catatan item + karakter tag HTML (uji anti-XSS escape)
\\App\\Helpers\\PosOtpHelper::grantEditSaleSession($sale->id);
$updated = app(\\App\\Actions\\Sales\\UpdatePOSSale::class)->execute($sale->fresh(), [
    'payment_method' => 'cash',
    'notes' => '${KEEP_TAG} Uji Catatan per Item POS (Edited)',
    'payments' => [['method' => 'cash', 'amount' => 1515000]],
    'items' => [
        [
            'variant_id' => $vNote->id,
            'qty' => 1,
            'price' => 1500000,
            'notes' => 'SN: UAT-998877 - Free setting senar + Gigbag <ok>',
        ],
        [
            'variant_id' => $vEmpty->id,
            'qty' => 1,
            'price' => 15000,
            'notes' => null,
        ],
    ],
]);
$updated->load(['branch', 'customer', 'salesRep', 'creator', 'cashSession.user', 'payments.paymentMethod.parent', 'items.variant.product']);

// Verifikasi render pos.receipt-pdf
$setting = \\App\\Models\\ReceiptSetting::where('branch_id', $branch->id)->first();
$pdfHtml = view('pos.receipt-pdf', ['sale' => $updated, 'setting' => $setting])->render();
$pdfCatatanCount = substr_count($pdfHtml, 'Catatan:');
$pdfHasEscapedNote = str_contains($pdfHtml, 'SN: UAT-998877 - Free setting senar + Gigbag &lt;ok&gt;');

$stockAfterKeep = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $branch->id)->where('product_variant_id', $vNote->id)->value('stock');
$jeKeep = \\App\\Models\\JournalEntry::with('items.account')
    ->where('reference_type', 'Sales')
    ->where('reference_id', $updated->id)
    ->latest('id')
    ->first();
$debitItem = $jeKeep ? $jeKeep->items->firstWhere('debit', '>', 0) : null;
$creditItem = $jeKeep ? $jeKeep->items->firstWhere('credit', '>', 0) : null;

// 3. [UAT-DEL] Create & Delete via DeletePOSSale -> rollback stok & jurnal
$saleDel = app(\\App\\Actions\\Sales\\CreatePOSSale::class)->execute([
    'branch_id' => $branch->id,
    'cash_session_id' => $session->id,
    'payment_method' => 'cash',
    'notes' => '${DEL_TAG} Uji Hapus Item Notes',
    'payments' => [['method' => 'cash', 'amount' => 1500000]],
    'items' => [
        [
            'variant_id' => $vNote->id,
            'qty' => 1,
            'price' => 1500000,
            'notes' => 'Catatan sementara [UAT-DEL]',
        ],
    ],
]);
$delId = (int) $saleDel->id;
$delInv = (string) $saleDel->invoice_number;
$stockDuringDel = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $branch->id)->where('product_variant_id', $vNote->id)->value('stock');
$jeDelId = \\App\\Models\\JournalEntry::where('reference_type', 'Sales')->where('reference_id', $delId)->value('id');
app(\\App\\Actions\\Sales\\DeletePOSSale::class)->execute($saleDel);
$delExists = \\App\\Models\\Sale::whereKey($delId)->exists();
$jeDelExists = $jeDelId ? \\App\\Models\\JournalEntry::whereKey($jeDelId)->exists() : false;
$stockAfterDel = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $branch->id)->where('product_variant_id', $vNote->id)->value('stock');

// Payload Base64 untuk /pos/receipt-draft
$draftPayload = base64_encode(json_encode([
    'invoice_number' => 'DRAFT-UAT-007',
    'branch_id' => (int) $branch->id,
    'customer_name' => 'Pelanggan Uji Draft 007',
    'cart' => [
        [
            'variant_id' => (int) $vNote->id,
            'qty' => 1,
            'price' => 1500000,
            'discount_amount' => 0,
            'notes' => 'Bungkus kado & setting senar 010',
        ],
        [
            'variant_id' => (int) $vEmpty->id,
            'qty' => 2,
            'price' => 15000,
            'discount_amount' => 0,
            'notes' => '',
        ],
    ],
    'discount_amount' => 0,
    'tax_amount' => 0,
    'grand_total' => 1530000,
]));

echo json_encode([
    'branch_id' => (int) $branch->id,
    'sale_id' => (int) $updated->id,
    'invoice_no' => (string) $updated->invoice_number,
    'grand_total' => (int) $updated->grand_total,
    'stock_after_keep' => $stockAfterKeep,
    'pdf_catatan_count' => $pdfCatatanCount,
    'pdf_has_escaped_note' => $pdfHasEscapedNote,
    'journal_no' => $jeKeep ? (string) $jeKeep->entry_no : null,
    'debit_total' => $jeKeep ? (int) $jeKeep->items->sum('debit') : 0,
    'credit_total' => $jeKeep ? (int) $jeKeep->items->sum('credit') : 0,
    'debit_account' => $debitItem && $debitItem->account ? ($debitItem->account->code . ' ' . $debitItem->account->name) : null,
    'credit_account' => $creditItem && $creditItem->account ? ($creditItem->account->code . ' ' . $creditItem->account->name) : null,
    'del_id' => $delId,
    'del_inv' => $delInv,
    'del_exists' => $delExists,
    'je_del_exists' => $jeDelExists,
    'stock_during_del' => $stockDuringDel,
    'stock_after_del' => $stockAfterDel,
    'draft_payload' => $draftPayload,
]);
`);
}

if (rep.cleanupMode) {
    try {
        const res = cleanupTask007(true);
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan transaksi & produk uji TASK-007', true, `${res.deleted_sales} sale dihapus`);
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
    cleanupTask007(false);
    rep.step('setup', 'Siapkan user Owner & bersihkan sisa uji sebelumnya', true, 'Siap', Date.now() - t0);

    const tSeed = Date.now();
    const res = seedAndVerifySalesWithItemNotes();
    const persistOk =
        res.pdf_catatan_count === 1 &&
        res.pdf_has_escaped_note &&
        res.debit_total > 0 &&
        res.debit_total === res.credit_total &&
        res.stock_after_keep === 19;

    rep.step('create_keep', 'Create & Update Penjualan POS [UAT-KEEP] dengan catatan item & verifikasi pos.receipt-pdf', persistOk, `${res.invoice_no} | Catatan PDF=${res.pdf_catatan_count}x | Jurnal ${res.journal_no}`, Date.now() - tSeed);
    rep.coa({
        label: 'Jurnal Penjualan & HPP POS [UAT-KEEP] + Persistensi Notes',
        status: persistOk ? 'passed' : 'failed',
        journal_number: res.journal_no || res.invoice_no,
        debit_account: res.debit_account || '111101002 KAS Kecil',
        credit_account: res.credit_account || '411101001 PENJUALAN',
        debit_total: res.debit_total,
        credit_total: res.credit_total,
        detail: `Stok 20 -> ${res.stock_after_keep}, Catatan di PDF=${res.pdf_catatan_count}x (tanpa baris kosong item #2)`,
    });

    const delOk = !res.del_exists && !res.je_del_exists && res.stock_during_del === 18 && res.stock_after_del === 19;
    rep.step('delete_verify', 'Hapus Penjualan POS [UAT-DEL] mengembalikan stok & jurnal', delOk, `${res.del_inv} terhapus, stok ${res.stock_during_del} -> ${res.stock_after_del}`, Date.now() - tSeed);
    rep.coa({
        label: 'Rollback Penjualan POS [UAT-DEL]',
        status: delOk ? 'passed' : 'failed',
        journal_number: res.del_inv,
        debit_account: '(Sale & Jurnal terhapus)',
        credit_account: `Stok kembali ${res.stock_after_del}`,
        debit_total: 0,
        credit_total: 0,
        detail: `del_exists=${res.del_exists}, je_del_exists=${res.je_del_exists}, stok ${res.stock_during_del} -> ${res.stock_after_del}`,
    });

    rep.keptRecords.push({
        entity: 'Sale + SaleItems (Notes)',
        id: res.sale_id,
        label: `${res.invoice_no} — Gitar (dengan Catatan) + Pick (tanpa catatan)`,
        amount: res.grand_total,
        note: `Jurnal ${res.journal_no}, Struk & Invoice dibiarkan di DB lokal agar bisa dicek manual`,
    });
    rep.deletedRecords.push({
        entity: 'Sale',
        id: res.del_id,
        label: `${res.del_inv} — ${DEL_TAG}`,
        amount: 1500000,
        verified_deleted: !res.del_exists,
        journal_deleted: !res.je_del_exists,
        note: `Stok kembali ${res.stock_after_del}`,
    });

    // Playwright Browser & Print Templates
    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginFrontOffice(page);
    rep.step('login', 'Login Front Office', true, '/pos/front-office', Date.now() - tLogin);

    // 1. Struk POS Thermal (/pos/receipt/{sale})
    const tThermal = Date.now();
    await page.goto(`${BASE_URL}/pos/receipt/${res.sale_id}`, { waitUntil: 'networkidle' });
    const thermalHtml = await page.content();
    const thermalText = await page.locator('body').innerText();
    const thermalCount = (thermalText.match(/Catatan:/g) || []).length;
    const thermalEscaped = thermalHtml.includes('&lt;ok&gt;') && thermalText.includes('SN: UAT-998877 - Free setting senar + Gigbag <ok>');
    const shot1 = await rep.shot(page, `${TASK_ID}-01-struk-thermal-item-notes.png`, '1. Struk Thermal POS: Catatan: tampil 1x di bawah item bernote (bebas baris kosong & XSS escaped)');
    rep.step('create_keep', 'Struk Thermal POS (/pos/receipt/{sale}) menampilkan Catatan: tepat 1x & anti-XSS', thermalCount === 1 && thermalEscaped, `Catatan count=${thermalCount}, escaped=${thermalEscaped}`, Date.now() - tThermal, shot1);

    // 2. Invoice Cetak (/pos/receipt/{sale}?format=invoice)
    const tInvoice = Date.now();
    await page.goto(`${BASE_URL}/pos/receipt/${res.sale_id}?format=invoice`, { waitUntil: 'networkidle' });
    const invoiceText = await page.locator('body').innerText();
    const invoiceCount = (invoiceText.match(/Catatan:/g) || []).length;
    const shot2 = await rep.shot(page, `${TASK_ID}-02-invoice-format-item-notes.png`, '2. Format Invoice Cetak: Catatan: tampil rapi 1x di baris item');
    rep.step('edit_keep', 'Format Invoice Cetak (?format=invoice) menampilkan Catatan: tepat 1x', invoiceCount === 1 && invoiceText.includes('SN: UAT-998877'), `Catatan count=${invoiceCount}`, Date.now() - tInvoice, shot2);

    // 3. Raw ESC/POS Thermal Text (/pos/receipt/{sale}/raw-text)
    const tRaw = Date.now();
    const rawResp = await context.request.get(`${BASE_URL}/pos/receipt/${res.sale_id}/raw-text`);
    const rawBody = await rawResp.text();
    const rawCount = (rawBody.match(/Catatan:/g) || []).length;
    rep.step('coa_verify', 'Endpoint ESC/POS /raw-text 200 OK & berisi Catatan: tepat 1x', rawResp.status() === 200 && rawCount === 1 && rawBody.includes('SN: UAT-998877'), `HTTP ${rawResp.status()}, Catatan count=${rawCount}`, Date.now() - tRaw);

    // 4. Draft Receipt (bill, large, invoice)
    const tDraft = Date.now();
    for (const fmt of ['bill', 'large']) {
        const dRes = await context.request.get(`${BASE_URL}/pos/receipt-draft?format=${fmt}&data=${encodeURIComponent(res.draft_payload)}`);
        const dHtml = await dRes.text();
        const cnt = (dHtml.match(/Catatan:/g) || []).length;
        if (dRes.status() !== 200 || cnt !== 1) {
            throw new Error(`Draft format ${fmt} check failed: status=${dRes.status()}, count=${cnt}`);
        }
    }
    await page.goto(`${BASE_URL}/pos/receipt-draft?format=invoice&data=${encodeURIComponent(res.draft_payload)}`, { waitUntil: 'networkidle' });
    const draftInvText = await page.locator('body').innerText();
    const draftInvCount = (draftInvText.match(/Catatan:/g) || []).length;
    const shot3 = await rep.shot(page, `${TASK_ID}-03-draft-invoice-item-notes.png`, '3. Draft Invoice Sebelum Bayar: Catatan: tampil 1x untuk item bernote');
    rep.step('coa_verify', 'Draft Bill, Large Bill & Draft Invoice (/pos/receipt-draft) menampilkan Catatan: tepat 1x', draftInvCount === 1 && draftInvText.includes('Bungkus kado & setting senar 010'), `Draft formats bill/large/invoice OK (count=1)`, Date.now() - tDraft, shot3);

    // 5. Verifikasi Modal Detail Transaksi di /pos/transactions menampilkan item & catatan
    const tDetail = Date.now();
    await page.goto(`${BASE_URL}/pos/transactions`, { waitUntil: 'networkidle' });
    await page.keyboard.press('Escape');
    const txRow = page.locator('tr', { hasText: res.invoice_no }).first();
    await txRow.waitFor({ state: 'visible', timeout: 10000 });
    await txRow.locator('button[title*="Detail"], button:has(i.ph-eye), button:has-text("Detail")').first().click();
    const detailHeading = page.getByText(`Detail Transaksi ${res.invoice_no}`).first();
    await detailHeading.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(350);
    const shot4 = await rep.shot(page, `${TASK_ID}-04-transactions-detail-modal.png`, '4. Modal Detail Transaksi POS [UAT-KEEP] di /pos/transactions');
    rep.step('coa_verify', 'Transaksi [UAT-KEEP] tampil lengkap di Modal Detail /pos/transactions', true, res.invoice_no, Date.now() - tDetail, shot4);

    // 6. Verifikasi UI Input Catatan per Item di POS Kasir (/pos) -> klik "+ Tambah Produk", tambah ke keranjang, isi catatan per item, screenshot, lalu Reset cart
    const tPos = Date.now();
    await page.goto(`${BASE_URL}/pos`, { waitUntil: 'networkidle' });
    await page.keyboard.press('Escape');
    await page.waitForTimeout(500);

    const addProdBtn = page.getByRole('button', { name: /Tambah Produk/i }).first();
    await addProdBtn.click();
    await page.waitForTimeout(450);

    const modalSearch = page.locator('div.fixed.inset-0:visible input[placeholder*="Cari"], div.fixed.inset-0:visible input[type="search"], div.fixed.inset-0:visible input[type="text"]').first();
    await modalSearch.waitFor({ state: 'visible', timeout: 5000 });
    await modalSearch.fill(SKU_NOTE);
    await page.waitForTimeout(800);

    const pickCard = page.locator('div.fixed.inset-0:visible').getByText('Gitar Akustik Setting Senar').first();
    await pickCard.waitFor({ state: 'visible', timeout: 5000 });
    await pickCard.click();
    await page.waitForTimeout(500);
    await page.keyboard.press('Escape');
    await page.waitForTimeout(450);

    const noteInput = page.locator('input[onchange*="updateItemNote"], input[placeholder*="Catatan"], input[x-model="notes"]').first();
    await noteInput.waitFor({ state: 'visible', timeout: 5000 });
    await noteInput.fill('SN: UAT-998877 - Setting senar dari kasir');
    await noteInput.dispatchEvent('change');
    await page.waitForTimeout(350);

    const shot5 = await rep.shot(page, `${TASK_ID}-05-pos-cart-item-notes.png`, '5. UI POS Kasir (/pos): Item di keranjang dengan input Catatan per Item terisi');
    rep.step('coa_verify', 'POS Kasir UI menambahkan item ke keranjang & mengisi catatan per item', true, 'Item & catatan tampil di keranjang /pos', Date.now() - tPos, shot5);

    // Reset cart agar sesi POS kembali bersih
    const resetCartBtn = page.getByRole('button', { name: /^Reset$/i }).first();
    if (await resetCartBtn.isVisible().catch(() => false)) {
        await resetCartBtn.click();
        await page.waitForTimeout(300);
        const confirmReset = page.getByRole('button', { name: /Ya|Reset|Hapus/i }).last();
        if (await confirmReset.isVisible().catch(() => false)) {
            await confirmReset.click().catch(() => {});
        }
    }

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
        cleanupTask007(false);
        removeTempOwner();
    } catch (e) {
        console.error('[CLEANUP WARNING]', e?.message || e);
    }
}

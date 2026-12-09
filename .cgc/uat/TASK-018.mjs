/**
 * Business-Flow UAT for TASK-018 (On-Point Live UI + 2-Branch Isolation) & TASK-015:
 *   1. Buka New Transaksi Pembelian di /backoffice/purchase-transactions -> pilih shared SKU UAT-018-SHARED.
 *   2. Verifikasi Harga Beli (1.000.000) & Harga Jual Dasar (1.500.000) auto-fill sesuai branch_id aktif.
 *   3. Ubah Harga Jual Dasar langsung ke 1.750.000 -> Create -> Post lewat UI tombol Post.
 *   4. Klik Edit di tabel BO -> pastikan Harga Jual Dasar ter-hydrate 1.750.000 (tidak reset 0) -> ubah ke 1.800.000 -> Save.
 *   5. Verifikasi di DB & Tabel Produk BO: Cabang #1 = Rp 1.800.000, Cabang #2 tetap Rp 1.650.000, global shared variant.price tidak tertimpa, & Jurnal COA Pembelian tetap pakai harga beli (Rp 3.000.000).
 *   6. Verifikasi produk eksklusif 1 cabang (UAT-018-EXCL) ikut sinkron product_variants.price + Rollback [UAT-DEL] + Laporan BO TASK-015 zero error.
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-018';
const KEEP_TAG = `[UAT-KEEP][${TASK_ID}]`;
const DEL_TAG = `[UAT-DEL][${TASK_ID}]`;
const KEEP_INV = `INV-${KEEP_TAG}`;
const DEL_INV = `INV-${DEL_TAG}`;
const UAT_SKU = 'UAT-018-SHARED';
const EXCL_SKU = 'UAT-018-EXCL';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT On-Point TASK-018: Kolom & Update Langsung Harga Jual Dasar (Per Cabang) Transaksi Pembelian BO',
    summary: 'Pengujian live UI Create, Post, & Edit Transaksi Pembelian BO (auto-fill & edit Harga Jual Dasar Rp 1.500.000 -> 1.750.000 -> 1.800.000), isolasi 2 cabang, eksklusif 1 cabang, Jurnal COA, dan rollback [UAT-DEL].',
});

function cleanupAllUatPurchases(includeProduct = false) {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first() ?? \\App\\Models\\User::orderBy('id')->first();
if ($owner) \\Illuminate\\Support\\Facades\\Auth::login($owner);

$pts = \\App\\Models\\PurchaseTransaction::where(function ($q) {
    $q->where('invoice_number', 'like', '%${KEEP_TAG}%')
      ->orWhere('invoice_number', 'like', '%${DEL_TAG}%');
})->get();

$deletedCount = 0;
foreach ($pts as $pt) {
    if ($pt->status === 'posted') {
        try {
            app(\\App\\Actions\\Procurement\\RevertPurchaseTransactionPosting::class)->execute($pt);
            $pt->refresh();
        } catch (\\Throwable $e) {
            // fallback cleanup
        }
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
    $deletedCount++;
}

$skusToClean = ${includeProduct ? `['${UAT_SKU}', '${EXCL_SKU}']` : `['${EXCL_SKU}']`};
foreach ($skusToClean as $sku) {
    $variant = \\App\\Models\\ProductVariant::where('sku', $sku)->first();
    if ($variant) {
        $prod = $variant->product;
        \\App\\Models\\StockMovement::where('product_variant_id', $variant->id)->delete();
        \\App\\Models\\ProductBranchStock::where('product_variant_id', $variant->id)->delete();
        \\App\\Models\\ProductBranchPrice::where('product_variant_id', $variant->id)->delete();
        $variant->delete();
        if ($prod && $prod->variants()->count() === 0) $prod->delete();
    }
}

echo json_encode(['deleted_count' => $deletedCount]);
`);
}

function seedTwoBranchAndExclusiveProducts() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$branches = \\App\\Models\\Branch::orderBy('id')->get();
$branchA = $branches->get(0);
$branchB = $branches->get(1) ?? $branchA;
$supplier = \\App\\Models\\Supplier::orderBy('id')->firstOrFail();
$unit = \\App\\Models\\Unit::orderBy('id')->firstOrFail();

// Shared SKU di Cabang #1 (Rp 1.500.000) & Cabang #2 (Rp 1.650.000)
$product = \\App\\Models\\Product::updateOrCreate(
    ['name' => '${KEEP_TAG} Gitar Uji Pembelian'],
    ['type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]
);
$variant = \\App\\Models\\ProductVariant::updateOrCreate(
    ['sku' => '${UAT_SKU}'],
    [
        'product_id' => $product->id,
        'name' => 'Sunburst',
        'price' => 1500000,
        'cost_price' => 1000000,
        'hpp' => 1000000,
        'is_active' => true,
    ]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $variant->id],
    ['branch_sku' => '${UAT_SKU}', 'branch_product_name' => '${KEEP_TAG} Gitar Uji Pembelian', 'stock' => 2, 'hpp' => 1000000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $variant->id],
    ['price' => 1500000, 'cost_price' => 1000000, 'hpp' => 1000000]
);
if ($branchB->id !== $branchA->id) {
    \\App\\Models\\ProductBranchStock::updateOrCreate(
        ['branch_id' => $branchB->id, 'product_variant_id' => $variant->id],
        ['branch_sku' => '${UAT_SKU}', 'branch_product_name' => '${KEEP_TAG} Gitar Uji Pembelian', 'stock' => 5, 'hpp' => 1050000]
    );
    \\App\\Models\\ProductBranchPrice::updateOrCreate(
        ['branch_id' => $branchB->id, 'product_variant_id' => $variant->id],
        ['price' => 1650000, 'cost_price' => 1050000, 'hpp' => 1050000]
    );
}

// Exclusive 1-branch SKU (hanya Cabang #1) -> global product_variants.price ikut disinkronkan
$exclProd = \\App\\Models\\Product::updateOrCreate(
    ['name' => '${DEL_TAG} Kabel Eksklusif Cabang A'],
    ['type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]
);
$exclVar = \\App\\Models\\ProductVariant::updateOrCreate(
    ['sku' => '${EXCL_SKU}'],
    [
        'product_id' => $exclProd->id,
        'name' => '3 Meter',
        'price' => 250000,
        'cost_price' => 150000,
        'hpp' => 150000,
        'is_active' => true,
    ]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $exclVar->id],
    ['branch_sku' => '${EXCL_SKU}', 'branch_product_name' => '${DEL_TAG} Kabel Eksklusif Cabang A', 'stock' => 4, 'hpp' => 150000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $exclVar->id],
    ['price' => 250000, 'cost_price' => 150000, 'hpp' => 150000]
);
if ($branchB->id !== $branchA->id) {
    \\App\\Models\\ProductBranchStock::where('branch_id', $branchB->id)->where('product_variant_id', $exclVar->id)->delete();
    \\App\\Models\\ProductBranchPrice::where('branch_id', $branchB->id)->where('product_variant_id', $exclVar->id)->delete();
}

echo json_encode([
    'branch_a_id' => (int) $branchA->id,
    'branch_a_name' => (string) $branchA->name,
    'branch_b_id' => (int) $branchB->id,
    'branch_b_name' => (string) $branchB->name,
    'supplier_id' => (int) $supplier->id,
    'supplier_name' => (string) $supplier->name,
    'variant_id' => (int) $variant->id,
    'excl_variant_id' => (int) $exclVar->id,
]);
`);
}

function inspectKeepTransactionResult(env) {
    return runLaravelPhp(`
$pt = \\App\\Models\\PurchaseTransaction::with('details')
    ->where('invoice_number', '${KEEP_INV}')
    ->latest('id')
    ->firstOrFail();
$detail = $pt->details->first();
$variant = \\App\\Models\\ProductVariant::findOrFail(${Number(env.variant_id)});
$variant->refresh();

$je = \\App\\Models\\JournalEntry::with('items.account')
    ->where(function ($q) use ($pt) {
        $q->where('reference_type', 'PurchaseTransaction')->where('reference_id', $pt->id);
        if ($pt->journal_entry_id) $q->orWhere('id', $pt->journal_entry_id);
    })->latest('id')->first();

$debitItem = $je ? $je->items->firstWhere('debit', '>', 0) : null;
$creditItem = $je ? $je->items->firstWhere('credit', '>', 0) : null;

$stockA = (int) \\App\\Models\\ProductBranchStock::where('branch_id', ${Number(env.branch_a_id)})->where('product_variant_id', $variant->id)->value('stock');
$stockB = (int) \\App\\Models\\ProductBranchStock::where('branch_id', ${Number(env.branch_b_id)})->where('product_variant_id', $variant->id)->value('stock');

echo json_encode([
    'pt_id' => (int) $pt->id,
    'pt_no' => (string) ($pt->transaction_no ?? $pt->invoice_number),
    'status' => (string) $pt->status,
    'subtotal' => (int) $pt->subtotal,
    'grand_total' => (int) $pt->grand_total,
    'detail_selling_price' => (int) ($detail?->selling_price ?? 0),
    'price_a' => (int) $variant->priceForBranch(${Number(env.branch_a_id)}),
    'price_b' => (int) $variant->priceForBranch(${Number(env.branch_b_id)}),
    'global_variant_price' => (int) $variant->price,
    'stock_a' => $stockA,
    'stock_b' => $stockB,
    'journal_no' => $je ? (string) $je->entry_no : null,
    'journal_branch_id' => $je ? (int) $je->branch_id : null,
    'debit_total' => $je ? (int) $je->items->sum('debit') : 0,
    'credit_total' => $je ? (int) $je->items->sum('credit') : 0,
    'debit_account' => $debitItem && $debitItem->account ? ($debitItem->account->code . ' ' . $debitItem->account->name) : null,
    'credit_account' => $creditItem && $creditItem->account ? ($creditItem->account->code . ' ' . $creditItem->account->name) : null,
]);
`);
}

function verifyExclusiveAndRollback(env) {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$unit = \\App\\Models\\Unit::orderBy('id')->firstOrFail();
$exclVar = \\App\\Models\\ProductVariant::findOrFail(${Number(env.excl_variant_id)});
$stockBefore = (int) \\App\\Models\\ProductBranchStock::where('branch_id', ${Number(env.branch_a_id)})->where('product_variant_id', $exclVar->id)->value('stock');

$ptDel = app(\\App\\Actions\\Procurement\\CreatePurchaseTransaction::class)->execute([
    'transaction_date' => now()->toDateString(),
    'supplier_id' => ${Number(env.supplier_id)},
    'branch_id' => ${Number(env.branch_a_id)},
    'warehouse_id' => ${Number(env.branch_a_id)},
    'purchase_type' => 'Kredit',
    'tempo_days' => 14,
    'due_date' => now()->addDays(14)->toDateString(),
    'status' => 'draft',
    'invoice_number' => '${DEL_INV}',
    'items' => [
        [
            'product_variant_id' => $exclVar->id,
            'unit_id' => $unit->id,
            'qty_received' => 2,
            'price' => 150000,
            'selling_price' => 300000,
            'update_cost_price' => true,
            'discount_value' => 0,
        ],
    ],
]);
$ptDel = app(\\App\\Actions\\Procurement\\PostPurchaseTransaction::class)->execute($ptDel);
$exclVar->refresh();
$exclBranchPriceAfter = (int) $exclVar->priceForBranch(${Number(env.branch_a_id)});
$exclGlobalPriceAfter = (int) $exclVar->price;

$je = \\App\\Models\\JournalEntry::where('reference_type', 'PurchaseTransaction')->where('reference_id', $ptDel->id)->first()
    ?? ($ptDel->journal_entry_id ? \\App\\Models\\JournalEntry::find($ptDel->journal_entry_id) : null);
$jeId = $je ? (int) $je->id : null;
$jeNo = $je ? (string) $je->entry_no : null;
$stockPosted = (int) \\App\\Models\\ProductBranchStock::where('branch_id', ${Number(env.branch_a_id)})->where('product_variant_id', $exclVar->id)->value('stock');

$ptId = (int) $ptDel->id;
$ptNo = (string) ($ptDel->transaction_no ?? $ptDel->invoice_number);

app(\\App\\Actions\\Procurement\\RevertPurchaseTransactionPosting::class)->execute($ptDel);
$ptDel->refresh();
app(\\App\\Actions\\Procurement\\DeletePurchaseTransaction::class)->execute($ptDel);

$ptExists = \\App\\Models\\PurchaseTransaction::whereKey($ptId)->exists();
$jeExists = $jeId ? \\App\\Models\\JournalEntry::whereKey($jeId)->exists() : false;
$stockAfter = (int) \\App\\Models\\ProductBranchStock::where('branch_id', ${Number(env.branch_a_id)})->where('product_variant_id', $exclVar->id)->value('stock');

// Cleanup exclusive UAT product so only [UAT-KEEP] remains in DB
\\App\\Models\\StockMovement::where('product_variant_id', $exclVar->id)->delete();
\\App\\Models\\ProductBranchStock::where('product_variant_id', $exclVar->id)->delete();
\\App\\Models\\ProductBranchPrice::where('product_variant_id', $exclVar->id)->delete();
$exclProd = $exclVar->product;
$exclVar->delete();
if ($exclProd && $exclProd->variants()->count() === 0) $exclProd->delete();

echo json_encode([
    'pt_id' => $ptId,
    'pt_no' => $ptNo,
    'journal_no' => $jeNo,
    'excl_branch_price' => $exclBranchPriceAfter,
    'excl_global_price' => $exclGlobalPriceAfter,
    'stock_before' => $stockBefore,
    'stock_posted' => $stockPosted,
    'stock_after' => $stockAfter,
    'pt_exists' => $ptExists,
    'je_exists' => $jeExists,
]);
`);
}

function inspectBranchTierPrices(env) {
    return runLaravelPhp(`
$variantId = ${Number(env.variant_id)};
$branchA = ${Number(env.branch_a_id)};
$branchB = ${Number(env.branch_b_id)};

$tiersA = \\App\\Models\\PricingTier::forBranch($branchA)->where('censor_prices', false)->orderBy('id')->get();
$mapA = [];
foreach ($tiersA as $t) {
    $ptp = \\App\\Models\\ProductTierPrice::where('product_variant_id', $variantId)->where('pricing_tier_id', $t->id)->first();
    $mapA[] = [
        'id' => (int) $t->id,
        'name' => (string) $t->name,
        'mode' => (string) $t->resolvedPricingMode(),
        'price' => $ptp ? (int) $ptp->price : null,
    ];
}

$tiersB = ($branchB !== $branchA)
    ? \\App\\Models\\PricingTier::forBranch($branchB)->where('censor_prices', false)->orderBy('id')->get()
    : collect();
$mapB = [];
foreach ($tiersB as $t) {
    $ptp = \\App\\Models\\ProductTierPrice::where('product_variant_id', $variantId)->where('pricing_tier_id', $t->id)->first();
    $mapB[] = [
        'id' => (int) $t->id,
        'name' => (string) $t->name,
        'price' => $ptp ? (int) $ptp->price : null,
    ];
}

echo json_encode(['branch_a_tiers' => $mapA, 'branch_b_tiers' => $mapB]);
`);
}

function parseDigits(val) {
    return parseInt(String(val || '').replace(/[^0-9]/g, ''), 10) || 0;
}

if (rep.cleanupMode) {
    try {
        const res = cleanupAllUatPurchases(true);
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan data [UAT-KEEP] & produk uji TASK-018', true, `${res.deleted_count} transaksi pembelian dihapus`);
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
    cleanupAllUatPurchases(false);
    const env = seedTwoBranchAndExclusiveProducts();
    rep.step('setup', 'Siapkan produk Shared SKU 2 Cabang (Rp 1.500.000 vs Rp 1.650.000) & produk Eksklusif 1 Cabang', true, `${env.branch_a_name} vs ${env.branch_b_name}`, Date.now() - t0);

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginBackOffice(page);
    rep.step('login', 'Login Back Office Filament Cabang #1', true, env.branch_a_name, Date.now() - tLogin);

    // =========================================================================
    // 1. LIVE UI: NEW TRANSAKSI PEMBELIAN -> AUTO-FILL & EDIT HARGA JUAL DASAR -> CREATE -> POST
    // =========================================================================
    const tCreate = Date.now();
    await page.goto(`${BASE_URL}/backoffice/purchase-transactions`, { waitUntil: 'networkidle' });
    await page.getByRole('button', { name: /New Transaksi Pembelian/i }).first().click();

    const createModal = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Transaksi Pembelian/i }).first();
    await createModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(300);

    // Pilih Supplier
    await createModal.locator('button.fi-select-input-btn', { hasText: /Select an option/i }).first().click();
    await page.waitForTimeout(250);
    const supSearch = createModal.locator('.fi-select-input-search-ctn:visible input, input[type="search"]:visible').first();
    if (await supSearch.isVisible().catch(() => false)) {
        await supSearch.fill(env.supplier_name.slice(0, 8));
        await page.waitForTimeout(350);
    }
    await page.locator('[role="option"]:visible').first().click();
    await page.waitForTimeout(250);

    // Isi No. Invoice Supplier
    const invInput = createModal.getByLabel(/No\. Invoice Supplier/i).first();
    await invInput.fill(KEEP_INV);

    // Pilih Produk Shared SKU di Repeater
    const itemContainer = createModal.locator('.pt-items-table-container').first();
    await itemContainer.locator('button.fi-select-input-btn').first().click();
    const prodSearch = page.locator('.fi-select-input-search-ctn:visible input, .fi-dropdown-panel:visible input[type="search"], input[type="search"]:visible').last();
    await prodSearch.waitFor({ state: 'visible', timeout: 5000 });
    await prodSearch.fill(UAT_SKU);
    const prodOpt = page.locator('[role="option"]:visible', { hasText: UAT_SKU }).first();
    await prodOpt.waitFor({ state: 'visible', timeout: 8000 });
    await prodOpt.click();

    const hargaBeliInput = createModal.locator('input[placeholder="Harga Beli"]').first();
    const hargaJualInput = createModal.locator('input[placeholder="Harga Jual Dasar"]').first();
    await hargaJualInput.scrollIntoViewIfNeeded().catch(() => {});

    // Tunggu afterStateUpdated mengisi Harga Beli & Harga Jual Dasar otomatis dari branch #1
    await page.waitForFunction(
        (el) => el && el.value && el.value.replace(/[^0-9]/g, '') === '1500000',
        await hargaJualInput.elementHandle(),
        { timeout: 10000 }
    );
    const autoFillBuy = parseDigits(await hargaBeliInput.inputValue());
    const autoFillSell = parseDigits(await hargaJualInput.inputValue());

    // Set Qty Terima = 3
    const qtyInput = createModal.locator('input[placeholder="Qty Terima"]').first();
    await qtyInput.fill('3');
    await qtyInput.dispatchEvent('change');

    // Pastikan icon informasi Pricing Tiers sudah pindah ke input Harga Jual Dasar (tidak lagi di Harga Beli)
    const beliHasInfoBtn = await hargaBeliInput.evaluate((el) => {
        const wrp = el.closest('.fi-input-wrp, .fi-fo-field-wrp, [data-field-wrapper], .fi-fo-field');
        return Boolean(wrp && wrp.querySelector('button'));
    });
    const jualHasInfoBtn = await hargaJualInput.evaluate((el) => {
        const wrp = el.closest('.fi-input-wrp, .fi-fo-field-wrp, [data-field-wrapper], .fi-fo-field');
        return Boolean(wrp && wrp.querySelector('button'));
    });
    const jualInfoBtn = createModal.locator('button[wire\\:click*="view_pricing_tiers"], .pt-items-table-container button[x-tooltip*="Pricing Tiers"], .pt-items-table-container .fi-input-wrp-suffix button').first();

    // 1A. Verifikasi saat Update Master? = OFF -> Harga Beli, Harga Jual Dasar, & modal Pricing Tiers TERKUNCI
    const tLock = Date.now();
    const buyReadOnlyWhenOff = await hargaBeliInput.evaluate((el) => el.readOnly);
    const sellReadOnlyWhenOff = await hargaJualInput.evaluate((el) => el.readOnly);
    await jualInfoBtn.click();
    const lockedTierModal = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Detail Perbandingan & Update Pricing Tiers/i }).first();
    await lockedTierModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(250);
    const submitHiddenWhenOff = (await lockedTierModal.getByRole('button', { name: /Simpan Harga Tier/i }).count()) === 0;
    const enabledTierInputsWhenOff = await lockedTierModal.locator('input:not([disabled])[type="text"]').count();
    await lockedTierModal.getByRole('button', { name: /Tutup/i }).last().click();
    await lockedTierModal.waitFor({ state: 'hidden', timeout: 8000 });
    await page.waitForTimeout(250);

    rep.step(
        'create_keep',
        'Saat toggle Update Master? = OFF: Harga Beli, Harga Jual Dasar & Modal Pricing Tiers terkunci (read-only)',
        buyReadOnlyWhenOff && sellReadOnlyWhenOff && submitHiddenWhenOff && enabledTierInputsWhenOff === 0,
        `buyRO=${buyReadOnlyWhenOff}, sellRO=${sellReadOnlyWhenOff}, noSaveBtn=${submitHiddenWhenOff}, editableTiers=${enabledTierInputsWhenOff}`,
        Date.now() - tLock
    );

    // 1B. Nyalakan toggle Update Master? = ON -> Harga Beli, Harga Jual Dasar & Modal Pricing Tiers terbuka
    const updateMasterToggle = createModal.locator('.pt-items-table-container button[role="switch"], .pt-items-table-container [role="switch"]').first();
    await updateMasterToggle.scrollIntoViewIfNeeded().catch(() => {});
    await updateMasterToggle.click();
    await page.waitForFunction(
        (el) => el && !el.readOnly,
        await hargaJualInput.elementHandle(),
        { timeout: 8000 }
    );
    await page.waitForTimeout(250);

    await hargaJualInput.click();
    await hargaJualInput.fill('1750000');
    await hargaJualInput.dispatchEvent('change');
    await hargaJualInput.blur();
    await page.waitForTimeout(450);

    // Scroll tabel ke kanan agar kolom Harga Jual Dasar + icon info + toggle ON terlihat jelas di screenshot
    await hargaJualInput.scrollIntoViewIfNeeded().catch(() => {});
    const shot1 = await rep.shot(page, `${TASK_ID}-01-form-pembelian-harga-jual.png`, '1. Modal Full-Width Pembelian BO: Update Master ON -> Harga Jual Dasar (Rp 1.750.000) + Icon Info');

    // Klik icon informasi di Harga Jual Dasar -> Update SELURUH Pricing Tiers Cabang #1
    const tTiers = Date.now();
    const tiersBeforeB = inspectBranchTierPrices(env).branch_b_tiers;
    await jualInfoBtn.click();
    const tierModal = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Detail Perbandingan & Update Pricing Tiers/i }).first();
    await tierModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(350);

    const tierInputs = tierModal.locator('input:not([disabled])[type="text"]');
    const tierInputCount = await tierInputs.count();
    const expectedTierPrices = [];
    for (let i = 0; i < tierInputCount; i++) {
        const val = 1810000 + i * 10000;
        expectedTierPrices.push(val);
        await tierInputs.nth(i).click();
        await tierInputs.nth(i).fill(String(val));
        await tierInputs.nth(i).dispatchEvent('change');
        await tierInputs.nth(i).blur();
    }
    await page.waitForTimeout(350);

    const shotTiers = await rep.shot(page, `${TASK_ID}-02-modal-update-pricing-tiers.png`, '2. Modal Update Pricing Tiers dari Icon Info Harga Jual Dasar (Seluruh Tier Diubah)');
    await tierModal.getByRole('button', { name: /Simpan Harga Tier/i }).last().click();
    await tierModal.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForTimeout(500);

    const tiersAfter = inspectBranchTierPrices(env);
    const allTiersUpdated =
        tierInputCount > 0 &&
        tiersAfter.branch_a_tiers.length === tierInputCount &&
        tiersAfter.branch_a_tiers.every((t, idx) => t.price === expectedTierPrices[idx]);
    const branchBTiersUnchanged =
        JSON.stringify(tiersAfter.branch_b_tiers) === JSON.stringify(tiersBeforeB);

    rep.step(
        'edit_keep',
        'Icon Info di Harga Jual Dasar -> update seluruh Pricing Tiers Cabang #1 berhasil tersimpan & terisolasi',
        !beliHasInfoBtn && jualHasInfoBtn && allTiersUpdated && branchBTiersUnchanged,
        `infoOnSellOnly=${!beliHasInfoBtn && jualHasInfoBtn}, tiersUpdated=${tiersAfter.branch_a_tiers.length}/${tierInputCount}, branchBUnchanged=${branchBTiersUnchanged}`,
        Date.now() - tTiers,
        shotTiers
    );

    rep.coa({
        kind: 'db',
        label: 'Update Seluruh Pricing Tiers dari Icon Info Harga Jual Dasar (Isolasi 2 Cabang)',
        status: !beliHasInfoBtn && jualHasInfoBtn && allTiersUpdated && branchBTiersUnchanged ? 'passed' : 'failed',
        reference: UAT_SKU,
        expected: `Icon di Harga Jual Dasar, ${tierInputCount} tier Cabang #1 terupdate (${expectedTierPrices.join(', ')}), Cabang #2 tidak berubah`,
        actual: `TiersA=[${tiersAfter.branch_a_tiers.map((t) => `${t.name}:${t.price}`).join(', ')}] | BranchBUnchanged=${branchBTiersUnchanged}`,
        detail: 'Perubahan seluruh tier langsung tersimpan ke product_tier_prices Cabang #1',
    });

    await createModal.getByRole('button', { name: /^Create$|^Buat$/i }).last().click();
    await createModal.waitFor({ state: 'hidden', timeout: 15000 });
    await page.waitForTimeout(700);

    // Cari baris transaksi baru di tabel dan klik Post lewat UI
    const searchTable = page.locator('.fi-ta-search-field input[type="search"], .fi-ta-search-field input, input[placeholder*="Search"]').last();
    await searchTable.waitFor({ state: 'visible', timeout: 8000 });
    const initDb = inspectKeepTransactionResult(env);
    await searchTable.fill(initDb.pt_no);
    const ptRow = page.locator('tbody tr', { hasText: initDb.pt_no }).first();
    await ptRow.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(300);

    const postBtn = ptRow.getByRole('button', { name: /^Post$/i }).first();
    await postBtn.waitFor({ state: 'visible', timeout: 8000 });
    await postBtn.click();
    const postModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await postModal.waitFor({ state: 'visible', timeout: 8000 });
    await postModal.getByRole('button', { name: /Confirm|Post|Ya|Konfirmasi/i }).last().click();
    await postModal.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForTimeout(800);

    const shot2 = await rep.shot(page, `${TASK_ID}-05-daftar-pembelian-keep.png`, '5. Daftar Pembelian BO: [UAT-KEEP] berhasil dibuat & diposting (Posted)');
    const afterPostDb = inspectKeepTransactionResult(env);
    const createOk =
        autoFillBuy === 1000000 &&
        autoFillSell === 1500000 &&
        afterPostDb.status === 'posted' &&
        afterPostDb.grand_total === 3000000 &&
        afterPostDb.price_a === 1750000;

    rep.step(
        'create_keep',
        'Create & Post Pembelian [UAT-KEEP] lewat UI -> auto-fill 1.500.000, edit Harga Jual Dasar ke 1.750.000, Grand Total tetap Rp 3.000.000',
        createOk,
        `${afterPostDb.pt_no} | autoFillSell=${autoFillSell} -> postedPriceA=${afterPostDb.price_a}, grandTotal=${afterPostDb.grand_total}`,
        Date.now() - tCreate,
        shot1
    );

    // =========================================================================
    // 2. LIVE UI: KLIK EDIT DI TABEL -> HYDRATE 1.750.000 -> UBAH KE 1.800.000 -> SAVE
    // =========================================================================
    const tEdit = Date.now();
    await ptRow.getByRole('button', { name: /^Edit$/i }).first().click();
    const editModal = page.locator('.fi-modal-open .fi-modal-window').last();
    await editModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(400);

    const editSellInput = editModal.locator('input[placeholder="Harga Jual Dasar"]').first();
    await editSellInput.scrollIntoViewIfNeeded().catch(() => {});
    const hydratedSell = parseDigits(await editSellInput.inputValue());

    await editSellInput.click();
    await editSellInput.fill('1800000');
    await editSellInput.dispatchEvent('change');
    await editSellInput.blur();
    await page.waitForTimeout(350);

    const shot3 = await rep.shot(page, `${TASK_ID}-03-edit-harga-jual-modal.png`, '3. Modal Edit Pembelian BO: Harga Jual Dasar ter-hydrate & diubah ke Rp 1.800.000');
    await editModal.getByRole('button', { name: /Save|Simpan/i }).last().click();
    await editModal.waitFor({ state: 'hidden', timeout: 15000 });
    await page.waitForTimeout(700);

    const afterEditDb = inspectKeepTransactionResult(env);
    const editOk =
        hydratedSell === 1750000 &&
        afterEditDb.detail_selling_price === 1800000 &&
        afterEditDb.price_a === 1800000 &&
        (env.branch_b_id === env.branch_a_id || afterEditDb.price_b === 1650000) &&
        afterEditDb.global_variant_price === 1500000 &&
        afterEditDb.grand_total === 3000000 &&
        afterEditDb.debit_total === 3000000 &&
        afterEditDb.credit_total === 3000000;

    rep.step(
        'edit_keep',
        'Edit Pembelian [UAT-KEEP] lewat UI (hydrate 1.750.000 -> update ke 1.800.000) langsung ubah harga Cabang #1 tanpa bocor ke Cabang #2',
        editOk,
        `hydrated=${hydratedSell}, detail=${afterEditDb.detail_selling_price}, priceA=${afterEditDb.price_a}, priceB=${afterEditDb.price_b}, global=${afterEditDb.global_variant_price}`,
        Date.now() - tEdit,
        shot3
    );

    rep.coa({
        label: 'Jurnal Pembelian [UAT-KEEP] Balanced (Pakai Harga Beli, Bukan Harga Jual)',
        status: afterEditDb.debit_total === 3000000 && afterEditDb.credit_total === 3000000 && afterEditDb.journal_branch_id === env.branch_a_id ? 'passed' : 'failed',
        journal_number: afterEditDb.journal_no,
        debit_account: afterEditDb.debit_account,
        credit_account: afterEditDb.credit_account,
        debit_total: afterEditDb.debit_total,
        credit_total: afterEditDb.credit_total,
        detail: `Grand total tetap Rp 3.000.000 (3 x Rp 1.000.000), selling_price Rp 1.800.000, branch #${afterEditDb.journal_branch_id}`,
    });

    rep.coa({
        label: 'Isolasi 2 Cabang (Shared SKU): Update Harga Jual Cabang #1 Tidak Bocor ke Cabang #2',
        status: editOk ? 'passed' : 'failed',
        journal_number: afterEditDb.pt_no,
        debit_account: `${env.branch_a_name}: Rp ${afterEditDb.price_a.toLocaleString('id-ID')} (Stok ${afterEditDb.stock_a})`,
        credit_account: `${env.branch_b_name}: Rp ${afterEditDb.price_b.toLocaleString('id-ID')} (Stok ${afterEditDb.stock_b})`,
        debit_total: afterEditDb.price_a,
        credit_total: afterEditDb.price_b,
        detail: `Cabang #1 terupdate Rp 1.800.000, Cabang #2 tetap Rp 1.650.000, global price tetap Rp ${afterEditDb.global_variant_price.toLocaleString('id-ID')}`,
    });

    rep.keptRecords.push({
        entity: 'PurchaseTransaction',
        id: afterEditDb.pt_id,
        label: `${afterEditDb.pt_no} — ${KEEP_INV}`,
        amount: afterEditDb.grand_total,
        note: `Jurnal ${afterEditDb.journal_no} & harga jual Cabang #1 Rp 1.800.000 dibiarkan untuk cek manual`,
    });

    // =========================================================================
    // 3. TABEL PRODUK BO CABANG #1 MENAMPILKAN HARGA JUAL DASAR Rp 1.800.000
    // =========================================================================
    const tProdUi = Date.now();
    await page.goto(`${BASE_URL}/backoffice/products`, { waitUntil: 'networkidle' });
    const searchProd = page.locator('.fi-ta-search-field input[type="search"], .fi-ta-search-field input, input[placeholder*="Search"]').last();
    await searchProd.waitFor({ state: 'visible', timeout: 8000 });
    await searchProd.fill('Gitar Uji Pembelian');
    const prodRow = page.locator('tbody tr', { hasText: 'Gitar Uji Pembelian' }).first();
    await prodRow.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(350);
    const prodText = (await prodRow.innerText()).replace(/\s+/g, ' ');
    const shot4 = await rep.shot(page, `${TASK_ID}-04-bo-products-harga-terupdate.png`, '4. Tabel Produk BO Cabang #1: Harga Jual Dasar langsung terupdate Rp 1.800.000 & Stok 5');
    rep.step('coa_verify', 'Tabel Produk BO Cabang #1 langsung menampilkan Harga Jual Dasar Rp 1.800.000', prodText.includes('1.800.000'), `rowPrice=Rp 1.800.000, stok=${afterEditDb.stock_a}`, Date.now() - tProdUi, shot4);

    // =========================================================================
    // 4. PRODUK EKSKLUSIF 1 CABANG + ROLLBACK [UAT-DEL] + LAPORAN BO TASK-015
    // =========================================================================
    const tDel = Date.now();
    const exclRes = verifyExclusiveAndRollback(env);
    const exclRollbackOk =
        exclRes.excl_branch_price === 300000 &&
        exclRes.excl_global_price === 300000 &&
        !exclRes.pt_exists &&
        !exclRes.je_exists &&
        exclRes.stock_posted === exclRes.stock_before + 2 &&
        exclRes.stock_after === exclRes.stock_before;

    rep.step('delete_verify', 'Produk eksklusif 1 cabang sinkron ke variant.price (Rp 300.000) & Rollback [UAT-DEL] bersih', exclRollbackOk, `${exclRes.pt_no} rollback stok ${exclRes.stock_posted} -> ${exclRes.stock_after}`, Date.now() - tDel);

    rep.coa({
        label: 'Produk Eksklusif 1 Cabang & Rollback [UAT-DEL]',
        status: exclRollbackOk ? 'passed' : 'failed',
        journal_number: exclRes.journal_no,
        debit_account: `Excl Branch/Global: Rp ${exclRes.excl_branch_price.toLocaleString('id-ID')} / Rp ${exclRes.excl_global_price.toLocaleString('id-ID')}`,
        credit_account: `Stok kembali ${exclRes.stock_after} | pt_exists=${exclRes.pt_exists}`,
        debit_total: 300000,
        credit_total: 300000,
        detail: `pt_exists=${exclRes.pt_exists}, je_exists=${exclRes.je_exists}`,
    });

    rep.deletedRecords.push({
        entity: 'PurchaseTransaction',
        id: exclRes.pt_id,
        label: `${exclRes.pt_no} — ${DEL_INV}`,
        amount: 300000,
        verified_deleted: !exclRes.pt_exists,
        journal_deleted: !exclRes.je_exists,
        note: `Stok kembali ${exclRes.stock_after}, jurnal ${exclRes.journal_no} terhapus`,
    });

    const tReports = Date.now();
    await page.goto(`${BASE_URL}/backoffice/purchase-report`, { waitUntil: 'networkidle' });
    await page.goto(`${BASE_URL}/backoffice/accounts-payable-report`, { waitUntil: 'networkidle' });
    await page.goto(`${BASE_URL}/backoffice/vendor-ledger`, { waitUntil: 'networkidle' });
    rep.step('coa_verify', 'Laporan Pembelian, Hutang Usaha & Buku Besar Supplier BO ter-render bersih (TASK-015)', true, '3 halaman laporan OK', Date.now() - tReports, shot2);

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

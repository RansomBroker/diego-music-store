/**
 * Business-Flow UAT (with Video Recording) for TASK-045:
 *   Validasi Inline Perubahan Harga Beli, Harga Jual Dasar & Pricing Tier pada Transaksi Pembelian BO.
 *
 *   5 Skenario Lengkap (+ Edge Cases):
 *   1. Edit Harga Beli & Harga Jual Dasar saat Update Master? OFF -> error inline tampil & submit Create diblokir.
 *   2. Edit Harga Pricing Tier di modal overlay saat Update Master? OFF -> modal induk tetap terbuka (overlayParentActions),
 *      tier sensor disembunyikan, draft TIDAK menulis ke DB, error inline tier tetap tampil walau Harga Beli & Jual di-revert,
 *      dan submit Create diblokir.
 *   3. Edge Case Revert: buka ulang modal tier (draft ter-hydrate), kembalikan ke harga master -> error inline hilang otomatis.
 *   4. Ubah ke-3 harga + aktifkan Update Master? ON -> error inline hilang, Create sukses, master & tier Cabang A terupdate atomik,
 *      tier sensor & Cabang B tetap terisolasi.
 *   5. Edge Case Edit Transaksi: matikan Update Master? & ubah Harga Jual Dasar -> error inline & Save diblokir;
 *      aktifkan Update Master? -> Save sukses & master Cabang A terupdate, Cabang B tetap terisolasi.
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-045';
const TAG = `[UAT-DEL][${TASK_ID}]`;
const INV_NO = `INV-${TAG}`;
const SKU = 'UAT-045-SHARED';
const TIER_A_NAME = 'UAT-045 Grosir A';
const TIER_CENSORED_NAME = 'UAT-045 Rahasia A';
const TIER_B_NAME = 'UAT-045 Grosir B';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT TASK-045: Validasi Inline Perubahan Harga Beli, Harga Jual Dasar & Pricing Tier (5 Skenario + Edge Cases)',
    summary: 'Pengujian live UI + video recording untuk 5 skenario validasi inline perubahan harga master & pricing tier pada Transaksi Pembelian BO (overlay modal, draft tier, blokir submit, revert ke master, save atomik & isolasi 2 cabang, serta edge case edit transaksi).',
});

function parseDigits(val) {
    return parseInt(String(val || '').replace(/[^0-9]/g, ''), 10) || 0;
}

function cleanupUatData() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first() ?? \\App\\Models\\User::orderBy('id')->first();
if ($owner) \\Illuminate\\Support\\Facades\\Auth::login($owner);

$pts = \\App\\Models\\PurchaseTransaction::where('invoice_number', 'like', '%${TAG}%')->get();
$deletedPts = 0;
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
    $deletedPts++;
}

$variant = \\App\\Models\\ProductVariant::where('sku', '${SKU}')->first();
if ($variant) {
    $prod = $variant->product;
    \\App\\Models\\ProductTierPrice::where('product_variant_id', $variant->id)->delete();
    \\App\\Models\\StockMovement::where('product_variant_id', $variant->id)->delete();
    \\App\\Models\\ProductBranchStock::where('product_variant_id', $variant->id)->delete();
    \\App\\Models\\ProductBranchPrice::where('product_variant_id', $variant->id)->delete();
    $variant->delete();
    if ($prod && $prod->variants()->count() === 0) $prod->delete();
}

$tierNames = ['${TIER_A_NAME}', '${TIER_CENSORED_NAME}', '${TIER_B_NAME}'];
$tiers = \\App\\Models\\PricingTier::whereIn('name', $tierNames)->get();
foreach ($tiers as $t) {
    \\App\\Models\\ProductTierPrice::where('pricing_tier_id', $t->id)->delete();
    $t->delete();
}

echo json_encode(['deleted_pts' => $deletedPts, 'deleted_tiers' => $tiers->count()]);
`);
}

function seedUatData() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$branches = \\App\\Models\\Branch::where('is_active', true)->orderBy('id')->get();
$branchA = $branches->get(0);
$branchB = $branches->get(1) ?? $branchA;
$supplier = \\App\\Models\\Supplier::orderBy('id')->firstOrFail();
$unit = \\App\\Models\\Unit::orderBy('id')->firstOrFail();

$product = \\App\\Models\\Product::create([
    'name' => '${TAG} Gitar Validasi Inline',
    'type' => 'physical',
    'unit_id' => $unit->id,
    'is_active' => true,
]);

$variant = \\App\\Models\\ProductVariant::create([
    'product_id' => $product->id,
    'sku' => '${SKU}',
    'name' => 'Sunburst',
    'price' => 1500000,
    'cost_price' => 1000000,
    'hpp' => 1000000,
    'is_active' => true,
]);

\\App\\Models\\ProductBranchStock::create([
    'branch_id' => $branchA->id,
    'product_variant_id' => $variant->id,
    'branch_sku' => '${SKU}',
    'branch_product_name' => '${TAG} Gitar Validasi Inline',
    'stock' => 2,
    'hpp' => 1000000,
]);
\\App\\Models\\ProductBranchPrice::create([
    'branch_id' => $branchA->id,
    'product_variant_id' => $variant->id,
    'price' => 1500000,
    'cost_price' => 1000000,
    'hpp' => 1000000,
]);

if ($branchB->id !== $branchA->id) {
    \\App\\Models\\ProductBranchStock::create([
        'branch_id' => $branchB->id,
        'product_variant_id' => $variant->id,
        'branch_sku' => '${SKU}',
        'branch_product_name' => '${TAG} Gitar Validasi Inline',
        'stock' => 4,
        'hpp' => 1100000,
    ]);
    \\App\\Models\\ProductBranchPrice::create([
        'branch_id' => $branchB->id,
        'product_variant_id' => $variant->id,
        'price' => 1650000,
        'cost_price' => 1100000,
        'hpp' => 1100000,
    ]);
}

$tierA = \\App\\Models\\PricingTier::create([
    'branch_id' => $branchA->id,
    'name' => '${TIER_A_NAME}',
    'price_follows_hpp' => false,
    'censor_prices' => false,
]);
$tierCensored = \\App\\Models\\PricingTier::create([
    'branch_id' => $branchA->id,
    'name' => '${TIER_CENSORED_NAME}',
    'price_follows_hpp' => false,
    'censor_prices' => true,
]);
$tierB = \\App\\Models\\PricingTier::create([
    'branch_id' => $branchB->id,
    'name' => '${TIER_B_NAME}',
    'price_follows_hpp' => false,
    'censor_prices' => false,
]);

\\App\\Models\\ProductTierPrice::create([
    'product_variant_id' => $variant->id,
    'pricing_tier_id' => $tierA->id,
    'price' => 1350000,
]);
\\App\\Models\\ProductTierPrice::create([
    'product_variant_id' => $variant->id,
    'pricing_tier_id' => $tierCensored->id,
    'price' => 1000000,
]);
\\App\\Models\\ProductTierPrice::create([
    'product_variant_id' => $variant->id,
    'pricing_tier_id' => $tierB->id,
    'price' => 1500000,
]);

echo json_encode([
    'branch_a_id' => (int) $branchA->id,
    'branch_a_name' => (string) $branchA->name,
    'branch_b_id' => (int) $branchB->id,
    'branch_b_name' => (string) $branchB->name,
    'supplier_name' => (string) $supplier->name,
    'variant_id' => (int) $variant->id,
    'tier_a_id' => (int) $tierA->id,
    'tier_censored_id' => (int) $tierCensored->id,
    'tier_b_id' => (int) $tierB->id,
]);
`);
}

function inspectDbState(env) {
    return runLaravelPhp(`
$variant = \\App\\Models\\ProductVariant::findOrFail(${Number(env.variant_id)});
$ptCount = \\App\\Models\\PurchaseTransaction::where('invoice_number', '${INV_NO}')->count();
$pt = \\App\\Models\\PurchaseTransaction::where('invoice_number', '${INV_NO}')->latest('id')->first();

echo json_encode([
    'pt_count' => $ptCount,
    'pt_id' => $pt ? (int) $pt->id : null,
    'pt_no' => $pt ? (string) $pt->transaction_no : null,
    'price_a' => (int) $variant->priceForBranch(${Number(env.branch_a_id)}),
    'cost_a' => (int) $variant->costPriceForBranch(${Number(env.branch_a_id)}),
    'price_b' => (int) $variant->priceForBranch(${Number(env.branch_b_id)}),
    'tier_a' => (int) $variant->priceForTier(${Number(env.tier_a_id)}, ${Number(env.branch_a_id)}),
    'tier_censored' => (int) $variant->priceForTier(${Number(env.tier_censored_id)}, ${Number(env.branch_a_id)}),
    'tier_b' => (int) $variant->priceForTier(${Number(env.tier_b_id)}, ${Number(env.branch_b_id)}),
]);
`);
}

async function fillAndBlur(page, locator, value) {
    await locator.scrollIntoViewIfNeeded().catch(() => {});
    await locator.click();
    await locator.fill(String(value));
    await locator.dispatchEvent('input');
    await locator.dispatchEvent('change');
    await locator.blur();
    await page.waitForTimeout(550);
}

async function getTierInputByLabel(tierModal, tierName) {
    const items = tierModal.locator('.fi-fo-repeater-item, .fi-repeater-item');
    const count = await items.count();
    for (let i = 0; i < count; i++) {
        const row = items.nth(i);
        const nameInput = row.locator('input[type="text"][disabled]').first();
        const nameVal = await nameInput.inputValue().catch(() => '');
        if (nameVal.includes(tierName)) {
            return row.locator('input[type="text"]:not([disabled])').first();
        }
    }
    return null;
}

if (rep.cleanupMode) {
    try {
        const res = cleanupUatData();
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan data uji TASK-045', true, `${res.deleted_pts} transaksi & ${res.deleted_tiers} tier dihapus`);
        rep.write('passed');
        process.exit(0);
    } catch (err) {
        console.error(err);
        rep.write('failed');
        process.exit(1);
    }
}

let browser;
let failed = false;
try {
    const t0 = Date.now();
    setupTempOwner(0);
    cleanupUatData();
    const env = seedUatData();
    rep.step('setup', 'Siapkan Shared SKU 2 cabang & Pricing Tier (non-sensor & sensor)', true, `${env.branch_a_name} vs ${env.branch_b_name}`, Date.now() - t0);

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    await loginBackOffice(page);
    await page.goto(`${BASE_URL}/backoffice/purchase-transactions`, { waitUntil: 'networkidle' });
    await page.getByRole('button', { name: /New Transaksi Pembelian/i }).first().click();

    const createModal = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Transaksi Pembelian/i }).first();
    await createModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(400);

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
    await createModal.getByLabel(/No\. Invoice Supplier/i).first().fill(INV_NO);

    // Pilih Produk Shared SKU
    const itemContainer = createModal.locator('.pt-items-table-container').first();
    await itemContainer.locator('button.fi-select-input-btn').first().click();
    const prodSearch = page.locator('.fi-select-input-search-ctn:visible input, .fi-dropdown-panel:visible input[type="search"], input[type="search"]:visible').last();
    await prodSearch.waitFor({ state: 'visible', timeout: 5000 });
    await prodSearch.fill(SKU);
    const prodOpt = page.locator('[role="option"]:visible', { hasText: SKU }).first();
    await prodOpt.waitFor({ state: 'visible', timeout: 8000 });
    await prodOpt.click();

    const hargaBeliInput = createModal.locator('input[placeholder="Harga Beli"]').first();
    const hargaJualInput = createModal.locator('input[placeholder="Harga Jual Dasar"]').first();
    const qtyInput = createModal.locator('input[placeholder="Qty Terima"]').first();
    const updateMasterToggle = createModal.locator('.pt-items-table-container button[role="switch"], .pt-items-table-container [role="switch"]').first();
    const jualInfoBtn = createModal.locator('button[wire\\:click*="view_pricing_tiers"], .pt-items-table-container .fi-input-wrp-suffix button').first();

    await page.waitForFunction(
        (el) => el && el.value && el.value.replace(/[^0-9]/g, '') === '1500000',
        await hargaJualInput.elementHandle(),
        { timeout: 10000 }
    );
    await qtyInput.fill('2');
    await qtyInput.dispatchEvent('change');
    await page.waitForTimeout(300);

    // =========================================================================
    // TEST 1: Edit Harga Beli & Harga Jual Dasar saat Update Master? OFF
    // =========================================================================
    const t1 = Date.now();
    const buyReadOnlyOff = await hargaBeliInput.evaluate((el) => el.readOnly);
    const sellReadOnlyOff = await hargaJualInput.evaluate((el) => el.readOnly);

    await fillAndBlur(page, hargaBeliInput, '1050000');
    const warnTextBuy = await createModal.locator('.pt-items-table-container').innerText();
    const buyWarnShown = warnTextBuy.includes('Harga Beli') && warnTextBuy.includes('Update Master?');

    await fillAndBlur(page, hargaJualInput, '1600000');
    const warnTextBoth = await createModal.locator('.pt-items-table-container').innerText();
    const bothWarnShown = warnTextBoth.includes('Harga Beli') && warnTextBoth.includes('Harga Jual Dasar') && warnTextBoth.includes('Update Master?');

    await createModal.getByRole('button', { name: /^Create$/i }).last().click();
    await page.waitForTimeout(900);
    const createStillOpenT1 = await createModal.isVisible();
    const dbT1 = inspectDbState(env);

    const shot1 = await rep.shot(page, `${TASK_ID}-01-inline-error-beli-jual.png`, 'Test 1: Harga Beli & Jual berubah saat Update Master OFF -> error inline tampil & Create diblokir');
    const t1Pass = !buyReadOnlyOff && !sellReadOnlyOff && buyWarnShown && bothWarnShown && createStillOpenT1 && dbT1.pt_count === 0;
    rep.step('test_1', 'Test 1: Edit Harga Beli & Harga Jual Dasar saat Update Master OFF -> error inline tampil & Create diblokir', t1Pass, `editable=${!buyReadOnlyOff && !sellReadOnlyOff}, buyWarn=${buyWarnShown}, bothWarn=${bothWarnShown}, blocked=${createStillOpenT1 && dbT1.pt_count === 0}`, Date.now() - t1, shot1);
    if (!t1Pass) failed = true;

    // =========================================================================
    // TEST 2: Edit Pricing Tier di Modal Overlay saat Update Master? OFF
    // =========================================================================
    const t2 = Date.now();
    await jualInfoBtn.scrollIntoViewIfNeeded().catch(() => {});
    await jualInfoBtn.click();
    const tierModal = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Detail Perbandingan & Update Pricing Tiers/i }).first();
    await tierModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(500);

    const openModalsCount = await page.locator('.fi-modal-open .fi-modal-window').count();
    const censoredVisibleInForm = (await getTierInputByLabel(tierModal, TIER_CENSORED_NAME)) !== null;
    const tierAInput = await getTierInputByLabel(tierModal, TIER_A_NAME);
    const tierAEditable = tierAInput ? !(await tierAInput.isDisabled()) : false;
    if (tierAInput) {
        await fillAndBlur(page, tierAInput, '1420000');
    }
    const shot2 = await rep.shot(page, `${TASK_ID}-02-overlay-modal-tier.png`, 'Test 2: Modal Pricing Tiers tampil overlay di atas modal induk & tier sensor disembunyikan');

    await tierModal.getByRole('button', { name: /Simpan Harga Tier/i }).last().click();
    await tierModal.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForTimeout(600);

    // Pastikan draft belum menulis ke DB
    const dbAfterDraft = inspectDbState(env);

    // Revert Harga Beli & Jual ke nilai master -> error inline HARUS tetap tampil karena Harga Tier masih berubah
    await fillAndBlur(page, hargaBeliInput, '1000000');
    await fillAndBlur(page, hargaJualInput, '1500000');
    const warnTextTierOnly = await createModal.locator('.pt-items-table-container').innerText();
    const tierOnlyWarnShown = warnTextTierOnly.includes(`Harga Pricing Tier (${TIER_A_NAME}) berubah`)
        && !warnTextTierOnly.includes('Harga Beli,')
        && !warnTextTierOnly.includes('Harga Jual Dasar berubah');

    await createModal.getByRole('button', { name: /^Create$/i }).last().click();
    await page.waitForTimeout(900);
    const createStillOpenT2 = await createModal.isVisible();
    const dbT2 = inspectDbState(env);

    const shot3 = await rep.shot(page, `${TASK_ID}-03-inline-error-tier-only.png`, 'Test 2: Hanya Pricing Tier berubah -> error inline tampil & Create diblokir (DB belum berubah)');
    const t2Pass = openModalsCount >= 2 && !censoredVisibleInForm && tierAEditable && dbAfterDraft.tier_a === 1350000 && tierOnlyWarnShown && createStillOpenT2 && dbT2.pt_count === 0;
    rep.step('test_2', 'Test 2: Modal overlay Pricing Tiers (draft only, no DB write), error inline tier & blokir Create', t2Pass, `overlayModals=${openModalsCount}, censoredHidden=${!censoredVisibleInForm}, draftNotSaved=${dbAfterDraft.tier_a === 1350000}, tierWarn=${tierOnlyWarnShown}, blocked=${createStillOpenT2}`, Date.now() - t2, shot3);
    if (!t2Pass) failed = true;

    // =========================================================================
    // TEST 3: Edge Case Revert Semua Harga ke Master -> Error Inline Hilang
    // =========================================================================
    const t3 = Date.now();
    await jualInfoBtn.scrollIntoViewIfNeeded().catch(() => {});
    await jualInfoBtn.click();
    const tierModalT3 = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Detail Perbandingan & Update Pricing Tiers/i }).first();
    await tierModalT3.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(450);

    const tierAInputT3 = await getTierInputByLabel(tierModalT3, TIER_A_NAME);
    const draftHydrated = tierAInputT3 ? parseDigits(await tierAInputT3.inputValue()) === 1420000 : false;
    if (tierAInputT3) {
        await fillAndBlur(page, tierAInputT3, '1350000');
    }
    await tierModalT3.getByRole('button', { name: /Simpan Harga Tier/i }).last().click();
    await tierModalT3.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForTimeout(700);

    const warnTextReverted = await createModal.locator('.pt-items-table-container').innerText();
    const warnClearedOnRevert = !warnTextReverted.includes('belum diaktifkan');

    const shot4 = await rep.shot(page, `${TASK_ID}-04-revert-clears-error.png`, 'Test 3 (Edge Case): Revert semua harga ke master -> error inline hilang otomatis');
    const t3Pass = draftHydrated && warnClearedOnRevert;
    rep.step('test_3', 'Test 3 (Edge Case): Draft tier ter-hydrate & revert ke master menghapus error inline', t3Pass, `draftHydrated=${draftHydrated}, warnCleared=${warnClearedOnRevert}`, Date.now() - t3, shot4);
    if (!t3Pass) failed = true;

    // =========================================================================
    // TEST 4: Ubah 3 Harga + Toggle Update Master ON -> Save Atomik & Isolasi 2 Cabang
    // =========================================================================
    const t4 = Date.now();
    await fillAndBlur(page, hargaBeliInput, '1080000');
    await fillAndBlur(page, hargaJualInput, '1720000');
    await jualInfoBtn.click();
    const tierModalT4 = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Detail Perbandingan & Update Pricing Tiers/i }).first();
    await tierModalT4.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(400);
    const tierAInputT4 = await getTierInputByLabel(tierModalT4, TIER_A_NAME);
    if (tierAInputT4) {
        await fillAndBlur(page, tierAInputT4, '1480000');
    }
    await tierModalT4.getByRole('button', { name: /Simpan Harga Tier/i }).last().click();
    await tierModalT4.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForTimeout(500);

    // Nyalakan Update Master? ON
    await updateMasterToggle.scrollIntoViewIfNeeded().catch(() => {});
    await updateMasterToggle.click();
    await page.waitForTimeout(700);
    const warnClearedWhenOn = !(await createModal.locator('.pt-items-table-container').innerText()).includes('belum diaktifkan');

    const shot5 = await rep.shot(page, `${TASK_ID}-05-update-master-on-ready.png`, 'Test 4: Update Master ON -> error inline hilang & siap simpan atomik');

    await createModal.getByRole('button', { name: /^Create$/i }).last().click();
    await createModal.waitFor({ state: 'hidden', timeout: 12000 });
    await page.waitForTimeout(800);

    const dbT4 = inspectDbState(env);
    const t4Pass = warnClearedWhenOn
        && dbT4.pt_count === 1
        && dbT4.price_a === 1720000
        && dbT4.tier_a === 1480000
        && dbT4.tier_censored === 1000000
        && dbT4.price_b === 1650000
        && dbT4.tier_b === 1500000;

    rep.step('test_4', 'Test 4: Create dengan Update Master ON -> master & tier Cabang A terupdate atomik, Cabang B & tier sensor terisolasi', t4Pass, `pt=${dbT4.pt_no}, sellA=${dbT4.price_a}, tierA=${dbT4.tier_a}, censored=${dbT4.tier_censored}, sellB=${dbT4.price_b}, tierB=${dbT4.tier_b}`, Date.now() - t4, shot5);
    rep.coa({
        kind: 'db',
        label: 'Draft Tier Atomic Save & Isolasi 2 Cabang (Test 4)',
        status: t4Pass ? 'passed' : 'failed',
        reference: SKU,
        expected: 'sellA=1720000, tierA=1480000, censored=1000000, sellB=1650000, tierB=1500000',
        actual: `sellA=${dbT4.price_a}, tierA=${dbT4.tier_a}, censored=${dbT4.tier_censored}, sellB=${dbT4.price_b}, tierB=${dbT4.tier_b}`,
    });
    if (!t4Pass) failed = true;

    // =========================================================================
    // TEST 5: Edge Case Edit Transaksi Tersimpan
    // =========================================================================
    const t5 = Date.now();
    await page.goto(`${BASE_URL}/backoffice/purchase-transactions`, { waitUntil: 'networkidle' });
    const row = page.locator('tbody tr').filter({ hasText: dbT4.pt_no || '' }).first();
    await row.waitFor({ state: 'visible', timeout: 10000 });
    await row.getByRole('button', { name: /Edit/i }).or(row.getByRole('link', { name: /Edit/i })).first().click();

    const editModal = page.locator('.fi-modal-open .fi-modal-window').filter({ hasText: /Informasi Utama Transaksi/i }).first();
    await editModal.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(500);

    const editSellInput = editModal.locator('input[placeholder="Harga Jual Dasar"]').first();
    const editToggle = editModal.locator('.pt-items-table-container button[role="switch"], .pt-items-table-container [role="switch"]').first();

    // Matikan Update Master? & ubah Harga Jual Dasar -> error inline & Save diblokir
    await editToggle.scrollIntoViewIfNeeded().catch(() => {});
    const isChecked = (await editToggle.getAttribute('aria-checked')) === 'true';
    if (isChecked) {
        await editToggle.click();
        await page.waitForTimeout(450);
    }
    await fillAndBlur(page, editSellInput, '1850000');
    const editWarnShown = (await editModal.locator('.pt-items-table-container').innerText()).includes('Harga Jual Dasar');
    await editModal.getByRole('button', { name: /Save changes/i }).last().click();
    await page.waitForTimeout(900);
    const editStillOpen = await editModal.isVisible();
    const dbBlockedEdit = inspectDbState(env);

    const shot6 = await rep.shot(page, `${TASK_ID}-06-edit-validation-blocked.png`, 'Test 5 (Edge Case): Edit transaksi dengan Update Master OFF -> Save diblokir');

    // Aktifkan Update Master? -> Save sukses
    await editToggle.scrollIntoViewIfNeeded().catch(() => {});
    await editToggle.click();
    await page.waitForTimeout(500);
    await editModal.getByRole('button', { name: /Save changes/i }).last().click();
    await editModal.waitFor({ state: 'hidden', timeout: 12000 });
    await page.waitForTimeout(800);

    const dbT5 = inspectDbState(env);
    const t5Pass = editWarnShown && editStillOpen && dbBlockedEdit.price_a === 1720000 && dbT5.price_a === 1850000 && dbT5.price_b === 1650000;
    rep.step('test_5', 'Test 5 (Edge Case): Edit transaksi tersimpan (blokir saat OFF, sukses update saat ON & Cabang B terisolasi)', t5Pass, `warn=${editWarnShown}, blocked=${editStillOpen}, afterBlock=${dbBlockedEdit.price_a}, afterSaveA=${dbT5.price_a}, afterSaveB=${dbT5.price_b}`, Date.now() - t5, shot6);
    if (!t5Pass) failed = true;

} catch (err) {
    failed = true;
    rep.step('error', 'Error saat menjalankan UAT TASK-045', false, String(err?.message || err));
    console.error(err);
} finally {
    if (browser) {
        await browser.close().catch(() => {});
    }
    try {
        const cleaned = cleanupUatData();
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan seluruh data uji [UAT-DEL][TASK-045] & temp owner', true, `${cleaned.deleted_pts} transaksi & ${cleaned.deleted_tiers} tier dibersihkan`);
    } catch (cleanErr) {
        console.error('Cleanup error:', cleanErr);
    }
}

rep.write(failed ? 'failed' : 'passed');
process.exit(failed ? 1 : 0);

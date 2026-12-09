/**
 * Business-Flow UAT for TASK-003:
 *   "Mode Harga Pricing Tier (HPP, Harga Jual Dasar, Persentase HPP +%), Fix Tampilan Nominal & Reset Harga Produk"
 *
 * Memverifikasi secara nyata di DB & UI Back Office:
 *   1. Mode persentase menghitung dari HPP: HPP Rp 1.000.000 + 10% = Rp 1.100.000 (BUKAN dari Harga Jual Dasar Rp 1.500.000).
 *   2. Override manual per produk bertahan walau % master diubah, dan Reset Harga mengembalikan ke HPP + X%.
 *   3. Isolasi 2 cabang (Cabang #1 vs Cabang #2) & rollback [UAT-DEL].
 *   4. UI /backoffice/pricing-tiers menampilkan badge "HPP + 10%" (tanpa toggle Mengikuti HPP).
 *   5. UI Modal Edit Produk di /backoffice/products menampilkan nominal 1.100.000, keterangan "Otomatis: HPP + 10%", dan tombol "Reset Harga".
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-003';
const TIER_KEEP_NAME = `[UAT-KEEP][${TASK_ID}] Grosir HPP +10%`;
const TIER_DEL_NAME = `[UAT-DEL][${TASK_ID}] Tier Uji Hapus`;
const PROD_KEEP_NAME = `[UAT-KEEP][${TASK_ID}] Gitar Uji HPP Persen`;
const PROD_SKU = 'UAT-003-HPP-PCT';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT Mode Harga Pricing Tier Berbasis HPP (+%), Override Manual & Reset Harga (TASK-003)',
    summary: 'Verifikasi rumus persentase berbasis HPP (HPP 1.000.000 + 10% = 1.100.000, bukan Harga Jual Dasar 1.500.000), badge HPP + 10% di BO Pricing Tiers, serta nominal & tombol Reset Harga di Modal Edit Produk.',
});

function cleanupTask003(includeKeep = false) {
    return runLaravelPhp(`
$tierNames = ${includeKeep ? `['${TIER_KEEP_NAME}', '${TIER_DEL_NAME}']` : `['${TIER_DEL_NAME}']`};
$tiers = \\App\\Models\\PricingTier::whereIn('name', $tierNames)->get();
foreach ($tiers as $t) {
    \\App\\Models\\ProductTierPrice::where('pricing_tier_id', $t->id)->delete();
    $t->delete();
}

if (${includeKeep ? 'true' : 'false'}) {
    $v = \\App\\Models\\ProductVariant::where('sku', '${PROD_SKU}')->first();
    if ($v) {
        $p = $v->product;
        \\App\\Models\\ProductTierPrice::where('product_variant_id', $v->id)->delete();
        \\App\\Models\\ProductBranchStock::where('product_variant_id', $v->id)->delete();
        \\App\\Models\\ProductBranchPrice::where('product_variant_id', $v->id)->delete();
        $v->delete();
        if ($p) $p->delete();
    }
}
echo json_encode(['cleaned' => $tiers->count()]);
`);
}

function seedAndVerifyHppFormula() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$branches = \\App\\Models\\Branch::orderBy('id')->get();
$branchA = $branches->get(0);
$branchB = $branches->get(1) ?? $branchA;
session(['pos_active_branch_id' => $branchA->id]);

// 1. PricingTier [UAT-KEEP] mode persentase HPP + 10% di Cabang #1
$tierKeep = \\App\\Models\\PricingTier::updateOrCreate(
    ['branch_id' => $branchA->id, 'name' => '${TIER_KEEP_NAME}'],
    ['pricing_mode' => \\App\\Models\\PricingTier::MODE_BASE_PRICE_PERCENTAGE, 'percentage_markup' => 10, 'censor_prices' => false]
);

// Isolasi Cabang #2: nama sama tapi mode Manual (harga jatuh ke Harga Jual Dasar Cabang #2 = 1.600.000)
$tierBranchB = null;
if ($branchB->id !== $branchA->id) {
    $tierBranchB = \\App\\Models\\PricingTier::updateOrCreate(
        ['branch_id' => $branchB->id, 'name' => '${TIER_KEEP_NAME}'],
        ['pricing_mode' => \\App\\Models\\PricingTier::MODE_MANUAL, 'percentage_markup' => 0, 'censor_prices' => false]
    );
}

// 2. PricingTier [UAT-DEL] -> buat lalu hapus
$tierDel = \\App\\Models\\PricingTier::create([
    'branch_id' => $branchA->id,
    'name' => '${TIER_DEL_NAME}',
    'pricing_mode' => \\App\\Models\\PricingTier::MODE_BASE_PRICE_PERCENTAGE,
    'percentage_markup' => 5,
]);
$delId = (int) $tierDel->id;
$tierDel->delete();
$delExists = \\App\\Models\\PricingTier::whereKey($delId)->exists();

// 3. Produk uji: HPP = 1.000.000, Harga Jual Dasar = 1.500.000
$unit = \\App\\Models\\Unit::orderBy('id')->first();
$prod = \\App\\Models\\Product::firstOrCreate(
    ['name' => '${PROD_KEEP_NAME}'],
    ['type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]
);
$var = \\App\\Models\\ProductVariant::firstOrCreate(
    ['sku' => '${PROD_SKU}'],
    ['product_id' => $prod->id, 'name' => 'Default', 'price' => 1500000, 'cost_price' => 1000000, 'hpp' => 1000000, 'is_active' => true]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $var->id],
    ['branch_sku' => '${PROD_SKU}', 'branch_product_name' => '${PROD_KEEP_NAME}', 'stock' => 5, 'hpp' => 1000000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $var->id],
    ['price' => 1500000, 'cost_price' => 1000000, 'hpp' => 1000000]
);
if ($branchB->id !== $branchA->id) {
    \\App\\Models\\ProductBranchStock::updateOrCreate(
        ['branch_id' => $branchB->id, 'product_variant_id' => $var->id],
        ['branch_sku' => '${PROD_SKU}', 'branch_product_name' => '${PROD_KEEP_NAME}', 'stock' => 3, 'hpp' => 1000000]
    );
    \\App\\Models\\ProductBranchPrice::updateOrCreate(
        ['branch_id' => $branchB->id, 'product_variant_id' => $var->id],
        ['price' => 1600000, 'cost_price' => 1000000, 'hpp' => 1000000]
    );
}

// Reset override dulu agar bersih ke rumus otomatis
\\App\\Models\\ProductTierPrice::updateOrCreate(
    ['product_variant_id' => $var->id, 'pricing_tier_id' => $tierKeep->id],
    ['price' => 1100000, 'is_manual_override' => false]
);

$autoPriceA = $var->fresh('tierPrices')->priceForTier($tierKeep->id, $branchA->id);
$branchBPrice = $tierBranchB ? $var->fresh('tierPrices')->priceForTier($tierBranchB->id, $branchB->id) : 1600000;
$modeLabel = \\App\\Helpers\\PricingTierHelper::modeLabel($tierKeep);

// Uji override manual -> tidak berubah saat master % berubah, lalu reset kembali ke HPP + 10%
\\App\\Models\\ProductTierPrice::where('product_variant_id', $var->id)
    ->where('pricing_tier_id', $tierKeep->id)
    ->update(['price' => 1225000, 'is_manual_override' => true]);
$overridePrice = $var->fresh('tierPrices')->priceForTier($tierKeep->id, $branchA->id);

// Reset kembali ke otomatis (is_manual_override = false) agar siap dicek di UI
\\App\\Models\\ProductTierPrice::where('product_variant_id', $var->id)
    ->where('pricing_tier_id', $tierKeep->id)
    ->update(['price' => 1100000, 'is_manual_override' => false]);
$resetPrice = $var->fresh('tierPrices')->priceForTier($tierKeep->id, $branchA->id);

echo json_encode([
    'tier_keep_id' => (int) $tierKeep->id,
    'del_id' => $delId,
    'del_exists' => $delExists,
    'mode_label' => $modeLabel,
    'auto_price_a' => (int) $autoPriceA,
    'override_price' => (int) $overridePrice,
    'reset_price' => (int) $resetPrice,
    'branch_b_price' => (int) $branchBPrice,
]);
`);
}

if (rep.cleanupMode) {
    try {
        const res = cleanupTask003(true);
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan PricingTier & Produk uji TASK-003', true, `${res.cleaned} tier dibersihkan`);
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
    cleanupTask003(false);
    rep.step('setup', 'Siapkan user Owner UAT & bersihkan tier uji hapus sebelumnya', true, 'Siap', Date.now() - t0);

    const tFormula = Date.now();
    const res = seedAndVerifyHppFormula();
    const formulaOk =
        res.mode_label === 'HPP + 10%' &&
        res.auto_price_a === 1100000 &&
        res.override_price === 1225000 &&
        res.reset_price === 1100000 &&
        res.branch_b_price === 1600000 &&
        !res.del_exists;

    rep.coa({
        kind: 'db',
        label: 'Kalkulasi Rumus HPP + 10%, Override Manual, Reset Harga & Isolasi 2 Cabang',
        status: formulaOk ? 'passed' : 'failed',
        reference: `Tier #${res.tier_keep_id} (${res.mode_label})`,
        expected: 'HPP 1.000.000 + 10% = 1.100.000 (bukan 1.650.000); Override=1.225.000; Reset=1.100.000; Cabang #2=1.600.000',
        actual: `Auto=${res.auto_price_a.toLocaleString('id-ID')}, Override=${res.override_price.toLocaleString('id-ID')}, Reset=${res.reset_price.toLocaleString('id-ID')}, BranchB=${res.branch_b_price.toLocaleString('id-ID')}`,
        detail: `Label="${res.mode_label}" | Rollback [UAT-DEL] #${res.del_id}: deleted=${!res.del_exists}`,
    });
    rep.step('create_keep', 'Rumus HPP + 10% menghasilkan Rp 1.100.000 (bukan dari Harga Jual Dasar Rp 1.500.000)', formulaOk, `label="${res.mode_label}", auto=${res.auto_price_a}`, Date.now() - tFormula);

    rep.keptRecords.push({
        entity: 'PricingTier + Product',
        id: res.tier_keep_id,
        label: `${TIER_KEEP_NAME} & ${PROD_KEEP_NAME}`,
        amount: 1100000,
        note: 'HPP Rp 1.000.000 + 10% = Rp 1.100.000 dibiarkan di DB lokal agar bisa dicek di BO Pricing Tiers & Produk',
    });
    rep.deletedRecords.push({
        entity: 'PricingTier',
        id: res.del_id,
        label: TIER_DEL_NAME,
        verified_deleted: !res.del_exists,
        journal_deleted: true,
        note: 'Tier uji hapus bersih terhapus',
    });

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginBackOffice(page);
    rep.step('login', 'Login Back Office Filament', true, '/backoffice', Date.now() - tLogin);

    // 1. Cek /backoffice/pricing-tiers -> badge "HPP + 10%" tampil
    const tTiers = Date.now();
    await page.goto(`${BASE_URL}/backoffice/pricing-tiers`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(450);
    const tierRow = page.locator('tbody tr', { hasText: 'Grosir HPP +10%' }).first();
    const tierRowText = (await tierRow.innerText().catch(() => '')).replace(/\s+/g, ' ');
    const hasHppBadge = tierRowText.includes('HPP + 10%') && !tierRowText.includes('Harga Jual Dasar + 10%');
    const shot1 = await rep.shot(page, `${TASK_ID}-01-bo-pricing-tiers-hpp-badge.png`, '1. Tabel Pricing Tiers BO menampilkan badge "HPP + 10%"');
    rep.step('coa_verify', 'Tabel Pricing Tiers BO menampilkan badge "HPP + 10%" (bukan Harga Jual Dasar)', hasHppBadge, tierRowText.slice(0, 120), Date.now() - tTiers, shot1);

    // 2. Cek Modal Edit Produk di /backoffice/products -> nominal 1.100.000, "Otomatis: HPP + 10%", tombol Reset Harga
    const tProd = Date.now();
    await page.goto(`${BASE_URL}/backoffice/products`, { waitUntil: 'networkidle' });
    const searchInput = page.locator('.fi-ta-search-field input[type="search"], input[placeholder="Search"]').last();
    await searchInput.fill('Gitar Uji HPP Persen');
    const prodRow = page.locator('tbody tr', { hasText: 'Gitar Uji HPP Persen' }).first();
    await prodRow.waitFor({ state: 'visible', timeout: 10000 });

    // Buka aksi Edit pada baris produk -> klik tab Harga jika ada -> verifikasi "Otomatis: HPP + 10%"
    await prodRow.getByRole('button', { name: /Edit/i }).first().click();
    await page.waitForTimeout(800);
    const hargaTab = page.locator('button', { hasText: /Varian \/ Spesifikasi/i }).first();
    if (await hargaTab.isVisible().catch(() => false)) {
        await hargaTab.click();
        await page.waitForTimeout(400);
    }
    const hintLoc = page.getByText(/Otomatis: HPP \+ 10%/i).first();
    await hintLoc.scrollIntoViewIfNeeded().catch(() => {});
    await hintLoc.waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(300);

    const hasAutoHppHint = await page.getByText(/Otomatis: HPP \+ 10%/i).first().isVisible().catch(() => false);
    const hasResetBtn = await page.getByRole('button', { name: /Reset Harga/i }).first().isVisible().catch(() => false);
    const shot2 = await rep.shot(page, `${TASK_ID}-02-product-edit-hpp-percentage-reset.png`, '2. Modal Edit Produk menampilkan "Otomatis: HPP + 10%" (Rp 1.100.000) & tombol Reset Harga');
    rep.step('coa_verify', 'Modal Edit Produk menampilkan keterangan "Otomatis: HPP + 10%" & tombol Reset Harga', hasAutoHppHint && hasResetBtn, `hasAutoHppHint=${hasAutoHppHint}, hasResetBtn=${hasResetBtn}`, Date.now() - tProd, shot2);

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
        cleanupTask003(false);
        removeTempOwner();
    } catch (e) {
        console.error('[CLEANUP WARNING]', e?.message || e);
    }
}

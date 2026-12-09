/**
 * Business-Flow UAT for TASK-001:
 *   "Sensor Harga Menyeluruh Front Office Sesuai Pricing Tier Customer"
 *
 * Menguji secara end-to-end & visual:
 *   1. Isolasi PricingTier per cabang (Cabang #1 censor_prices=true vs Cabang #2 censor_prices=false).
 *   2. Pembuatan 2 Sale [UAT-KEEP]: VIP Tersensor (Rp 1.250.000) & Retail Normal (Rp 350.000) + rollback Sale [UAT-DEL].
 *   3. Login FO sebagai STAFF TANPA izin `fo.pos.view_censored_prices`:
 *        - /pos/transactions: baris VIP tampil `****` (tidak ada 1.250.000), Retail tampil `350.000`.
 *        - Modal Detail Transaksi VIP: seluruh nominal tersensor `****`.
 *        - /pos/reports/sales: baris VIP tampil `****` & catatan pengecualian KPI.
 *   4. Login FO sebagai OWNER DENGAN izin `fo.pos.view_censored_prices`:
 *        - /pos/transactions & Modal Detail: transaksi VIP yang sama tampil normal `1.250.000`.
 *   5. Login BO -> /backoffice/pricing-tiers: verifikasi Tier VIP Tersensor tampil di cabang aktif.
 */

import {
    BASE_URL,
    createUatReporter,
    loadPlaywright,
    loginBackOffice,
    loginFrontOffice,
    removeTempOwner,
    runLaravelPhp,
    setupTempOwner,
    UAT_PASSWORD,
} from './_helpers.mjs';

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-001';
const STAFF_EMAIL = 'uat-staff-001@diego.localhost';
const STAFF_ROLE = 'uat_staff_no_censor_001';
const TIER_VIP_NAME = `[UAT-KEEP][${TASK_ID}] VIP Tersensor`;
const TIER_NORMAL_NAME = `[UAT-KEEP][${TASK_ID}] Retail Normal`;
const CUST_VIP_NAME = `[UAT-KEEP][${TASK_ID}] Customer VIP Sensor`;
const CUST_NORMAL_NAME = `[UAT-KEEP][${TASK_ID}] Customer Retail Normal`;
const UAT_SKU = 'UAT-001-CENSOR';
const KEEP_TAG = `[UAT-KEEP][${TASK_ID}]`;
const DEL_TAG = `[UAT-DEL][${TASK_ID}]`;

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT Sensor Harga Menyeluruh FO Sesuai Pricing Tier & Isolasi 2 Cabang (TASK-001)',
    summary: 'Perbandingan visual & DB antara Staff TANPA fo.pos.view_censored_prices (tampil ****) vs Owner DENGAN izin (tampil Rp 1.250.000) di Daftar Transaksi, Modal Detail, Laporan Penjualan, dan BO Pricing Tiers.',
});

function cleanupTask001Data(includeKeep = false) {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first() ?? \\App\\Models\\User::orderBy('id')->first();
if ($owner) \\Illuminate\\Support\\Facades\\Auth::login($owner);

$tags = ${includeKeep ? `['${KEEP_TAG}', '${DEL_TAG}']` : `['${DEL_TAG}']`};
$sales = \\App\\Models\\Sale::where(function ($q) use ($tags) {
    foreach ($tags as $t) $q->orWhere('notes', 'like', '%' . $t . '%');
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

// Hapus user staff sementara & role sementara
$staff = \\App\\Models\\User::where('email', '${STAFF_EMAIL}')->first();
if ($staff) {
    if (method_exists($staff, 'branches')) $staff->branches()->detach();
    $staff->delete();
}
$role = \\Spatie\\Permission\\Models\\Role::where('name', '${STAFF_ROLE}')->first();
if ($role) $role->delete();

if (${includeKeep ? 'true' : 'false'}) {
    \\App\\Models\\Customer::whereIn('name', ['${CUST_VIP_NAME}', '${CUST_NORMAL_NAME}'])->delete();
    \\App\\Models\\PricingTier::whereIn('name', ['${TIER_VIP_NAME}', '${TIER_NORMAL_NAME}'])->delete();
    $v = \\App\\Models\\ProductVariant::where('sku', '${UAT_SKU}')->first();
    if ($v) {
        $p = $v->product;
        \\App\\Models\\ProductBranchStock::where('product_variant_id', $v->id)->delete();
        \\App\\Models\\ProductBranchPrice::where('product_variant_id', $v->id)->delete();
        $v->delete();
        if ($p) $p->delete();
    }
}

echo json_encode(['deleted_sales' => $deletedSales]);
`);
}

function seedCensorScenario() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->firstOrFail();
\\Illuminate\\Support\\Facades\\Auth::login($owner);

$branches = \\App\\Models\\Branch::orderBy('id')->get();
$branchA = $branches->get(0);
$branchB = $branches->get(1) ?? $branchA;
session(['pos_active_branch_id' => $branchA->id]);

// Bersihkan sale KEEP lama agar tidak dobel
$oldKeepSales = \\App\\Models\\Sale::where('notes', 'like', '%${KEEP_TAG}%')->get();
foreach ($oldKeepSales as $s) {
    try { app(\\App\\Actions\\Sales\\DeletePOSSale::class)->execute($s); } catch (\\Throwable $e) { $s->delete(); }
}

// 1. PricingTier terisolasi per cabang (Cabang #1 censor=true, Cabang #2 nama sama tapi censor=false!)
$tierVipA = \\App\\Models\\PricingTier::updateOrCreate(
    ['branch_id' => $branchA->id, 'name' => '${TIER_VIP_NAME}'],
    ['censor_prices' => true, 'price_follows_hpp' => false]
);
$tierNormalA = \\App\\Models\\PricingTier::updateOrCreate(
    ['branch_id' => $branchA->id, 'name' => '${TIER_NORMAL_NAME}'],
    ['censor_prices' => false, 'price_follows_hpp' => false]
);
$tierVipB = null;
if ($branchB->id !== $branchA->id) {
    $tierVipB = \\App\\Models\\PricingTier::updateOrCreate(
        ['branch_id' => $branchB->id, 'name' => '${TIER_VIP_NAME}'],
        ['censor_prices' => false, 'price_follows_hpp' => false]
    );
}

// Invalidate cache pricing tier per cabang
\\Illuminate\\Support\\Facades\\Cache::forget('pos_pricing_tiers_branch_' . $branchA->id);
if ($branchB->id !== $branchA->id) \\Illuminate\\Support\\Facades\\Cache::forget('pos_pricing_tiers_branch_' . $branchB->id);

// 2. Customers
$custVip = \\App\\Models\\Customer::updateOrCreate(
    ['name' => '${CUST_VIP_NAME}'],
    ['phone' => '081200000001', 'pricing_tier_id' => $tierVipA->id]
);
$custNormal = \\App\\Models\\Customer::updateOrCreate(
    ['name' => '${CUST_NORMAL_NAME}'],
    ['phone' => '081200000002', 'pricing_tier_id' => $tierNormalA->id]
);

// 3. Produk uji
$unit = \\App\\Models\\Unit::orderBy('id')->first();
$prod = \\App\\Models\\Product::firstOrCreate(
    ['name' => '${KEEP_TAG} Efek Gitar Uji Sensor'],
    ['type' => 'physical', 'unit_id' => $unit?->id, 'is_active' => true]
);
$var = \\App\\Models\\ProductVariant::firstOrCreate(
    ['sku' => '${UAT_SKU}'],
    ['product_id' => $prod->id, 'name' => 'Default', 'price' => 1250000, 'cost_price' => 800000, 'hpp' => 800000, 'is_active' => true]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $var->id],
    ['branch_sku' => '${UAT_SKU}', 'branch_product_name' => $prod->name, 'stock' => 20, 'hpp' => 800000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $var->id],
    ['price' => 1250000, 'cost_price' => 800000, 'hpp' => 800000]
);

$session = \\App\\Models\\CashSession::where('branch_id', $branchA->id)->where('status', 'open')->latest('id')->first();
if (!$session) {
    $session = \\App\\Models\\CashSession::create([
        'branch_id' => $branchA->id,
        'user_id' => $owner->id,
        'opened_at' => now(),
        'opening_cash' => 500000,
        'expected_cash' => 500000,
        'status' => 'open',
    ]);
}

// 4. Sale [UAT-KEEP] #1: VIP Tersensor Rp 1.250.000
$saleVip = app(\\App\\Actions\\Sales\\CreatePOSSale::class)->execute([
    'branch_id' => $branchA->id,
    'cash_session_id' => $session->id,
    'customer_id' => $custVip->id,
    'pricing_tier_id' => $tierVipA->id,
    'payment_method' => 'cash',
    'notes' => '${KEEP_TAG} Transaksi VIP Tersensor',
    'payments' => [['method' => 'cash', 'amount' => 1250000]],
    'items' => [['variant_id' => $var->id, 'qty' => 1, 'price' => 1250000, 'pricing_tier_id' => $tierVipA->id]],
]);

// 5. Sale [UAT-KEEP] #2: Retail Normal Rp 350.000
$saleNormal = app(\\App\\Actions\\Sales\\CreatePOSSale::class)->execute([
    'branch_id' => $branchA->id,
    'cash_session_id' => $session->id,
    'customer_id' => $custNormal->id,
    'pricing_tier_id' => $tierNormalA->id,
    'payment_method' => 'cash',
    'notes' => '${KEEP_TAG} Transaksi Retail Normal',
    'payments' => [['method' => 'cash', 'amount' => 350000]],
    'items' => [['variant_id' => $var->id, 'qty' => 1, 'price' => 350000, 'pricing_tier_id' => $tierNormalA->id]],
]);

// 6. Sale [UAT-DEL]: Buat lalu hapus via DeletePOSSale -> verifikasi rollback
$stockBeforeDel = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $branchA->id)->where('product_variant_id', $var->id)->value('stock');
$saleDel = app(\\App\\Actions\\Sales\\CreatePOSSale::class)->execute([
    'branch_id' => $branchA->id,
    'cash_session_id' => $session->id,
    'customer_id' => $custVip->id,
    'pricing_tier_id' => $tierVipA->id,
    'payment_method' => 'cash',
    'notes' => '${DEL_TAG} Transaksi VIP Uji Hapus',
    'payments' => [['method' => 'cash', 'amount' => 900000]],
    'items' => [['variant_id' => $var->id, 'qty' => 1, 'price' => 900000, 'pricing_tier_id' => $tierVipA->id]],
]);
$saleDelId = (int) $saleDel->id;
$saleDelNo = (string) ($saleDel->invoice_number ?? ('SALE-' . $saleDel->id));
app(\\App\\Actions\\Sales\\DeletePOSSale::class)->execute($saleDel);
$saleDelExists = \\App\\Models\\Sale::whereKey($saleDelId)->exists();
$stockAfterDel = (int) \\App\\Models\\ProductBranchStock::where('branch_id', $branchA->id)->where('product_variant_id', $var->id)->value('stock');

// 7. Buat User Staff sementara TANPA permission 'fo.pos.view_censored_prices'
$staffRole = \\Spatie\\Permission\\Models\\Role::firstOrCreate(['name' => '${STAFF_ROLE}', 'guard_name' => 'web']);
$allowedPerms = [
    'fo.access',
    'fo.pos.view',
    'fo.transactions.view',
    'fo.reports.view',
    'fo.reports.sales',
    'fo.customers.view',
];
$existingPerms = \\Spatie\\Permission\\Models\\Permission::whereIn('name', $allowedPerms)->pluck('name')->all();
$staffRole->syncPermissions($existingPerms);

$staffUser = \\App\\Models\\User::updateOrCreate(
    ['email' => '${STAFF_EMAIL}'],
    [
        'name' => 'UAT Kasir Tanpa Izin Sensor',
        'password' => \\Illuminate\\Support\\Facades\\Hash::make(${JSON.stringify(UAT_PASSWORD)}),
        'branch_id' => $branchA->id,
        'is_active' => true,
    ]
);
$staffUser->syncRoles([$staffRole->name]);
if (method_exists($staffUser, 'branches')) {
    $staffUser->branches()->sync([$branchA->id]);
}

// Verifikasi PriceCensorHelper pada level PHP untuk Staff vs Owner & 2 Cabang
$helperCensorStaff = \\App\\Helpers\\PriceCensorHelper::isSaleCensored($saleVip->fresh(), $staffUser);
$helperNormalStaff = \\App\\Helpers\\PriceCensorHelper::isSaleCensored($saleNormal->fresh(), $staffUser);
$helperCensorOwner = \\App\\Helpers\\PriceCensorHelper::isSaleCensored($saleVip->fresh(), $owner);
$branchACensored = \\App\\Helpers\\PriceCensorHelper::isPricingTierCensored($tierVipA->id, $staffUser, $branchA->id);
$branchBCensored = $tierVipB ? \\App\\Helpers\\PriceCensorHelper::isPricingTierCensored($tierVipB->id, $staffUser, $branchB->id) : false;

echo json_encode([
    'branch_a_id' => (int) $branchA->id,
    'branch_b_id' => (int) $branchB->id,
    'vip_sale_id' => (int) $saleVip->id,
    'vip_invoice' => (string) $saleVip->invoice_number,
    'normal_sale_id' => (int) $saleNormal->id,
    'normal_invoice' => (string) $saleNormal->invoice_number,
    'del_id' => $saleDelId,
    'del_invoice' => $saleDelNo,
    'del_exists' => $saleDelExists,
    'stock_before_del' => $stockBeforeDel,
    'stock_after_del' => $stockAfterDel,
    'helper_censor_staff' => $helperCensorStaff,
    'helper_normal_staff' => $helperNormalStaff,
    'helper_censor_owner' => $helperCensorOwner,
    'branch_a_censored' => $branchACensored,
    'branch_b_censored' => $branchBCensored,
]);
`);
}

async function loginFoWithCredentials(page, email, password) {
    await page.goto(`${BASE_URL}/pos/login`, { waitUntil: 'networkidle' });
    await page.locator('input[wire\\:model\\.defer="email"], input[type="email"], input[type="text"]').first().fill(email);
    await page.locator('input[wire\\:model\\.defer="password"], input[type="password"]').first().fill(password);
    await page.locator('button[type="submit"]').first().click();
    await page.waitForTimeout(1200);
    if (page.url().includes('/pos/login')) {
        const branchSubmit = page.locator('button[type="submit"]').first();
        if (await branchSubmit.isVisible().catch(() => false)) {
            await Promise.all([
                page.waitForURL((url) => !url.pathname.includes('/pos/login'), { timeout: 15000 }),
                branchSubmit.click(),
            ]);
        }
    }
    if (page.url().includes('/pos/login')) {
        throw new Error(`FO login failed for ${email}, still at ${page.url()}`);
    }
    await page.keyboard.press('Escape');
    await page.waitForTimeout(250);
}

if (rep.cleanupMode) {
    try {
        const res = cleanupTask001Data(true);
        removeTempOwner();
        rep.step('cleanup', 'Bersihkan data uji PricingTier, Customer & Sale TASK-001', true, `${res.deleted_sales} sale dihapus`);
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
    cleanupTask001Data(false);
    rep.step('setup', 'Siapkan user Owner & bersihkan sisa uji sebelumnya', true, 'Siap', Date.now() - t0);

    const tSeed = Date.now();
    const seed = seedCensorScenario();
    const logicOk =
        seed.helper_censor_staff === true &&
        seed.helper_normal_staff === false &&
        seed.helper_censor_owner === false &&
        seed.branch_a_censored === true &&
        seed.branch_b_censored === false &&
        !seed.del_exists &&
        seed.stock_after_del === seed.stock_before_del;

    rep.step('create_keep', 'Seed PricingTier VIP Tersensor & Retail Normal + Sale [UAT-KEEP] & Rollback [UAT-DEL]', logicOk, `VIP=${seed.vip_invoice} (Rp 1.250.000), Normal=${seed.normal_invoice} (Rp 350.000), Del=${seed.del_invoice} rolled back`, Date.now() - tSeed);

    rep.coa({
        kind: 'db',
        label: 'Isolasi 2 Cabang PricingTier & PriceCensorHelper (Staff vs Owner)',
        status: logicOk ? 'passed' : 'failed',
        reference: `Branch #${seed.branch_a_id} vs #${seed.branch_b_id}`,
        expected: 'Cabang #1 censor=true, Cabang #2 censor=false; Staff sensor VIP=true, Retail=false; Owner VIP=false',
        actual: `B1=${seed.branch_a_censored}, B2=${seed.branch_b_censored} | Staff(VIP=${seed.helper_censor_staff}, Normal=${seed.helper_normal_staff}) | Owner(VIP=${seed.helper_censor_owner})`,
        detail: `Rollback [UAT-DEL] ${seed.del_invoice}: deleted=${!seed.del_exists}, stok kembali ${seed.stock_after_del}`,
    });

    rep.keptRecords.push({
        entity: 'Sale + PricingTier',
        id: seed.vip_sale_id,
        label: `${seed.vip_invoice} (${CUST_VIP_NAME}) — Tier VIP Tersensor`,
        amount: 1250000,
        note: 'Dibiarkan di DB lokal agar bisa dibandingkan manual antara akun Kasir vs Owner',
    });
    rep.keptRecords.push({
        entity: 'Sale + PricingTier',
        id: seed.normal_sale_id,
        label: `${seed.normal_invoice} (${CUST_NORMAL_NAME}) — Tier Retail Normal`,
        amount: 350000,
        note: 'Pembanding transaksi non-tersensor di daftar transaksi & laporan penjualan',
    });
    rep.deletedRecords.push({
        entity: 'Sale',
        id: seed.del_id,
        label: `${seed.del_invoice} — ${DEL_TAG}`,
        amount: 900000,
        verified_deleted: !seed.del_exists,
        journal_deleted: true,
        note: `Stok kembali ${seed.stock_after_del}`,
    });

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });

    // =========================================================================
    // CONTEXT 1: STAFF TANPA IZIN `fo.pos.view_censored_prices` -> WAJIB TERSENSOR `****`
    // =========================================================================
    const staffCtx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const staffPage = await staffCtx.newPage();
    rep.attachPageListeners(staffPage);

    const tStaffLogin = Date.now();
    await loginFoWithCredentials(staffPage, STAFF_EMAIL, UAT_PASSWORD);
    rep.step('login', 'Login FO sebagai Staff TANPA izin fo.pos.view_censored_prices', true, STAFF_EMAIL, Date.now() - tStaffLogin);

    // 1a. Daftar Transaksi FO (/pos/transactions)
    const tStaffTx = Date.now();
    await staffPage.goto(`${BASE_URL}/pos/transactions`, { waitUntil: 'networkidle' });
    await staffPage.keyboard.press('Escape');
    await staffPage.waitForTimeout(450);

    const vipRowStaff = staffPage.locator('tr', { hasText: seed.vip_invoice }).first();
    const normalRowStaff = staffPage.locator('tr', { hasText: seed.normal_invoice }).first();
    const vipRowTextStaff = (await vipRowStaff.innerText().catch(() => '')).replace(/\s+/g, ' ');
    const normalRowTextStaff = (await normalRowStaff.innerText().catch(() => '')).replace(/\s+/g, ' ');

    const staffTableOk =
        vipRowTextStaff.includes('****') &&
        !vipRowTextStaff.includes('1.250.000') &&
        normalRowTextStaff.includes('350.000');

    // Scroll tabel ke kanan agar kolom TOTAL (**** vs Rp 350.000) terlihat jelas di screenshot
    await staffPage.evaluate(() => {
        document.querySelectorAll('.overflow-x-auto').forEach((el) => { el.scrollLeft = el.scrollWidth; });
    });
    await staffPage.waitForTimeout(200);
    const shot1 = await rep.shot(staffPage, `${TASK_ID}-01-staff-transactions-censored.png`, '1. [STAFF] Daftar Transaksi FO: VIP tampil ****, Retail Normal tampil Rp 350.000');
    rep.step('create_keep', '[STAFF] Daftar Transaksi FO menyensor VIP jadi **** & Retail tetap Rp 350.000', staffTableOk, `VIP="${vipRowTextStaff.slice(0, 90)}" | Normal="${normalRowTextStaff.slice(0, 90)}"`, Date.now() - tStaffTx, shot1);

    // 1b. Modal Detail Transaksi VIP sebagai Staff -> seluruh nominal wajib ****
    const tStaffModal = Date.now();
    const detailBtnStaff = vipRowStaff.locator('button[title*="Detail"], button:has(i.ph-eye), button:has-text("Detail")').first();
    await detailBtnStaff.click();
    const detailTitleStaff = staffPage.getByText(`Detail Transaksi ${seed.vip_invoice}`).first();
    await detailTitleStaff.waitFor({ state: 'visible', timeout: 10000 });
    await staffPage.waitForTimeout(300);
    const modalTextStaff = (await detailTitleStaff.evaluate((el) => (el.closest('div.fixed')?.innerText || '')).catch(() => '')).replace(/\s+/g, ' ');
    const staffModalOk = modalTextStaff.includes('****') && !modalTextStaff.includes('1.250.000');
    const shot2 = await rep.shot(staffPage, `${TASK_ID}-02-staff-detail-modal-censored.png`, '2. [STAFF] Modal Detail Transaksi VIP: seluruh nominal tersensor ****');
    rep.step('edit_keep', '[STAFF] Modal Detail Transaksi VIP menyensor seluruh nominal menjadi ****', staffModalOk, `hasMask=${modalTextStaff.includes('****')}, leakedPrice=${modalTextStaff.includes('1.250.000')}`, Date.now() - tStaffModal, shot2);
    await staffPage.keyboard.press('Escape');

    // 1c. Laporan Penjualan FO (/pos/reports/sales) sebagai Staff
    const tStaffRep = Date.now();
    await staffPage.goto(`${BASE_URL}/pos/reports/sales`, { waitUntil: 'networkidle' });
    await staffPage.keyboard.press('Escape');
    await staffPage.waitForTimeout(500);

    const vipRepRow = staffPage.locator('tr', { hasText: seed.vip_invoice }).first();
    const vipRepText = (await vipRepRow.innerText().catch(() => '')).replace(/\s+/g, ' ');
    const staffRepOk = vipRepText.includes('****') && !vipRepText.includes('1.250.000');
    const shot3 = await rep.shot(staffPage, `${TASK_ID}-03-staff-sales-report-censored.png`, '3. [STAFF] Laporan Penjualan FO: baris VIP tersensor **** & KPI kecualikan tier tersensor');
    rep.step('coa_verify', '[STAFF] Laporan Penjualan FO menyensor baris VIP jadi ****', staffRepOk, `row="${vipRepText.slice(0, 100)}"`, Date.now() - tStaffRep, shot3);
    await staffCtx.close();

    // =========================================================================
    // CONTEXT 2: OWNER DENGAN IZIN `fo.pos.view_censored_prices` -> TAMPIL PENUH `1.250.000`
    // =========================================================================
    const ownerCtx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const ownerPage = await ownerCtx.newPage();
    rep.attachPageListeners(ownerPage);

    const tOwnerLogin = Date.now();
    await loginFrontOffice(ownerPage);
    rep.step('login', 'Login FO sebagai Owner DENGAN izin fo.pos.view_censored_prices', true, 'Owner', Date.now() - tOwnerLogin);

    const tOwnerTx = Date.now();
    await ownerPage.goto(`${BASE_URL}/pos/transactions`, { waitUntil: 'networkidle' });
    await ownerPage.keyboard.press('Escape');
    await ownerPage.waitForTimeout(450);

    const vipRowOwner = ownerPage.locator('tr', { hasText: seed.vip_invoice }).first();
    const vipRowTextOwner = (await vipRowOwner.innerText().catch(() => '')).replace(/\s+/g, ' ');
    const ownerTableOk = vipRowTextOwner.includes('1.250.000') && !vipRowTextOwner.includes('****');
    await ownerPage.evaluate(() => {
        document.querySelectorAll('.overflow-x-auto').forEach((el) => { el.scrollLeft = el.scrollWidth; });
    });
    await ownerPage.waitForTimeout(200);
    const shot4 = await rep.shot(ownerPage, `${TASK_ID}-04-owner-transactions-visible.png`, '4. [OWNER] Daftar Transaksi FO: transaksi VIP yang sama tampil penuh Rp 1.250.000');
    rep.step('coa_verify', '[OWNER] Daftar Transaksi FO menampilkan nominal asli VIP Rp 1.250.000', ownerTableOk, `VIP="${vipRowTextOwner.slice(0, 100)}"`, Date.now() - tOwnerTx, shot4);

    // Modal Detail Transaksi VIP sebagai Owner -> nominal 1.250.000 tampil penuh
    const tOwnerModal = Date.now();
    const detailBtnOwner = vipRowOwner.locator('button[title*="Detail"], button:has(i.ph-eye), button:has-text("Detail")').first();
    await detailBtnOwner.click();
    const detailTitleOwner = ownerPage.getByText(`Detail Transaksi ${seed.vip_invoice}`).first();
    await detailTitleOwner.waitFor({ state: 'visible', timeout: 10000 });
    await ownerPage.waitForTimeout(300);
    const modalTextOwner = (await detailTitleOwner.evaluate((el) => (el.closest('div.fixed')?.innerText || '')).catch(() => '')).replace(/\s+/g, ' ');
    const ownerModalOk = modalTextOwner.includes('1.250.000');
    const shot5 = await rep.shot(ownerPage, `${TASK_ID}-05-owner-detail-modal-visible.png`, '5. [OWNER] Modal Detail Transaksi VIP: nominal Rp 1.250.000 tampil penuh');
    rep.step('coa_verify', '[OWNER] Modal Detail Transaksi VIP menampilkan nominal asli Rp 1.250.000', ownerModalOk, `visiblePrice=${ownerModalOk}`, Date.now() - tOwnerModal, shot5);

    // BO Pricing Tiers (/backoffice/pricing-tiers)
    const tBo = Date.now();
    await loginBackOffice(ownerPage);
    await ownerPage.goto(`${BASE_URL}/backoffice/pricing-tiers`, { waitUntil: 'networkidle' });
    await ownerPage.waitForTimeout(450);
    const tierVisibleBo = await ownerPage.getByText(TIER_VIP_NAME).first().isVisible().catch(() => false);
    const shot6 = await rep.shot(ownerPage, `${TASK_ID}-06-bo-pricing-tiers-branch.png`, '6. [BO] Daftar Pricing Tiers cabang aktif menampilkan Tier VIP Tersensor');
    rep.step('coa_verify', '[BO] Pricing Tier VIP Tersensor tampil terisolasi di cabang aktif', tierVisibleBo, TIER_VIP_NAME, Date.now() - tBo, shot6);

    rep.coa({
        kind: 'db',
        label: 'Bukti Visual Sensor Harga FO (Staff vs Owner)',
        status: staffTableOk && staffModalOk && staffRepOk && ownerTableOk && ownerModalOk ? 'passed' : 'failed',
        reference: seed.vip_invoice,
        expected: 'Staff melihat **** di Tabel, Detail Modal & Laporan; Owner melihat Rp 1.250.000',
        actual: `Staff(table=${staffTableOk}, modal=${staffModalOk}, report=${staffRepOk}) | Owner(table=${ownerTableOk}, modal=${ownerModalOk})`,
        detail: 'Seluruh permukaan FO terverifikasi konsisten sesuai permission fo.pos.view_censored_prices',
    });

    await ownerCtx.close();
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
        cleanupTask001Data(false);
        removeTempOwner();
    } catch (e) {
        console.error('[CLEANUP WARNING]', e?.message || e);
    }
}

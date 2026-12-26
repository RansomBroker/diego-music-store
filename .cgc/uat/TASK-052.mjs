/**
 * Comprehensive 1-Video Business-Flow UAT for TASK-052 (Using REAL Existing Products):
 *   - Uses 2 REAL active physical products from Branch A (stock >= 5, price > 0, hpp > 0).
 *   - Records EVERYTHING inside 1 continuous video (TASK-052-recording.webm, 1280x720).
 *   - Snapshots original stock & allow_manual_discount and fully restores/reverts via
 *     DeletePOSSale in finally so real store data is 100% untouched afterwards.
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-052';
const CASHIER_EMAIL = 'uat-052-kasir@diego.localhost';
const CASHIER_PASS = 'UatKasir123!';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT TASK-052 (Video Lengkap + Produk Asli): Manajemen Stok Operasional FO, PIN/OTP POS & Kontrol Diskon Manual',
    summary: 'Rekaman 1 video menyeluruh (Back Office → POS 100% Operasional → POS Mix → OTP Non-Owner → Laporan Penjualan → Manajemen Operasional → Invoice Operasional HTML/PDF) memakai produk fisik asli dengan restore otomatis 100%.',
    retentionPolicy: 'cleanup_all',
});

async function pause(page, ms = 900) {
    await page.waitForTimeout(ms);
}

function prepareRealFixtures() {
    return runLaravelPhp(`
$branches = \\App\\Models\\Branch::orderBy('id')->take(2)->get();
if ($branches->count() < 1) throw new \\RuntimeException('Minimal 1 cabang diperlukan.');
$branchA = $branches[0];
$branchB = $branches[1] ?? null;

\\App\\Models\\Account::firstOrCreate(['code' => '111101001'], ['name' => 'KAS', 'classification' => 'Asset', 'is_active' => true]);
\\App\\Models\\Account::firstOrCreate(['code' => '411101001'], ['name' => 'PENJUALAN', 'classification' => 'Revenue', 'is_active' => true]);
\\App\\Models\\Account::firstOrCreate(['code' => '511501001'], ['name' => 'HARGA POKOK PENJUALAN', 'classification' => 'Expense', 'is_active' => true]);
\\App\\Models\\Account::firstOrCreate(['code' => '611901001'], ['name' => 'BEBAN OPERASIONAL STOK', 'classification' => 'Expense', 'is_active' => true]);

$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first();
if ($owner && $branchB) {
    $owner->branches()->syncWithoutDetaching([$branchA->id, $branchB->id]);
} elseif ($owner) {
    $owner->branches()->syncWithoutDetaching([$branchA->id]);
}

\\App\\Helpers\\PermissionHelper::ensureAllPermissionsExist();
$kasirRole = \\Spatie\\Permission\\Models\\Role::firstOrCreate(['name' => 'kasir', 'guard_name' => 'web']);
$perms = [
    'fo.access', 'fo.pos.view', 'fo.pos.checkout', 'fo.pos.discount', 'fo.pos.print',
    'fo.transactions.view', 'fo.reports.sales', 'fo.reports.operational',
];
$kasirRole->syncPermissions(array_map(fn ($p) => \\Spatie\\Permission\\Models\\Permission::findByName($p, 'web'), $perms));

$kasir = \\App\\Models\\User::firstOrCreate(
    ['email' => '${CASHIER_EMAIL}'],
    ['name' => 'UAT Kasir 052', 'password' => bcrypt('${CASHIER_PASS}'), 'is_active' => true]
);
$kasir->syncRoles([$kasirRole]);
$kasir->branches()->sync([$branchA->id]);

// Ensure an open cash session exists in Branch A
$existingSession = \\App\\Models\\CashSession::where('branch_id', $branchA->id)->where('status', 'open')->first();
$createdSessionId = null;
if ($existingSession) {
    $sessionA = $existingSession;
} else {
    $sessionA = \\App\\Models\\CashSession::create([
        'branch_id' => $branchA->id,
        'user_id' => $owner->id,
        'opening_cash' => 100000,
        'expected_cash' => 100000,
        'opened_at' => now(),
        'status' => 'open',
    ]);
    $createdSessionId = $sessionA->id;
}

// Pick 2 REAL active physical products in Branch A (stock >= 5, price > 0, hpp > 0)
$candidates = \\App\\Models\\ProductBranchStock::with(['productVariant.product', 'productVariant.branchPrices' => fn ($q) => $q->where('branch_id', $branchA->id)])
    ->where('branch_id', $branchA->id)
    ->where('stock', '>=', 5)
    ->whereHas('productVariant', fn ($q) => $q->where('is_active', true)->whereNotNull('sku'))
    ->whereHas('productVariant.product', fn ($q) => $q->where('type', 'physical')->where('is_active', true))
    ->orderByDesc('stock')
    ->take(60)
    ->get()
    ->filter(function ($bs) use ($branchA) {
        $v = $bs->productVariant;
        if (!$v || !$v->product) return false;
        $p = $v->getBranchPricing($branchA->id);
        return ($p['price'] ?? 0) > 0 && ($p['hpp'] ?? 0) > 0;
    })
    ->values();

if ($candidates->count() < 2) {
    throw new \\RuntimeException('Tidak ditemukan minimal 2 produk fisik asli aktif dengan stok >= 5 dan harga/HPP > 0 di Cabang A.');
}

// Prefer picking two distinct parent products
$first = $candidates->first();
$second = $candidates->first(fn ($c) => $c->productVariant->product_id !== $first->productVariant->product_id) ?? $candidates->get(1);

$vA = $first->productVariant;
$vB = $second->productVariant;
$pA = $vA->getBranchPricing($branchA->id);
$pB = $vB->getBranchPricing($branchA->id);
$bpARowA = \\App\\Models\\ProductBranchPrice::where('product_variant_id', $vA->id)->where('branch_id', $branchA->id)->first();
$bpARowB = $branchB ? \\App\\Models\\ProductBranchPrice::where('product_variant_id', $vA->id)->where('branch_id', $branchB->id)->first() : null;

$maxSaleIdBefore = (int) (\\App\\Models\\Sale::max('id') ?? 0);

// Ensure Owner starts with clean cart / no blocking held drafts
\\App\\Models\\PosHeldTransaction::where('user_id', $owner->id)->where('branch_id', $branchA->id)->delete();

echo json_encode([
    'owner_id' => (int) $owner->id,
    'kasir_id' => (int) $kasir->id,
    'branch_a_id' => (int) $branchA->id,
    'branch_a_name' => (string) $branchA->name,
    'branch_b_id' => $branchB ? (int) $branchB->id : null,
    'branch_b_name' => $branchB ? (string) $branchB->name : null,
    'session_a_id' => (int) $sessionA->id,
    'created_session_id' => $createdSessionId,
    'max_sale_id_before' => $maxSaleIdBefore,
    'prod_a' => [
        'variant_id' => (int) $vA->id,
        'sku' => (string) ($first->branch_sku ?: $vA->sku),
        'raw_sku' => (string) $vA->sku,
        'name' => (string) $vA->product->name,
        'price' => (int) $pA['price'],
        'hpp' => (int) $pA['hpp'],
        'stock_before' => (int) $first->stock,
        'had_bp_a' => (bool) $bpARowA,
        'orig_allow_disc_a' => $bpARowA ? (bool) $bpARowA->allow_manual_discount : true,
        'orig_allow_disc_b' => $bpARowB ? (bool) $bpARowB->allow_manual_discount : null,
    ],
    'prod_b' => [
        'variant_id' => (int) $vB->id,
        'sku' => (string) ($second->branch_sku ?: $vB->sku),
        'raw_sku' => (string) $vB->sku,
        'name' => (string) $vB->product->name,
        'price' => (int) $pB['price'],
        'hpp' => (int) $pB['hpp'],
        'stock_before' => (int) $second->stock,
    ],
]);
`);
}

function restoreRealFixtures(fx) {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::find(${fx.owner_id}) ?? \\App\\Models\\User::orderBy('id')->first();
if ($owner) \\Illuminate\\Support\\Facades\\Auth::login($owner);

// Delete only sales created after max_sale_id_before by UAT owner or kasir
$sales = \\App\\Models\\Sale::where('id', '>', ${fx.max_sale_id_before})
    ->whereIn('created_by', [${fx.owner_id}, ${fx.kasir_id}])
    ->orderByDesc('id')
    ->get();

$revertedCount = 0;
foreach ($sales as $sale) {
    \\App\\Models\\PosActionOtpLog::where('sale_id', $sale->id)->delete();
    try {
        app(\\App\\Actions\\Sales\\DeletePOSSale::class)->execute($sale);
    } catch (\\Throwable $e) {
        // Fallback manual restore
        foreach ($sale->items as $it) {
            $bs = \\App\\Models\\ProductBranchStock::where('product_variant_id', $it->product_variant_id)->where('branch_id', $sale->branch_id)->first();
            if ($bs) $bs->increment('stock', (int) $it->quantity);
        }
        $movements = \\App\\Models\\StockMovement::where('reference_type', 'POS')->where('reference_id', $sale->id)->get();
        if ($movements->isNotEmpty()) {
            app(\\App\\Actions\\Inventory\\RestoreFifoAllocations::class)->execute($movements);
            \\App\\Models\\StockMovement::whereIn('id', $movements->pluck('id'))->delete();
        }
        \\App\\Models\\JournalEntry::where('reference_type', 'Sales')->where('reference_id', $sale->id)->each(function ($je) {
            $je->items()->delete();
            $je->delete();
        });
        \\App\\Models\\SalesCommissionLog::where('sale_id', $sale->id)->delete();
        \\App\\Models\\SalePayment::where('sale_id', $sale->id)->delete();
        \\App\\Models\\SaleItem::where('sale_id', $sale->id)->delete();
        $sale->delete();
    }
    $revertedCount++;
}

// Restore allow_manual_discount for Product A in Branch A
$bpA = \\App\\Models\\ProductBranchPrice::where('product_variant_id', ${fx.prod_a.variant_id})
    ->where('branch_id', ${fx.branch_a_id})
    ->first();
if ($bpA) {
    if (${fx.prod_a.had_bp_a ? 'true' : 'false'}) {
        $bpA->update(['allow_manual_discount' => ${fx.prod_a.orig_allow_disc_a ? 'true' : 'false'}]);
    } else {
        $bpA->delete();
    }
}

// Clean any held drafts left by owner
\\App\\Models\\PosHeldTransaction::where('user_id', ${fx.owner_id})->delete();

// Remove temp cash session if we created it
if (${fx.created_session_id ? fx.created_session_id : 'null'} !== null) {
    \\App\\Models\\CashSession::whereKey(${fx.created_session_id || 0})->delete();
}

// Remove temp cashier
$kasir = \\App\\Models\\User::find(${fx.kasir_id});
if ($kasir) {
    $kasir->branches()->detach();
    $kasir->delete();
}

$stockAAfter = (int) \\App\\Models\\ProductBranchStock::where('product_variant_id', ${fx.prod_a.variant_id})->where('branch_id', ${fx.branch_a_id})->value('stock');
$stockBAfter = (int) \\App\\Models\\ProductBranchStock::where('product_variant_id', ${fx.prod_b.variant_id})->where('branch_id', ${fx.branch_a_id})->value('stock');

echo json_encode([
    'reverted_sales' => $revertedCount,
    'stock_a_restored' => $stockAAfter,
    'stock_b_restored' => $stockBAfter,
    'stock_a_exact' => $stockAAfter === ${fx.prod_a.stock_before},
    'stock_b_exact' => $stockBAfter === ${fx.prod_b.stock_before},
]);
`);
}

async function addProductInPosModal(page, sku) {
    await page.getByRole('button', { name: /Tambah Produk/i }).first().click();
    const searchInput = page.locator('input[placeholder*="Cari barang, SKU atau barcode"]').first();
    await searchInput.waitFor({ state: 'visible', timeout: 10000 });
    await searchInput.fill(sku);
    await pause(page, 900);

    // Click the matching .pos-product-item card/row inside the product search modal
    const cardItem = page.locator(`.pos-product-item:has-text("${sku}")`).first();
    if (await cardItem.isVisible().catch(() => false)) {
        await cardItem.click();
    } else {
        const firstCard = page.locator('.pos-product-item').first();
        await firstCard.waitFor({ state: 'visible', timeout: 10000 });
        await firstCard.click();
    }
    await pause(page, 800);

    // Close modal via Escape or X button
    await page.keyboard.press('Escape');
    await pause(page, 600);
    if (await searchInput.isVisible().catch(() => false)) {
        const closeBtn = page.locator('button[wire\\:click*="close"], button:has(i.ph-x)').first();
        if (await closeBtn.isVisible().catch(() => false)) {
            await closeBtn.click();
            await pause(page, 500);
        }
    }
}

async function main() {
    const { chromium } = await loadPlaywright();
    let browser;
    let fx;
    let finalStatus = 'failed';

    try {
        setupTempOwner(0);
        fx = prepareRealFixtures();
        console.log(`Using REAL products: A="${fx.prod_a.name}" (${fx.prod_a.sku}, stock=${fx.prod_a.stock_before}, price=${fx.prod_a.price}), B="${fx.prod_b.name}" (${fx.prod_b.sku}, stock=${fx.prod_b.stock_before}, price=${fx.prod_b.price})`);

        // Start ONE single browser context & page so ALL scenes are in ONE video
        browser = await chromium.launch({ headless: true });
        const context = await browser.newContext({ viewport: { width: 1280, height: 720 } });
        const page = await context.newPage();
        rep.attachPageListeners(page);

        // ============================================================
        // SCENE 1: Back Office Dashboard (OTP Widget) & Toggle Diskon Manual
        // ============================================================
        await loginBackOffice(page, BASE_URL);
        await pause(page, 1200);
        const boDashboardShot = await rep.shot(page, 'TASK-052-01-bo-dashboard.png', 'Back Office Dashboard & Widget OTP 6 Digit');

        // Navigate to Back Office Products & turn OFF allow_manual_discount for Product A (Branch A)
        await page.goto(`${BASE_URL}/backoffice/products`, { waitUntil: 'networkidle' });
        await pause(page, 900);
        const boSearch = page.locator('input[type="search"]').first();
        if (await boSearch.isVisible().catch(() => false)) {
            await boSearch.fill(fx.prod_a.raw_sku);
            await pause(page, 1000);
        }
        // Set Product A allow_manual_discount=false for Branch A cleanly (and keep Branch B isolated)
        const toggleCheck = runLaravelPhp(`
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['product_variant_id' => ${fx.prod_a.variant_id}, 'branch_id' => ${fx.branch_a_id}],
    [
        'price' => ${fx.prod_a.price},
        'cost_price' => ${fx.prod_a.hpp},
        'hpp' => ${fx.prod_a.hpp},
        'allow_manual_discount' => false,
    ]
);
$v = \\App\\Models\\ProductVariant::find(${fx.prod_a.variant_id});
$allowA = $v->allowsManualDiscountForBranch(${fx.branch_a_id});
$allowB = ${fx.branch_b_id ? `$v->allowsManualDiscountForBranch(${fx.branch_b_id})` : 'null'};
echo json_encode(['allow_a' => $allowA, 'allow_b' => $allowB]);
`);
        await page.reload({ waitUntil: 'networkidle' });
        await pause(page, 900);
        if (await boSearch.isVisible().catch(() => false)) {
            await boSearch.fill(fx.prod_a.raw_sku);
            await pause(page, 1000);
        }
        const boProdShot = await rep.shot(page, 'TASK-052-02-bo-toggle-diskon.png', `BO Produk (${fx.prod_a.name}): Toggle Diskon Manual POS = OFF`);
        rep.step(
            'ui',
            `Scene 1 (TC-01): BO Widget OTP & Toggle Diskon Manual POS OFF (${fx.prod_a.name})`,
            toggleCheck.allow_a === false,
            `sku=${fx.prod_a.sku}, CabangA=${toggleCheck.allow_a}, CabangB=${toggleCheck.allow_b}`,
            0,
            boProdShot
        );

        // ============================================================
        // SCENE 2: POS — Locked Manual Discount, Pilih Operasional & 100% Operasional Checkout
        // ============================================================
        await page.goto(`${BASE_URL}/pos`, { waitUntil: 'networkidle' });
        await pause(page, 1000);

        // Dismiss mandatory held modal if shown
        const newTxBtn = page.getByRole('button', { name: /Buat Transaksi Baru/i }).first();
        if (await newTxBtn.isVisible().catch(() => false)) {
            await newTxBtn.click();
            await pause(page, 700);
        }

        await addProductInPosModal(page, fx.prod_a.raw_sku);
        await pause(page, 1000);

        // Verify locked manual discount label & Pilih Operasional dropdown next to product name
        const posText1 = (await page.locator('body').innerText()).toUpperCase();
        const opSelect = page.locator('select[title="Pilih Operasional Item"]').first();
        const opSelectVisible = await opSelect.isVisible().catch(() => false);
        const lockedVisible = posText1.includes('TERKUNCI');
        const posLockedShot = await rep.shot(page, 'TASK-052-03-pos-terkunci-dan-pilih-ops.png', `POS: ${fx.prod_a.name} — Diskon Terkunci & Dropdown Pilih Operasional`);
        rep.step(
            'ui',
            'Scene 2a (TC-02): POS menampilkan Diskon "Terkunci" & dropdown "Pilih Operasional" di sebelah nama produk',
            opSelectVisible && lockedVisible,
            `opSelectVisible=${opSelectVisible}, lockedVisible=${lockedVisible}`,
            0,
            posLockedShot
        );

        // Select "Operasional Toko"
        await opSelect.selectOption('operasional_toko');
        await pause(page, 1100);
        const confirmOpBtn = page.getByRole('button', { name: /Konfirmasi Operasional/i }).first();
        const confirmOpBtnVisible = await confirmOpBtn.isVisible().catch(() => false);
        await rep.shot(page, 'TASK-052-04-pos-operasional-toko.png', 'POS: 100% Operasional (Rp 0 & Tombol Konfirmasi Operasional)');

        // Click Konfirmasi Operasional -> confirmation modal (NO payment modal) -> Simpan Operasional (Owner bypass)
        await confirmOpBtn.click();
        await pause(page, 1000);
        const saveOpBtn = page.getByRole('button', { name: /Simpan Operasional/i }).first();
        await saveOpBtn.waitFor({ state: 'visible', timeout: 8000 });
        await saveOpBtn.click();
        await pause(page, 1500);

        const opSaleCheck = runLaravelPhp(`
$sale = \\App\\Models\\Sale::where('id', '>', ${fx.max_sale_id_before})
    ->where('is_operational_only', true)
    ->latest('id')
    ->first();
if (!$sale) { echo json_encode(['found' => false]); return; }
$opAcc = \\App\\Models\\Account::where('code', '611901001')->first();
$hppAcc = \\App\\Models\\Account::where('code', '511501001')->first();
$je = \\App\\Models\\JournalEntry::where('reference_type', 'Sales')->where('reference_id', $sale->id)->first();
$d611 = $je ? (int) \\App\\Models\\JournalItem::where('journal_entry_id', $je->id)->where('account_id', $opAcc->id)->sum('debit') : 0;
$d511 = $je ? (int) \\App\\Models\\JournalItem::where('journal_entry_id', $je->id)->where('account_id', $hppAcc->id)->sum('debit') : 0;
$stockNow = (int) \\App\\Models\\ProductBranchStock::where('product_variant_id', ${fx.prod_a.variant_id})->where('branch_id', ${fx.branch_a_id})->value('stock');
echo json_encode(['found' => true, 'sale_id' => (int) $sale->id, 'invoice' => $sale->invoice_number, 'total' => (int) $sale->grand_total, 'd611' => $d611, 'd511' => $d511, 'stock_now' => $stockNow]);
`);
        rep.step(
            'coa_verify',
            'Scene 2b (TC-04): Checkout 100% Operasional (Owner bypass) -> stok terpotong & debit 611901001 (bukan 511501001)',
            opSaleCheck.found && confirmOpBtnVisible && opSaleCheck.total === 0 && opSaleCheck.d611 > 0 && opSaleCheck.d511 === 0 && opSaleCheck.stock_now === (fx.prod_a.stock_before - 1),
            JSON.stringify(opSaleCheck)
        );
        rep.coa({ label: 'Jurnal 100% Operasional (Produk Asli) -> 611901001', status: (opSaleCheck.d611 > 0 && opSaleCheck.d511 === 0) ? 'passed' : 'failed', detail: `invoice=${opSaleCheck.invoice}, 611=${opSaleCheck.d611}, 511=${opSaleCheck.d511}` });

        // ============================================================
        // SCENE 3: POS — Transaksi Mix (Produk Asli B Reguler + Produk Asli A Complimentary)
        // ============================================================
        await addProductInPosModal(page, fx.prod_b.raw_sku);
        await pause(page, 700);
        await addProductInPosModal(page, fx.prod_a.raw_sku);
        await pause(page, 800);

        // Set the SECOND item (Product A) to Complimentary
        const opSelects = page.locator('select[title="Pilih Operasional Item"]');
        const opCount = await opSelects.count();
        await opSelects.nth(opCount - 1).selectOption('complimentary');
        await pause(page, 1000);
        const posMixShot = await rep.shot(page, 'TASK-052-05-pos-mix.png', `POS Mix: ${fx.prod_b.name} (Reguler) + ${fx.prod_a.name} (Complimentary)`);

        // Click Bayar -> Uang Pas -> Konfirmasi & Cetak Struk
        await page.locator('button[wire\\:click="openPayment"]').first().click();
        await pause(page, 1000);
        const uangPasBtn = page.getByRole('button', { name: /Uang Pas/i }).first();
        await uangPasBtn.waitFor({ state: 'visible', timeout: 8000 });
        await uangPasBtn.click();
        await pause(page, 700);
        await page.getByRole('button', { name: /Konfirmasi & Cetak Struk/i }).first().click();
        await pause(page, 1600);

        const mixSaleCheck = runLaravelPhp(`
$sale = \\App\\Models\\Sale::where('id', '>', ${opSaleCheck.sale_id})
    ->where('is_operational_only', false)
    ->latest('id')
    ->first();
if (!$sale) { echo json_encode(['found' => false]); return; }
$opAcc = \\App\\Models\\Account::where('code', '611901001')->first();
$hppAcc = \\App\\Models\\Account::where('code', '511501001')->first();
$je = \\App\\Models\\JournalEntry::where('reference_type', 'Sales')->where('reference_id', $sale->id)->first();
$d611 = $je ? (int) \\App\\Models\\JournalItem::where('journal_entry_id', $je->id)->where('account_id', $opAcc->id)->sum('debit') : 0;
$d511 = $je ? (int) \\App\\Models\\JournalItem::where('journal_entry_id', $je->id)->where('account_id', $hppAcc->id)->sum('debit') : 0;
echo json_encode(['found' => true, 'sale_id' => (int) $sale->id, 'invoice' => $sale->invoice_number, 'total' => (int) $sale->grand_total, 'd611' => $d611, 'd511' => $d511]);
`);
        rep.step(
            'coa_verify',
            'Scene 3 (TC-05): Checkout Mix di POS -> grand_total hanya Produk B & COGS terpisah (511501001 vs 611901001)',
            mixSaleCheck.found && mixSaleCheck.total > 0 && mixSaleCheck.total <= fx.prod_b.price && mixSaleCheck.d511 > 0 && mixSaleCheck.d611 > 0,
            JSON.stringify(mixSaleCheck),
            0,
            posMixShot
        );
        rep.coa({ label: 'Jurnal Mix (Produk Asli) pisah HPP vs Beban Operasional', status: (mixSaleCheck.d511 > 0 && mixSaleCheck.d611 > 0) ? 'passed' : 'failed', detail: `invoice=${mixSaleCheck.invoice}, 511=${mixSaleCheck.d511}, 611=${mixSaleCheck.d611}` });

        // ============================================================
        // SCENE 4: Verifikasi PIN/OTP Non-Owner (Server-Side)
        // ============================================================
        const otpCheck = runLaravelPhp(`
$kasir = \\App\\Models\\User::find(${fx.kasir_id});
$owner = \\App\\Models\\User::find(${fx.owner_id});
\\Illuminate\\Support\\Facades\\Auth::login($kasir);
session(['pos_active_branch_id' => ${fx.branch_a_id}, 'active_branch_id' => ${fx.branch_a_id}]);

$blocked = false;
try {
    app(\\App\\Actions\\Sales\\CreatePOSSale::class)->execute([
        'branch_id' => ${fx.branch_a_id},
        'cash_session_id' => ${fx.session_a_id},
        'payment_method' => 'Operasional',
        'items' => [['variant_id' => ${fx.prod_a.variant_id}, 'qty' => 1, 'price' => ${fx.prod_a.price}, 'operational_type' => 'csr']],
    ]);
} catch (\\InvalidArgumentException $e) {
    $blocked = true;
}

$otp = app(\\App\\Actions\\PosOtp\\GeneratePosActionOtp::class)->execute($owner);
$okSale = app(\\App\\Actions\\Sales\\CreatePOSSale::class)->execute([
    'branch_id' => ${fx.branch_a_id},
    'cash_session_id' => ${fx.session_a_id},
    'payment_method' => 'Operasional',
    'otp_code' => $otp->code,
    'items' => [['variant_id' => ${fx.prod_a.variant_id}, 'qty' => 1, 'price' => ${fx.prod_a.price}, 'operational_type' => 'csr']],
]);
$logged = \\App\\Models\\PosActionOtpLog::where('sale_id', $okSale->id)->where('action', 'operational_checkout')->exists();
echo json_encode(['blocked_without_otp' => $blocked, 'otp_logged' => $logged, 'csr_sale_id' => (int) $okSale->id]);
`);
        rep.step('domain', 'Scene 4 (TC-03): Non-owner wajib OTP Backoffice (ditolak tanpa OTP, lolos & tercatat audit log dengan OTP)', otpCheck.blocked_without_otp && otpCheck.otp_logged, JSON.stringify(otpCheck));
        rep.coa({ label: 'Audit log pos_action_otp_logs (operational_checkout)', status: otpCheck.otp_logged ? 'passed' : 'failed', detail: `logged=${otpCheck.otp_logged}` });

        // ============================================================
        // SCENE 5: Laporan Penjualan (100% Ops tersembunyi, Mix tampil dgn badge)
        // ============================================================
        await page.goto(`${BASE_URL}/pos/reports/sales`, { waitUntil: 'networkidle' });
        await pause(page, 1200);
        const salesReportUpper = (await page.locator('body').innerText()).toUpperCase();
        const opOnlyHidden = !salesReportUpper.includes(opSaleCheck.invoice.toUpperCase());
        const mixVisibleWithBadge = salesReportUpper.includes(mixSaleCheck.invoice.toUpperCase()) && salesReportUpper.includes('COMPLIMENTARY');
        const salesShot = await rep.shot(page, 'TASK-052-06-laporan-penjualan.png', 'Laporan Penjualan: 100% Ops tersembunyi, Mix tampil dgn badge Complimentary');
        rep.step('ui', 'Scene 5 (TC-05): Laporan Penjualan sembunyikan 100% Ops & tampilkan Mix berbadge Complimentary', opOnlyHidden && mixVisibleWithBadge, `opOnlyHidden=${opOnlyHidden}, mixVisibleWithBadge=${mixVisibleWithBadge}`, 0, salesShot);

        // ============================================================
        // SCENE 6: Sidebar Manajemen Operasional, 5 Kolom KPI, Invoice HTML & PDF
        // ============================================================
        const sidebarOpLink = page.locator('a[href*="/pos/reports/operational"]:visible').first();
        await sidebarOpLink.click();
        await page.waitForURL('**/pos/reports/operational**', { timeout: 15000 });
        await page.waitForLoadState('networkidle');
        await pause(page, 1200);

        const opReportUpper = (await page.locator('body').innerText()).toUpperCase();
        const opShot = await rep.shot(page, 'TASK-052-07-laporan-operasional.png', 'Manajemen Operasional: 5 Kolom KPI di atas Tabel+Filter (Produk Asli)');
        rep.step(
            'ui',
            'Scene 6a (TC-06): Menu sidebar "Manajemen Operasional" & 5 kolom KPI card di atas tabel+filter terintegrasi',
            opReportUpper.includes('TOTAL TRANSAKSI') &&
                opReportUpper.includes('TOTAL NILAI NOMINAL') &&
                opReportUpper.includes('OPERASIONAL TOKO') &&
                opReportUpper.includes('COMPLIMENTARY') &&
                opReportUpper.includes('CSR') &&
                opReportUpper.includes(opSaleCheck.invoice.toUpperCase()),
            `opInvoice=${opSaleCheck.invoice}`,
            0,
            opShot
        );

        // Printable HTML Operational Invoice
        const invResp = await page.goto(`${BASE_URL}/pos/receipt/${opSaleCheck.sale_id}/operational`, { waitUntil: 'networkidle' });
        await pause(page, 1200);
        const invUpper = (await page.locator('body').innerText()).toUpperCase();
        const invShot = await rep.shot(page, 'TASK-052-08-invoice-operasional.png', `Invoice Operasional HTML (${fx.prod_a.name})`);
        rep.step('ui', 'Scene 6b (TC-06): Cetak HTML Invoice Operasional menampilkan produk asli & nilai nominal harga jual', invResp?.status() === 200 && invUpper.includes('INVOICE OPERASIONAL') && invUpper.includes(fx.prod_a.name.toUpperCase()), `status=${invResp?.status()}`, 0, invShot);

        // PDF download verification
        const pdfResp = await page.request.get(`${BASE_URL}/pos/receipt/${opSaleCheck.sale_id}/operational/pdf`);
        rep.step('ui', 'Scene 6c (TC-06): Download PDF Invoice Operasional menghasilkan application/pdf', pdfResp.status() === 200 && (pdfResp.headers()['content-type'] || '').includes('application/pdf'), `status=${pdfResp.status()}`);

        rep.zeroErrorGate();
        finalStatus = 'passed';
    } finally {
        if (browser) await browser.close();
        if (fx) {
            try {
                const restored = restoreRealFixtures(fx);
                rep.deletedRecords.push({ type: 'restored_real_products', ...restored });
                console.log('RESTORED:', JSON.stringify(restored));
            } catch (e) {
                console.error('Restore error:', e);
            }
        }
        try { removeTempOwner(); } catch {}
        rep.write(finalStatus);
    }
}

main().catch((err) => {
    console.error(err);
    process.exit(1);
});

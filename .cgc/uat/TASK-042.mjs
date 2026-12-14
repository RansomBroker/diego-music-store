/**
 * Business-Flow UAT for TASK-042:
 *   Service POS Workflow (Sekali Datang vs Service Inap + Service Ticket QR + Service Management + Terbitkan Struk)
 *
 * Inter-action pacing: slowMo = 850ms + deliberate 850-1200ms pauses for clear video review (0.75 - 1.5s).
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-042';
const TAG = '[UAT-042]';
const ACTION_PAUSE_MS = 950;

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT End-to-End Service POS Workflow (Sekali Datang vs Service Inap, QR Tiket, Katalog Cabang, Terbitkan Struk)',
    summary: '5 Kasus Bisnis + Edge Case: non-service & teknisi sekali datang (no QR), validasi modal & multi-jasa 1 tiket QR tanpa harga, isolasi katalog & teknisi 2 cabang di Service Management, Terbitkan Struk & settlement stok/status, serta guard tiket lunas.',
    retentionPolicy: 'cleanup_all',
});

async function pause(page, ms = ACTION_PAUSE_MS) {
    await page.waitForTimeout(ms);
}

function cleanupUat042(seedInfo = null) {
    const branchSessionId = seedInfo?.created_cash_session_id ? Number(seedInfo.created_cash_session_id) : 0;
    const createdBranchBId = seedInfo?.created_branch_b_id ? Number(seedInfo.created_branch_b_id) : 0;
    return runLaravelPhp(`
$tag = ${JSON.stringify(TAG)};
$createdSessionId = ${branchSessionId};
$createdBranchBId = ${createdBranchBId};

$orders = \\App\\Models\\ServiceOrder::where('device_name', 'like', "%{$tag}%")
    ->orWhere('customer_name', 'like', "%{$tag}%")
    ->get();

$saleIdsToClean = $orders->pluck('sale_id')->filter()->values()->all();

$uatVariantIds = \\App\\Models\\ProductVariant::where('sku', 'like', 'UAT042-%')->pluck('id')->all();
if (!empty($uatVariantIds)) {
    $saleIdsFromItems = \\App\\Models\\SaleItem::whereIn('product_variant_id', $uatVariantIds)->pluck('sale_id')->unique()->all();
    $saleIdsToClean = array_values(array_unique(array_merge($saleIdsToClean, $saleIdsFromItems)));
}

foreach ($orders as $so) {
    $so->update(['sale_id' => null]);
    \\App\\Models\\ServiceOrderItem::where('service_order_id', $so->id)->delete();
    $so->delete();
}

foreach ($saleIdsToClean as $sid) {
    $sale = \\App\\Models\\Sale::find($sid);
    if (!$sale) continue;
    \\App\\Models\\JournalEntry::where('reference_type', 'Sale')->where('reference_id', $sale->id)->each(function ($je) {
        $je->items()->delete();
        $je->delete();
    });
    \\App\\Models\\SalePayment::where('sale_id', $sale->id)->delete();
    \\App\\Models\\SaleItem::where('sale_id', $sale->id)->delete();
    \\App\\Models\\StockMovement::where('reference_type', 'Sale')->where('reference_id', $sale->id)->delete();
    if (method_exists($sale, 'forceDelete')) {
        $sale->forceDelete();
    } else {
        $sale->delete();
    }
}

$variants = \\App\\Models\\ProductVariant::where('sku', 'like', 'UAT042-%')->get();
foreach ($variants as $v) {
    $prod = $v->product;
    \\App\\Models\\StockMovement::where('product_variant_id', $v->id)->delete();
    \\App\\Models\\ProductBranchStock::where('product_variant_id', $v->id)->delete();
    \\App\\Models\\ProductBranchPrice::where('product_variant_id', $v->id)->delete();
    $v->delete();
    if ($prod && $prod->variants()->count() === 0) {
        $prod->delete();
    }
}

\\App\\Models\\Product::where('name', 'like', "%{$tag}%")->each(function ($p) {
    $p->variants()->each(fn ($v) => $v->delete());
    $p->delete();
});

\\App\\Models\\Customer::where('name', 'like', "%{$tag}%")->delete();

\\App\\Models\\Employee::withTrashed()->where('name', 'like', "%{$tag}%")->each(function ($emp) {
    $emp->forceDelete();
});

\\App\\Models\\User::whereIn('email', ['uat042-tech-a@diego.localhost', 'uat042-tech-b@diego.localhost'])->each(function ($techUser) {
    \\App\\Models\\Employee::withTrashed()->where('user_id', $techUser->id)->forceDelete();
    if (method_exists($techUser, 'branches')) $techUser->branches()->detach();
    $techUser->delete();
});

$uatUser = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first();
if ($uatUser && class_exists(\\App\\Models\\PosHeldTransaction::class)) {
    \\App\\Models\\PosHeldTransaction::where('user_id', $uatUser->id)->delete();
}

if ($createdSessionId > 0) {
    $cs = \\App\\Models\\CashSession::find($createdSessionId);
    if ($cs) {
        \\App\\Models\\CashTransaction::where('cash_session_id', $cs->id)->delete();
        $cs->delete();
    }
}

if ($createdBranchBId > 0) {
    \\App\\Models\\Branch::where('id', $createdBranchBId)->delete();
}

echo json_encode(['cleaned' => true, 'sales_cleaned' => count($saleIdsToClean), 'orders_cleaned' => $orders->count()]);
`);
}

function seedUat042Data(branchAId, userId) {
    return runLaravelPhp(`
$tag = ${JSON.stringify(TAG)};
$branchA = \\App\\Models\\Branch::findOrFail(${Number(branchAId)});
$user = \\App\\Models\\User::findOrFail(${Number(userId)});
\\Illuminate\\Support\\Facades\\Auth::login($user);

$branchB = \\App\\Models\\Branch::where('id', '!=', $branchA->id)->orderBy('id')->first();
$createdBranchBId = 0;
if (!$branchB) {
    $branchB = \\App\\Models\\Branch::create([
        'name' => "{$tag} Cabang Test B",
        'code' => 'UATB',
        'store_name' => 'Diego Branch B',
        'phone' => '0822000042',
        'is_active' => true,
    ]);
    $createdBranchBId = $branchB->id;
}
$user->branches()->sync([$branchA->id, $branchB->id]);
\\App\\Models\\Employee::where('user_id', $user->id)->update(['branch_id' => $branchA->id, 'is_active' => true]);

// Clear held drafts for UAT user so Held modal doesn't interrupt POS
if (class_exists(\\App\\Models\\PosHeldTransaction::class)) {
    \\App\\Models\\PosHeldTransaction::where('user_id', $user->id)->where('branch_id', $branchA->id)->delete();
}

// Ensure essential payment method & COA accounts
\\App\\Models\\PaymentMethod::firstOrCreate(
    ['code' => 'cash'],
    ['name' => 'Tunai', 'is_active' => true]
);
\\App\\Models\\PricingTier::firstOrCreate(
    ['branch_id' => $branchA->id, 'name' => 'Umum / Retail'],
    ['price_follows_hpp' => false]
);
\\App\\Models\\SaleCategory::firstOrCreate(
    ['branch_id' => $branchA->id, 'name' => 'STORE'],
    ['code' => 'S', 'is_default' => true]
);

// Ensure open CashSession in Branch A
$existingSession = \\App\\Models\\CashSession::where('branch_id', $branchA->id)->where('status', 'open')->first();
$createdCashSessionId = 0;
if (!$existingSession) {
    $cs = \\App\\Models\\CashSession::create([
        'branch_id' => $branchA->id,
        'user_id' => $user->id,
        'starting_cash' => 250000,
        'status' => 'open',
        'opened_at' => now(),
    ]);
    $createdCashSessionId = $cs->id;
}

// Technicians as active Users + Employees isolated per branch (POS & Service Management query Users)
$techRole = \\Spatie\\Permission\\Models\\Role::where('name', 'cashier')->first();

$techUserA = \\App\\Models\\User::updateOrCreate(
    ['email' => 'uat042-tech-a@diego.localhost'],
    [
        'name' => "{$tag} Teknisi Cabang A",
        'password' => \\Illuminate\\Support\\Facades\\Hash::make('Secret123!'),
        'is_active' => true,
        'branch_id' => $branchA->id,
    ]
);
if ($techRole && method_exists($techUserA, 'syncRoles')) $techUserA->syncRoles([$techRole->name]);
$techUserA->branches()->sync([$branchA->id]);
\\App\\Models\\Employee::updateOrCreate(
    ['user_id' => $techUserA->id],
    [
        'branch_id' => $branchA->id,
        'nik' => 'UAT042-A',
        'name' => "{$tag} Teknisi Cabang A",
        'is_active' => true,
    ]
);

$techUserB = \\App\\Models\\User::updateOrCreate(
    ['email' => 'uat042-tech-b@diego.localhost'],
    [
        'name' => "{$tag} Teknisi Cabang B",
        'password' => \\Illuminate\\Support\\Facades\\Hash::make('Secret123!'),
        'is_active' => true,
        'branch_id' => $branchB->id,
    ]
);
if ($techRole && method_exists($techUserB, 'syncRoles')) $techUserB->syncRoles([$techRole->name]);
$techUserB->branches()->sync([$branchB->id]);
\\App\\Models\\Employee::updateOrCreate(
    ['user_id' => $techUserB->id],
    [
        'branch_id' => $branchB->id,
        'nik' => 'UAT042-B',
        'name' => "{$tag} Teknisi Cabang B",
        'is_active' => true,
    ]
);

// Customer
$customer = \\App\\Models\\Customer::create([
    'name' => "{$tag} Budi Service",
    'phone' => '081234500042',
]);

// Products & variants
$svc1 = \\App\\Models\\Product::create(['name' => "{$tag} Jasa Ganti Senar", 'type' => 'service', 'is_active' => true]);
$svc1Var = \\App\\Models\\ProductVariant::create([
    'product_id' => $svc1->id,
    'sku' => 'UAT042-SVC1',
    'name' => 'Standard',
    'price' => 50000,
    'is_active' => true,
]);
\\App\\Models\\ProductBranchStock::create([
    'product_variant_id' => $svc1Var->id,
    'branch_id' => $branchA->id,
    'stock' => 0,
]);
\\App\\Models\\ProductBranchPrice::create([
    'product_variant_id' => $svc1Var->id,
    'branch_id' => $branchA->id,
    'price' => 50000,
]);

$svc2 = \\App\\Models\\Product::create(['name' => "{$tag} Jasa Setup Neck", 'type' => 'service', 'is_active' => true]);
$svc2Var = \\App\\Models\\ProductVariant::create([
    'product_id' => $svc2->id,
    'sku' => 'UAT042-SVC2',
    'name' => 'Full',
    'price' => 150000,
    'is_active' => true,
]);
\\App\\Models\\ProductBranchStock::create([
    'product_variant_id' => $svc2Var->id,
    'branch_id' => $branchA->id,
    'stock' => 0,
]);
\\App\\Models\\ProductBranchPrice::create([
    'product_variant_id' => $svc2Var->id,
    'branch_id' => $branchA->id,
    'price' => 150000,
]);

$partA = \\App\\Models\\Product::create(['name' => "{$tag} Senar Elixir Cabang A", 'type' => 'physical', 'is_active' => true]);
$partAVar = \\App\\Models\\ProductVariant::create([
    'product_id' => $partA->id,
    'sku' => 'UAT042-PARTA',
    'name' => '0.10',
    'price' => 225000,
    'cost_price' => 150000,
    'hpp' => 150000,
    'is_active' => true,
]);
\\App\\Models\\ProductBranchStock::create([
    'product_variant_id' => $partAVar->id,
    'branch_id' => $branchA->id,
    'stock' => 10,
    'hpp' => 150000,
]);
\\App\\Models\\ProductBranchPrice::create([
    'product_variant_id' => $partAVar->id,
    'branch_id' => $branchA->id,
    'price' => 225000,
    'cost_price' => 150000,
    'hpp' => 150000,
]);

$partB = \\App\\Models\\Product::create(['name' => "{$tag} Pickup Eksklusif Cabang B", 'type' => 'physical', 'is_active' => true]);
$partBVar = \\App\\Models\\ProductVariant::create([
    'product_id' => $partB->id,
    'sku' => 'UAT042-PARTB',
    'name' => 'Humbucker',
    'price' => 450000,
    'cost_price' => 300000,
    'hpp' => 300000,
    'is_active' => true,
]);
\\App\\Models\\ProductBranchStock::create([
    'product_variant_id' => $partBVar->id,
    'branch_id' => $branchB->id,
    'stock' => 4,
    'hpp' => 300000,
]);
\\App\\Models\\ProductBranchPrice::create([
    'product_variant_id' => $partBVar->id,
    'branch_id' => $branchB->id,
    'price' => 450000,
    'cost_price' => 300000,
    'hpp' => 300000,
]);

echo json_encode([
    'branch_a_id' => $branchA->id,
    'branch_a_name' => $branchA->name,
    'branch_b_id' => $branchB->id,
    'created_branch_b_id' => $createdBranchBId,
    'created_cash_session_id' => $createdCashSessionId,
    'emp_a_id' => $techUserA->id,
    'emp_a_name' => $techUserA->name,
    'emp_b_name' => $techUserB->name,
    'customer_id' => $customer->id,
    'customer_name' => $customer->name,
    'svc1_var_id' => $svc1Var->id,
    'svc2_var_id' => $svc2Var->id,
    'part_a_var_id' => $partAVar->id,
    'part_b_var_id' => $partBVar->id,
]);
`);
}

async function addProductInPos(page, searchKeyword, expectedText) {
    const searchInput = page.locator('input[placeholder="Cari barang, SKU atau barcode..."]');
    const isModalAlreadyOpen = await searchInput.isVisible().catch(() => false);
    if (!isModalAlreadyOpen) {
        await page.locator('button:has-text("Tambah Produk")').first().click();
        await searchInput.waitFor({ state: 'visible', timeout: 8000 });
        await pause(page, 850);
    }

    await searchInput.fill(searchKeyword);
    const card = page.locator('.pos-product-item').filter({ hasText: expectedText }).first();
    await card.waitFor({ state: 'visible', timeout: 10000 });
    await pause(page, 850);
    await card.click();
    await pause(page, 900);

    const closeBtn = page.locator('button[title="Tutup (Esc)"]').first();
    if (await closeBtn.isVisible().catch(() => false)) {
        await closeBtn.click();
        await searchInput.waitFor({ state: 'hidden', timeout: 5000 }).catch(() => {});
        await pause(page, 800);
    }
}

async function payCashInPos(page) {
    const payBtn = page.locator('button:has-text("Bayar")').first();
    await payBtn.waitFor({ state: 'visible', timeout: 8000 });
    await payBtn.click();
    await pause(page, 1000);

    const confirmBtn = page.locator('button[wire\\:click="checkout(false)"]').first();
    await confirmBtn.waitFor({ state: 'visible', timeout: 8000 });
    await pause(page, 850);
    await confirmBtn.click();

    await confirmBtn.waitFor({ state: 'hidden', timeout: 15000 }).catch(() => {});
    await page.waitForLoadState('networkidle');
    await pause(page, 1100);
}

let browser;
let context;
let seedInfo = null;

try {
    const tSetup = Date.now();
    cleanupUat042(null);
    const owner = setupTempOwner(0);
    seedInfo = seedUat042Data(owner.branch_id, owner.user_id);

    rep.step(
        'setup',
        'Setup owner UAT, Open CashSession Cabang A, data service/sparepart/teknisi 2 cabang [UAT-042]',
        Boolean(seedInfo.svc1_var_id && seedInfo.emp_a_id && seedInfo.part_a_var_id),
        `Cabang A=${seedInfo.branch_a_name} (#${seedInfo.branch_a_id}), Cabang B=#${seedInfo.branch_b_id}`,
        Date.now() - tSetup
    );

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true, slowMo: 850 });
    context = await browser.newContext({ viewport: { width: 1280, height: 800 } });

    await context.addInitScript(() => {
        window.print = () => {};
        window.__openedUrls = [];
        window.open = (url) => {
            window.__openedUrls.push(String(url || ''));
            return null;
        };
        try {
            localStorage.setItem('diego_pos_direct_print_enabled', 'false');
        } catch (_) {}
    });

    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginFrontOffice(page, BASE_URL);
    await page.goto(`${BASE_URL}/pos`, { waitUntil: 'networkidle' });
    await pause(page, 950);
    rep.step('login', 'Login Front Office & buka halaman /pos berhasil', page.url().includes('/pos') && !page.url().includes('/pos/login'), page.url(), Date.now() - tLogin);

    // =========================================================================
    // CASE 1: Non-Service Edge Case + One-Off Service Paid at POS (No QR)
    // =========================================================================
    const tCase1 = Date.now();
    await addProductInPos(page, 'UAT042-PARTA', 'Senar Elixir Cabang A');

    const saveBtnCountPhysical = await page.locator('button:has-text("Simpan sebagai Service")').count();
    const techSelectCountPhysical = await page.locator('select[title="Teknisi (Opsional)"]').count();

    // Hapus item fisik agar lanjut uji item jasa murni
    await page.locator('button[title="Hapus item"]').first().click();
    await pause(page, 900);

    await addProductInPos(page, 'UAT042-SVC1', 'Jasa Ganti Senar');

    const cartText = await page.locator('body').innerText();
    const hasSkuColumn = cartText.includes('SKU') && cartText.includes('UAT042-SVC1');
    const optionBtnVisible = await page.locator('button:has-text("Option")').first().isVisible();
    const saveServiceVisible = await page.locator('button:has-text("Simpan sebagai Service")').first().isVisible();
    const techSelect = page.locator('select[title="Teknisi (Opsional)"]').first();
    await techSelect.waitFor({ state: 'visible', timeout: 8000 });

    const techOptionTexts = await techSelect.locator('option').allInnerTexts();
    const hasBranchATech = techOptionTexts.some((t) => t.includes(seedInfo.emp_a_name));
    const excludesBranchBTech = !techOptionTexts.some((t) => t.includes(seedInfo.emp_b_name));

    await techSelect.selectOption(String(seedInfo.emp_a_id));
    await pause(page, 950);

    await payCashInPos(page);

    const case1Db = runLaravelPhp(`
$sale = \\App\\Models\\Sale::whereHas('items', function ($q) {
    $q->where('product_variant_id', ${Number(seedInfo.svc1_var_id)});
})->latest('id')->first();
$soCount = \\App\\Models\\ServiceOrder::where('device_name', 'like', '%[UAT-042]%')->count();
$item = $sale ? $sale->items()->where('product_variant_id', ${Number(seedInfo.svc1_var_id)})->first() : null;
echo json_encode([
    'sale_id' => $sale?->id,
    'invoice_number' => $sale?->invoice_number,
    'technician_id' => $item?->technician_id,
    'so_count' => $soCount,
]);
`);

    rep.coa({
        label: 'Case 1 DB/COA: SaleItem.technician_id tersimpan & 0 ServiceOrder dibuat untuk jasa sekali datang',
        status: case1Db.sale_id && Number(case1Db.technician_id) === Number(seedInfo.emp_a_id) && Number(case1Db.so_count) === 0 ? 'passed' : 'failed',
        detail: JSON.stringify(case1Db),
    });

    await page.goto(`${BASE_URL}/pos/receipt/${case1Db.sale_id}`, { waitUntil: 'networkidle' });
    await pause(page, 1100);
    const receipt1Html = await page.content();
    const noQrOnOneOffReceipt = !receipt1Html.includes('api.qrserver.com') && !receipt1Html.includes('INFORMASI BARANG SERVICE');
    const shot1 = await rep.shot(page, `${TASK_ID}-01-oneoff-receipt.png`, 'Case 1: Struk Jasa Sekali Datang tanpa QR');

    rep.step(
        'case_1_oneoff',
        'Case 1: Non-service sembunyikan Save/Teknisi, jasa sekali datang tampil SKU/Option/Teknisi Cabang A & struk tanpa QR',
        saveBtnCountPhysical === 0 &&
            techSelectCountPhysical === 0 &&
            hasSkuColumn &&
            optionBtnVisible &&
            saveServiceVisible &&
            hasBranchATech &&
            excludesBranchBTech &&
            noQrOnOneOffReceipt,
        `invoice=${case1Db.invoice_number}, techId=${case1Db.technician_id}, noQR=${noQrOnOneOffReceipt}`,
        Date.now() - tCase1,
        shot1
    );

    // =========================================================================
    // CASE 2: Save Modal Validation Edge Case & Multi-Service Single Ticket (1 QR, No Price)
    // =========================================================================
    const tCase2 = Date.now();
    await page.goto(`${BASE_URL}/pos`, { waitUntil: 'networkidle' });
    await pause(page, 950);

    // Tambah 2 item jasa sekaligus ke cart
    await page.locator('button:has-text("Tambah Produk")').first().click();
    const searchModalInput = page.locator('input[placeholder="Cari barang, SKU atau barcode..."]');
    await searchModalInput.waitFor({ state: 'visible', timeout: 8000 });
    await pause(page, 850);

    await searchModalInput.fill('[UAT-042] Jasa');
    const svc1Card = page.locator('.pos-product-item').filter({ hasText: 'Jasa Ganti Senar' }).first();
    const svc2Card = page.locator('.pos-product-item').filter({ hasText: 'Jasa Setup Neck' }).first();
    await svc1Card.waitFor({ state: 'visible', timeout: 8000 });
    await pause(page, 850);
    await svc1Card.click();
    await pause(page, 900);
    await svc2Card.click();
    await pause(page, 900);
    await page.locator('button[title="Tutup (Esc)"]').first().click();
    await pause(page, 850);

    // Buka modal Simpan sebagai Service
    await page.locator('button:has-text("Simpan sebagai Service")').first().click();
    const submitTicketBtn = page.locator('button:has-text("Simpan & Cetak Tiket QR")').first();
    await submitTicketBtn.waitFor({ state: 'visible', timeout: 8000 });
    await pause(page, 900);

    // Edge case: Submit saat Nama Alat / Barang kosong -> modal tetap terbuka (validasi bekerja)
    await submitTicketBtn.click();
    await pause(page, 950);
    const modalStayedOpenOnValidation = await submitTicketBtn.isVisible();

    // Pilih pelanggan dari dropdown modal -> auto-fill nomor HP
    const custSearchInput = page.locator('input[wire\\:model\\.live\\.debounce\\.250ms="serviceCustomerSearch"]').first();
    await custSearchInput.click();
    await custSearchInput.fill('[UAT-042] Budi Service');
    const custOptionBtn = page.locator('button[wire\\:click*="selectServiceCustomer"]').filter({ hasText: '[UAT-042] Budi Service' }).first();
    await custOptionBtn.waitFor({ state: 'visible', timeout: 8000 });
    await pause(page, 850);
    await custOptionBtn.click();
    await pause(page, 900);

    const phoneVal = await page.locator('input[wire\\:model="serviceCustomerPhone"]').first().inputValue();
    const phoneAutoFilled = phoneVal.includes('081234500042');

    // Isi Nama Alat & Teknisi Manual (pakai combobox dropdown-searchable)
    const deviceInput = page.locator('input[wire\\:model="serviceDeviceName"]').first();
    await deviceInput.fill('Gitar Akustik Yamaha F310 [UAT-042]');
    const techSearchInput = page.locator('input[wire\\:model\\.live\\.debounce\\.250ms="serviceTechnicianSearch"]').first();
    await techSearchInput.click();
    await techSearchInput.fill('Teknisi Lepas Pak Joko');
    const customTechBtn = page.locator('button[wire\\:click="useCustomServiceTechnicianName"]').first();
    await customTechBtn.waitFor({ state: 'visible', timeout: 8000 });
    await pause(page, 850);
    await customTechBtn.click();
    await pause(page, 900);

    await submitTicketBtn.click();
    await submitTicketBtn.waitFor({ state: 'hidden', timeout: 15000 });
    await page.waitForLoadState('networkidle');
    await pause(page, 1000);

    const case2Db = runLaravelPhp(`
$orders = \\App\\Models\\ServiceOrder::with('items')
    ->where('device_name', 'Gitar Akustik Yamaha F310 [UAT-042]')
    ->get();
$so = $orders->first();
echo json_encode([
    'order_count' => $orders->count(),
    'id' => $so?->id,
    'ticket_code' => $so?->ticket_code,
    'sale_id' => $so?->sale_id,
    'items_count' => $so ? $so->items->count() : 0,
    'manual_tech' => $so?->technician_name,
]);
`);

    rep.coa({
        label: 'Case 2 DB: 2 item jasa di keranjang tersimpan menjadi tepat 1 ServiceOrder (sale_id=null, 2 item)',
        status: Number(case2Db.order_count) === 1 && case2Db.sale_id === null && Number(case2Db.items_count) === 2 ? 'passed' : 'failed',
        detail: JSON.stringify(case2Db),
    });

    await page.goto(`${BASE_URL}/pos/service-ticket/${case2Db.id}`, { waitUntil: 'networkidle' });
    await pause(page, 1200);
    const ticketText = await page.locator('body').innerText();
    const ticketHtml = await page.content();
    const qrCount = (ticketHtml.match(/api\.qrserver\.com/g) || []).length;
    const ticketHasInfo =
        ticketText.includes(case2Db.ticket_code) &&
        ticketText.includes('Gitar Akustik Yamaha F310 [UAT-042]') &&
        ticketText.includes('Teknisi Lepas Pak Joko') &&
        ticketText.includes('Jasa Ganti Senar') &&
        ticketText.includes('Jasa Setup Neck');
    const ticketHasNoPrice = !ticketText.includes('Rp ');
    const shot2 = await rep.shot(page, `${TASK_ID}-02-service-ticket-qr.png`, 'Case 2: Tiket Service QR (1 QR, 2 Jasa Tanpa Harga)');

    rep.step(
        'case_2_ticket_qr',
        'Case 2: Validasi modal device kosong, auto-fill HP pelanggan, 2 jasa jadi 1 tiket, 1 QR tanpa harga',
        modalStayedOpenOnValidation && phoneAutoFilled && ticketHasInfo && ticketHasNoPrice && qrCount === 1,
        `ticket=${case2Db.ticket_code}, qrCount=${qrCount}, noPrice=${ticketHasNoPrice}`,
        Date.now() - tCase2,
        shot2
    );

    // =========================================================================
    // CASE 3: Service Management Update (2-Branch Isolation, Add Part, Tracking)
    // =========================================================================
    const tCase3 = Date.now();
    await page.goto(`${BASE_URL}/pos/service-management`, { waitUntil: 'networkidle' });
    await pause(page, 1000);

    const smSearch = page.locator('input[placeholder="No. Tiket / Pelanggan / Unit..."]').first();
    await smSearch.fill(case2Db.ticket_code);
    await pause(page, 950);

    const row = page.locator('tr', { hasText: case2Db.ticket_code }).first();
    await row.waitFor({ state: 'visible', timeout: 8000 });
    await row.locator('button:has-text("Update")').first().click();

    const saveModalBtn = page.locator('button:has-text("Simpan Perubahan")').first();
    await saveModalBtn.waitFor({ state: 'visible', timeout: 8000 });
    await pause(page, 950);

    // Edge case 1: Combobox teknisi hanya menampilkan karyawan Cabang A
    const editTechSearchInput = page.locator('input[wire\\:model\\.live\\.debounce\\.250ms="editTechnicianSearch"]').first();
    await editTechSearchInput.fill('');
    await editTechSearchInput.click();
    await pause(page, 850);
    const editTechOpts = await page.locator('button[wire\\:click*="selectEditTechnician"]').allInnerTexts();
    const editHasBranchA = editTechOpts.some((t) => t.includes(seedInfo.emp_a_name));
    const editExcludesBranchB = !editTechOpts.some((t) => t.includes(seedInfo.emp_b_name));
    await editTechSearchInput.fill('Teknisi Lepas Pak Joko');
    await page.locator('button[wire\\:click="useCustomEditTechnicianName"]').first().click();
    await pause(page, 650);

    // Edge case 2: Katalog cabang tidak menampilkan produk eksklusif Cabang B
    const catalogSearch = page.locator('input[wire\\:model\\.live\\.debounce\\.300ms="productSearch"]').first();
    await catalogSearch.fill('Pickup Eksklusif Cabang B');
    await pause(page, 950);
    const branchBResultCount = await page.locator('button:has-text("Pickup Eksklusif Cabang B")').count();

    // Cari & tambahkan sparepart Cabang A
    await catalogSearch.fill('Senar Elixir Cabang A');
    const addPartABtn = page.locator('button[wire\\:click*="addProductToServiceOrder"]').filter({ hasText: 'Senar Elixir Cabang A' }).first();
    await addPartABtn.waitFor({ state: 'visible', timeout: 8000 });
    await pause(page, 850);
    await addPartABtn.click();
    await pause(page, 950);

    // Ubah status -> completed & simpan
    await page.locator('select[wire\\:model="editStatus"]').first().selectOption('completed');
    await pause(page, 850);
    await saveModalBtn.click();
    await saveModalBtn.waitFor({ state: 'hidden', timeout: 15000 });
    await pause(page, 950);

    const case3Db = runLaravelPhp(`
$so = \\App\\Models\\ServiceOrder::with('items')->find(${Number(case2Db.id)});
echo json_encode([
    'status' => $so?->status,
    'items_count' => $so ? $so->items->count() : 0,
    'total_cost' => (float) ($so?->total_cost ?? 0),
]);
`);

    rep.coa({
        label: 'Case 3 DB: ServiceOrder terupdate 3 item (50k + 150k + 225k = 425000, status=completed)',
        status: case3Db.status === 'completed' && Number(case3Db.items_count) === 3 && Number(case3Db.total_cost) === 425000 ? 'passed' : 'failed',
        detail: JSON.stringify(case3Db),
    });

    await page.goto(`${BASE_URL}/track-service/${case2Db.ticket_code}`, { waitUntil: 'networkidle' });
    await pause(page, 1200);
    const trackingText = await page.locator('body').innerText();
    const trackingOk =
        trackingText.includes(case2Db.ticket_code) &&
        trackingText.includes('Gitar Akustik Yamaha F310 [UAT-042]') &&
        trackingText.includes('Senar Elixir Cabang A');
    const shot3 = await rep.shot(page, `${TASK_ID}-03-tracking-service.png`, 'Case 3: Halaman Tracking Service Publik');

    rep.step(
        'case_3_management_tracking',
        'Case 3: Service Management isolasi teknisi & katalog cabang, tambah sparepart Rp 225k, completed & /track-service',
        editHasBranchA && editExcludesBranchB && branchBResultCount === 0 && trackingOk,
        `total=${case3Db.total_cost}, items=${case3Db.items_count}, branchBHidden=${branchBResultCount === 0}`,
        Date.now() - tCase3,
        shot3
    );

    // =========================================================================
    // CASE 4: Terbitkan Struk -> /pos?from_service={id} & Checkout Settlement
    // =========================================================================
    const tCase4 = Date.now();
    await page.goto(`${BASE_URL}/pos/service-management`, { waitUntil: 'networkidle' });
    await pause(page, 950);

    const smSearch4 = page.locator('input[placeholder="No. Tiket / Pelanggan / Unit..."]').first();
    await smSearch4.fill(case2Db.ticket_code);
    await pause(page, 900);

    const row4 = page.locator('tr', { hasText: case2Db.ticket_code }).first();
    await row4.locator('a:has-text("Terbitkan Struk")').first().click();
    await page.waitForURL((u) => u.pathname === '/pos' && u.search.includes(`from_service=${case2Db.id}`), { timeout: 10000 });
    await page.waitForLoadState('networkidle');
    await pause(page, 1100);

    const posFromServiceText = await page.locator('body').innerText();
    const hasRefBanner = posFromServiceText.includes(`Ref Service: ${case2Db.ticket_code}`);
    const has425kTotal = posFromServiceText.includes('425.000');
    const saveBtnHiddenOnFromService = (await page.locator('button:has-text("Simpan sebagai Service")').count()) === 0;
    const shot4 = await rep.shot(page, `${TASK_ID}-04-pos-from-service.png`, 'Case 4: POS Terbitkan Struk (?from_service)');

    await payCashInPos(page);

    const case4Db = runLaravelPhp(`
$so = \\App\\Models\\ServiceOrder::find(${Number(case2Db.id)});
$stockA = \\App\\Models\\ProductBranchStock::where('product_variant_id', ${Number(seedInfo.part_a_var_id)})
    ->where('branch_id', ${Number(seedInfo.branch_a_id)})
    ->first();
$ordersCount = \\App\\Models\\ServiceOrder::where('ticket_code', ${JSON.stringify(case2Db.ticket_code)})->count();
echo json_encode([
    'sale_id' => $so?->sale_id,
    'status' => $so?->status,
    'orders_count' => $ordersCount,
    'stock_after' => (int) ($stockA?->stock ?? -1),
]);
`);

    rep.coa({
        label: 'Case 4 DB/COA: ServiceOrder terhubung sale_id, status=picked_up, stok Cabang A berkurang 10->9',
        status: case4Db.sale_id && case4Db.status === 'picked_up' && Number(case4Db.orders_count) === 1 && Number(case4Db.stock_after) === 9 ? 'passed' : 'failed',
        detail: JSON.stringify(case4Db),
    });

    await page.goto(`${BASE_URL}/pos/receipt/${case4Db.sale_id}`, { waitUntil: 'networkidle' });
    await pause(page, 1100);
    const finalReceiptHtml = await page.content();
    const finalReceiptText = await page.locator('body').innerText();
    const finalReceiptClean = finalReceiptText.includes('425.000') && !finalReceiptHtml.includes('api.qrserver.com');
    const shot5 = await rep.shot(page, `${TASK_ID}-05-final-receipt.png`, 'Case 4: Struk Pelunasan Service Rp 425.000 Tanpa QR');

    rep.step(
        'case_4_terbitkan_struk',
        'Case 4: Terbitkan Struk muat 3 item Rp 425.000, sembunyikan Save Service, lunas -> picked_up, stok 9 & struk final tanpa QR',
        hasRefBanner && has425kTotal && saveBtnHiddenOnFromService && finalReceiptClean,
        `sale_id=${case4Db.sale_id}, status=${case4Db.status}, stock_after=${case4Db.stock_after}`,
        Date.now() - tCase4,
        shot5
    );

    // =========================================================================
    // CASE 5: Paid Ticket Re-open Guard Edge Case & Zero Error Gate
    // =========================================================================
    const tCase5 = Date.now();
    await page.goto(`${BASE_URL}/pos?from_service=${case2Db.id}`, { waitUntil: 'networkidle' });
    await pause(page, 1000);
    const posPaidGuardText = await page.locator('body').innerText();
    const cartBlockedOnPaid = !posPaidGuardText.includes(`Ref Service: ${case2Db.ticket_code}`);

    await page.goto(`${BASE_URL}/pos/service-management`, { waitUntil: 'networkidle' });
    await pause(page, 950);
    await page.locator('input[placeholder="No. Tiket / Pelanggan / Unit..."]').first().fill(case2Db.ticket_code);
    await pause(page, 950);

    const paidRow = page.locator('tr', { hasText: case2Db.ticket_code }).first();
    const paidRowText = await paidRow.innerText();
    const hasLunasBadge = paidRowText.includes('Lunas') && paidRowText.toUpperCase().includes('DIAMBIL');
    const noTerbitkanBtnOnPaid = (await paidRow.locator('a:has-text("Terbitkan Struk")').count()) === 0;

    rep.step(
        'case_5_paid_guard',
        'Case 5: Edge case /pos?from_service pada tiket lunas tidak muat ulang cart & Service Management tampil Lunas tanpa Terbitkan Struk',
        cartBlockedOnPaid && hasLunasBadge && noTerbitkanBtnOnPaid,
        `cartBlocked=${cartBlockedOnPaid}, lunasDiambil=${hasLunasBadge}, hiddenTerbitkan=${noTerbitkanBtnOnPaid}`,
        Date.now() - tCase5
    );

    rep.zeroErrorGate();

    const cleanupRes = cleanupUat042(seedInfo);
    removeTempOwner();
    rep.deletedRecords.push(`Cleaned [UAT-042] data: ${JSON.stringify(cleanupRes)} + removed uat-tester`);
    rep.step('cleanup', 'Cleanup seluruh data [UAT-042] & user UAT selesai', true, JSON.stringify(cleanupRes), 0);

    rep.write('passed');
    console.log('UAT TASK-042 PASSED CLEANLY');
} catch (err) {
    console.error('UAT TASK-042 FAILED:', err);
    try {
        cleanupUat042(seedInfo);
    } catch (_) {}
    try {
        removeTempOwner();
    } catch (_) {}
    rep.write('failed');
    process.exitCode = 1;
} finally {
    if (context) await context.close().catch(() => {});
    if (browser) await browser.close().catch(() => {});
}

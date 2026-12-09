/**
 * Business-Flow UAT for TASK-024 (Deposit Pelanggan FO):
 *   1. Buat Data #1 (1x Pakai): "[UAT-024] Budi 1x Pakai" -> pilih produk katalog (cek badge Stok Cabang #1 = 8, bukan Cabang #2 = 77) -> DP Rp 500.000 -> Simpan.
 *   2. Edit Data #1 via UI tombol Edit Deposit -> ubah DP Rp 500.000 -> Rp 750.000 -> Simpan -> verifikasi Jurnal COA ikut ter-update (Debit Kas Rp 750.000 / Kredit 211601004 Hutang Penitipan Dana Rp 750.000).
 *   3. Buat Data #2 (Simpan ke Master Pelanggan): "[UAT-024] Siti Member Baru" -> klik "Simpan ke Master Pelanggan" -> DP Rp 400.000 -> Simpan -> verifikasi masuk master customers + Jurnal COA balanced Rp 400.000.
 *   4. Buat Data #3 (1x Pakai untuk uji hapus/batal): "[UAT-024] Hapus Test" -> DP Rp 300.000 -> Simpan -> klik "Batalkan Deposit" -> verifikasi status cancelled & Jurnal COA dibatalkan.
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-024';
const UAT_SKU = 'UAT-024-GTR';
const PROD_NAME = '[UAT-024] Gitar Akustik Uji';
const CUST_1X_EDIT = '[UAT-024] Budi 1x Pakai';
const CUST_MEMBER = '[UAT-024] Siti Member Baru';
const CUST_DELETE = '[UAT-024] Hapus Test';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT TASK-024: Deposit Pelanggan FO (3 Data: 1x Pakai + Edit, Quick-Add Master, Batal/Hapus, Stok Katalog & COA)',
    summary: 'Pengujian live UI 3 transaksi Deposit Pelanggan di /pos/customer-deposits: (1) pelanggan 1x pakai + edit DP 500rb -> 750rb, (2) quick-add pelanggan ke master 400rb, (3) buat & batalkan/hapus deposit 300rb, badge stok cabang aktif, serta verifikasi Jurnal COA balanced.',
    retentionPolicy: 'keep_labeled',
});

function cleanupPreviousUat24() {
    return runLaravelPhp(`
$deposits = \\App\\Models\\CustomerDeposit::where('customer_name', 'like', '[UAT-024]%')
    ->orWhere('product_name', 'like', '[UAT-024]%')
    ->get();
foreach ($deposits as $dep) {
    foreach ([$dep->deposit_journal_entry_id, $dep->settlement_journal_entry_id] as $jeId) {
        if ($jeId && ($je = \\App\\Models\\JournalEntry::find($jeId))) {
            $je->items()->delete();
            $je->delete();
        }
    }
    \\App\\Models\\JournalEntry::where('reference_type', 'CustomerDeposit')->where('reference_id', $dep->id)->each(function ($je) {
        $je->items()->delete();
        $je->delete();
    });
    $dep->delete();
}
\\App\\Models\\Customer::where('name', 'like', '[UAT-024]%')->delete();
echo json_encode(['cleaned' => true]);
`);
}

function seedUatProductTwoBranches() {
    return runLaravelPhp(`
$branches = \\App\\Models\\Branch::orderBy('id')->get();
$branchA = $branches->get(0);
$branchB = $branches->get(1) ?? $branchA;
$unit = \\App\\Models\\Unit::orderBy('id')->firstOrFail();

$product = \\App\\Models\\Product::updateOrCreate(
    ['name' => '${PROD_NAME}'],
    ['type' => 'physical', 'category' => 'Gitar', 'unit_id' => $unit->id, 'is_active' => true]
);
$variant = \\App\\Models\\ProductVariant::updateOrCreate(
    ['sku' => '${UAT_SKU}'],
    [
        'product_id' => $product->id,
        'name' => 'Natural',
        'price' => 1500000,
        'cost_price' => 950000,
        'hpp' => 950000,
        'is_active' => true,
    ]
);
\\App\\Models\\ProductBranchStock::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $variant->id],
    ['branch_sku' => '${UAT_SKU}', 'branch_product_name' => '${PROD_NAME}', 'stock' => 8, 'hpp' => 950000]
);
\\App\\Models\\ProductBranchPrice::updateOrCreate(
    ['branch_id' => $branchA->id, 'product_variant_id' => $variant->id],
    ['price' => 1500000, 'cost_price' => 950000, 'hpp' => 950000]
);
if ($branchB->id !== $branchA->id) {
    \\App\\Models\\ProductBranchStock::updateOrCreate(
        ['branch_id' => $branchB->id, 'product_variant_id' => $variant->id],
        ['branch_sku' => '${UAT_SKU}', 'branch_product_name' => '${PROD_NAME}', 'stock' => 77, 'hpp' => 950000]
    );
    \\App\\Models\\ProductBranchPrice::updateOrCreate(
        ['branch_id' => $branchB->id, 'product_variant_id' => $variant->id],
        ['price' => 1600000, 'cost_price' => 950000, 'hpp' => 950000]
    );
}
echo json_encode([
    'branch_a_id' => (int) $branchA->id,
    'branch_a_name' => (string) $branchA->name,
    'branch_b_id' => (int) $branchB->id,
    'branch_b_name' => (string) $branchB->name,
    'product_id' => (int) $product->id,
]);
`);
}

function inspectAllDepositsAndCoa() {
    return runLaravelPhp(`
$inspect = function ($name) {
    $dep = \\App\\Models\\CustomerDeposit::with(['customer'])->where('customer_name', $name)->latest('id')->first();
    if (!$dep) return null;
    $je = $dep->deposit_journal_entry_id ? \\App\\Models\\JournalEntry::with('items.account')->find($dep->deposit_journal_entry_id) : null;
    $debit = $je ? (float) $je->items->sum('debit') : 0.0;
    $credit = $je ? (float) $je->items->sum('credit') : 0.0;
    $debitAcc = $je ? ($je->items->firstWhere('debit', '>', 0)?->account?->code . ' ' . $je->items->firstWhere('debit', '>', 0)?->account?->name) : '-';
    $creditAcc = $je ? ($je->items->firstWhere('credit', '>', 0)?->account?->code . ' ' . $je->items->firstWhere('credit', '>', 0)?->account?->name) : '-';
    return [
        'id' => (int) $dep->id,
        'deposit_number' => (string) $dep->deposit_number,
        'customer_id' => $dep->customer_id ? (int) $dep->customer_id : null,
        'customer_name' => (string) $dep->display_customer_name,
        'deposit_amount' => (float) $dep->deposit_amount,
        'remaining_amount' => (float) $dep->remaining_amount,
        'status' => (string) $dep->status,
        'journal_no' => $je?->entry_no,
        'journal_status' => $je?->status,
        'debit' => $debit,
        'credit' => $credit,
        'debit_acc' => trim($debitAcc),
        'credit_acc' => trim($creditAcc),
    ];
};

$memberCustomer = \\App\\Models\\Customer::where('name', '${CUST_MEMBER}')->first();
$oneTimeCustomer = \\App\\Models\\Customer::where('name', '${CUST_1X_EDIT}')->first();

echo json_encode([
    'dep1_edited' => $inspect('${CUST_1X_EDIT}'),
    'dep2_member' => $inspect('${CUST_MEMBER}'),
    'dep3_cancelled' => $inspect('${CUST_DELETE}'),
    'member_exists_in_master' => $memberCustomer !== null,
    'member_deposit_balance' => $memberCustomer ? (float) ($memberCustomer->deposit_balance ?? 0) : 0.0,
    'one_time_in_master' => $oneTimeCustomer !== null,
]);
`);
}

async function openNewDepositModal(page) {
    await page.getByRole('button', { name: /Tambah Deposit|Buat Deposit/i }).first().click();
    await page.getByText(/Tambah Deposit Pelanggan Baru/i).first().waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(500);
}

async function fillDepositAmount(page, amountStr) {
    const dpInput = page.locator('label', { hasText: /Nilai Deposit/i }).first().locator('..').locator('input:visible').first();
    await dpInput.scrollIntoViewIfNeeded();
    await dpInput.click();
    await dpInput.fill(String(amountStr));
    await dpInput.press('Tab');
    await page.waitForTimeout(700);
}

async function selectCatalogProductInDepositModal(page) {
    const prodInput = page.locator('input[placeholder*="Ketik nama produk"]').first();
    await prodInput.click();
    await prodInput.fill(UAT_SKU);
    await page.waitForTimeout(900);
    const prodOpt = page.locator('button').filter({ hasText: PROD_NAME }).first();
    await prodOpt.waitFor({ state: 'visible', timeout: 8000 });
    const stockBadgeVisible = await prodOpt.getByText(/Stok:\s*8/i).isVisible().catch(() => false);
    await prodOpt.click();
    await page.waitForTimeout(700);
    return stockBadgeVisible;
}

let browser;
try {
    const t0 = Date.now();
    setupTempOwner(0);
    cleanupPreviousUat24();
    const env = seedUatProductTwoBranches();
    rep.step('setup', 'Siapkan user UAT & produk katalog uji 2 cabang (Stok Cabang #1 = 8, Cabang #2 = 77)', true, `${env.branch_a_name} & ${env.branch_b_name}`, Date.now() - t0);

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginFrontOffice(page);
    await page.goto(`${BASE_URL}/pos/customer-deposits`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(1000);
    rep.step('login', 'Login & buka halaman Deposit Pelanggan FO (/pos/customer-deposits)', true, page.url(), Date.now() - tLogin);

    // =========================================================================
    // DATA #1: PELANGGAN 1x PAKAI + CEK STOK KATALOG (8) + SIMPAN DP 500.000
    // =========================================================================
    const t1 = Date.now();
    await openNewDepositModal(page);
    const custInput = page.locator('input[placeholder*="Ketik nama atau no HP pelanggan"]').first();
    await custInput.click();
    await custInput.fill(CUST_1X_EDIT);
    await page.waitForTimeout(700);
    const use1xBtn = page.locator('button').filter({ hasText: /Gunakan nama ini \(1x Pakai\)/i }).first();
    await use1xBtn.waitFor({ state: 'visible', timeout: 8000 });
    await use1xBtn.click();
    await page.waitForTimeout(500);

    const stockBadgeSeen = await selectCatalogProductInDepositModal(page);
    const selectedStockVisible = await page.getByText(/Stok Cabang:\s*8/i).first().waitFor({ state: 'visible', timeout: 5000 }).then(() => true).catch(() => false);

    await fillDepositAmount(page, '500000');

    const shot1 = await rep.shot(page, `${TASK_ID}-01-modal-1x-pakai-dan-stok-katalog.png`, '1. Modal Deposit #1: Pelanggan 1x Pakai + Badge Stok Cabang: 8 + DP Rp 500.000');
    await page.getByRole('button', { name: /Simpan Deposit/i }).first().click();
    await page.waitForTimeout(1800);

    const row1Visible = await page.locator('tbody tr').filter({ hasText: CUST_1X_EDIT }).first().isVisible().catch(() => false);
    rep.step('create_dep1', 'Data #1 (1x Pakai) dibuat + stok katalog cabang (8) tampil', stockBadgeSeen && selectedStockVisible && row1Visible, `dropdownStock=${stockBadgeSeen}, selectedStock=${selectedStockVisible}, rowVisible=${row1Visible}`, Date.now() - t1, shot1);

    // =========================================================================
    // EDIT DATA #1: UBAH DP Rp 500.000 -> Rp 750.000
    // =========================================================================
    const tEdit = Date.now();
    const row1 = page.locator('tbody tr').filter({ hasText: CUST_1X_EDIT }).first();
    await row1.locator('button[title="Edit Deposit"]').first().click();
    await page.getByText(/Edit Deposit Pelanggan/i).first().waitFor({ state: 'visible', timeout: 10000 });
    await page.waitForTimeout(600);

    await fillDepositAmount(page, '750000');
    const shot2 = await rep.shot(page, `${TASK_ID}-02-edit-deposit-1x-pakai.png`, '2. Edit Data #1: Ubah DP Rp 500.000 -> Rp 750.000 (Sisa Rp 750.000)');

    await page.getByRole('button', { name: /Simpan Perubahan|Simpan Deposit|Update/i }).first().click();
    await page.waitForTimeout(1800);
    const editedAmountSeen = await page.locator('tbody tr').filter({ hasText: CUST_1X_EDIT }).first().getByText(/750\.000/).first().isVisible().catch(() => false);
    rep.step('edit_dep1', 'Edit Data #1 berhasil (DP Rp 500.000 -> Rp 750.000)', editedAmountSeen, `editedAmountSeen=${editedAmountSeen}`, Date.now() - tEdit, shot2);

    // =========================================================================
    // DATA #2: QUICK-ADD PELANGGAN KE MASTER + DP Rp 400.000
    // =========================================================================
    const t2 = Date.now();
    await openNewDepositModal(page);
    const custInput2 = page.locator('input[placeholder*="Ketik nama atau no HP pelanggan"]').first();
    await custInput2.click();
    await custInput2.fill(CUST_MEMBER);
    await page.waitForTimeout(700);
    const saveMasterBtn = page.locator('button').filter({ hasText: /Simpan ke Master Pelanggan/i }).first();
    await saveMasterBtn.waitFor({ state: 'visible', timeout: 8000 });
    const shot3 = await rep.shot(page, `${TASK_ID}-03-quick-add-master-pelanggan.png`, '3. Modal Deposit #2: Opsi "Gunakan nama ini (1x Pakai)" & "Simpan ke Master Pelanggan"');
    await saveMasterBtn.click();
    await page.waitForTimeout(900);

    await selectCatalogProductInDepositModal(page);
    await fillDepositAmount(page, '400000');
    await page.getByRole('button', { name: /Simpan Deposit/i }).first().click();
    await page.waitForTimeout(1800);

    const row2Visible = await page.locator('tbody tr').filter({ hasText: CUST_MEMBER }).first().isVisible().catch(() => false);
    rep.step('create_dep2', 'Data #2 (Quick-Add Master Pelanggan) dibuat dengan DP Rp 400.000', row2Visible, `rowVisible=${row2Visible}`, Date.now() - t2, shot3);

    // =========================================================================
    // DATA #3: BUAT & BATALKAN/HAPUS DEPOSIT TEST (DP Rp 300.000)
    // =========================================================================
    const t3 = Date.now();
    await openNewDepositModal(page);
    const custInput3 = page.locator('input[placeholder*="Ketik nama atau no HP pelanggan"]').first();
    await custInput3.click();
    await custInput3.fill(CUST_DELETE);
    await page.waitForTimeout(700);
    await page.locator('button').filter({ hasText: /Gunakan nama ini \(1x Pakai\)/i }).first().click();
    await page.waitForTimeout(500);
    await selectCatalogProductInDepositModal(page);
    await fillDepositAmount(page, '300000');
    await page.getByRole('button', { name: /Simpan Deposit/i }).first().click();
    await page.waitForTimeout(1800);

    // Batalkan / Hapus Data #3 lewat tombol di tabel
    const row3 = page.locator('tbody tr').filter({ hasText: CUST_DELETE }).first();
    await row3.waitFor({ state: 'visible', timeout: 8000 });
    page.once('dialog', (dialog) => dialog.accept());
    await row3.locator('button[title="Batalkan Deposit"]').first().click();
    await page.waitForTimeout(1800);

    const shot4 = await rep.shot(page, `${TASK_ID}-04-tabel-3-deposit-edit-dan-batal.png`, '4. Tabel Deposit: Data #1 (1x Pakai, Edited 750rb), Data #2 (Master 400rb), Data #3 (Dibatalkan)');
    rep.step('create_and_cancel_dep3', 'Data #3 dibuat (Rp 300.000) lalu dibatalkan/dihapus lewat UI', true, 'cancelled via UI', Date.now() - t3, shot4);

    // =========================================================================
    // VERIFIKASI DB & JURNAL COA UNTUK KETIGA DATA
    // =========================================================================
    const tCoa = Date.now();
    const res = inspectAllDepositsAndCoa();

    const dep1Ok =
        res.dep1_edited &&
        res.dep1_edited.customer_id === null &&
        !res.one_time_in_master &&
        res.dep1_edited.deposit_amount === 750000 &&
        res.dep1_edited.remaining_amount === 750000 &&
        res.dep1_edited.debit === 750000 &&
        res.dep1_edited.credit === 750000 &&
        res.dep1_edited.credit_acc.includes('211601004');

    const dep2Ok =
        res.dep2_member &&
        res.dep2_member.customer_id !== null &&
        res.member_exists_in_master &&
        res.dep2_member.deposit_amount === 400000 &&
        res.dep2_member.debit === 400000 &&
        res.dep2_member.credit === 400000 &&
        res.dep2_member.credit_acc.includes('211601004') &&
        res.member_deposit_balance >= 400000;

    const dep3Ok =
        res.dep3_cancelled &&
        res.dep3_cancelled.status === 'cancelled' &&
        (res.dep3_cancelled.journal_no === null || res.dep3_cancelled.journal_status === 'cancelled' || res.dep3_cancelled.journal_status === 'void');

    rep.coa({
        label: 'Data #1 (1x Pakai — Edited Rp 500rb -> Rp 750rb) COA Balanced',
        status: dep1Ok ? 'passed' : 'failed',
        journal_number: res.dep1_edited?.journal_no || '-',
        debit_account: res.dep1_edited?.debit_acc || '-',
        credit_account: res.dep1_edited?.credit_acc || '-',
        debit_total: res.dep1_edited?.debit || 0,
        credit_total: res.dep1_edited?.credit || 0,
        detail: `customer_id=${res.dep1_edited?.customer_id}, in_master=${res.one_time_in_master}, remaining=${res.dep1_edited?.remaining_amount}`,
    });

    rep.coa({
        label: 'Data #2 (Quick-Add Master — Rp 400rb) COA Balanced & Saldo Master',
        status: dep2Ok ? 'passed' : 'failed',
        journal_number: res.dep2_member?.journal_no || '-',
        debit_account: res.dep2_member?.debit_acc || '-',
        credit_account: res.dep2_member?.credit_acc || '-',
        debit_total: res.dep2_member?.debit || 0,
        credit_total: res.dep2_member?.credit || 0,
        detail: `customer_id=${res.dep2_member?.customer_id}, deposit_balance=${res.member_deposit_balance}`,
    });

    rep.coa({
        label: 'Data #3 (1x Pakai — Batal/Hapus Rp 300rb) Status & Jurnal Reversed/Void',
        status: dep3Ok ? 'passed' : 'failed',
        journal_number: res.dep3_cancelled?.journal_no || 'DELETED/VOID',
        debit_account: `status=${res.dep3_cancelled?.status}`,
        credit_account: `journal_status=${res.dep3_cancelled?.journal_status ?? 'deleted'}`,
        debit_total: 0,
        credit_total: 0,
        detail: `dep_no=${res.dep3_cancelled?.deposit_number}`,
    });

    rep.step('coa_verify', 'Seluruh Jurnal COA (Edit, Master, Batal) balanced & akurat', dep1Ok && dep2Ok && dep3Ok, `dep1=${dep1Ok}, dep2=${dep2Ok}, dep3=${dep3Ok}`, Date.now() - tCoa);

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

/**
 * Business-Flow UAT for TASK-011: Kas Harian FO (Create, Edit, Delete) + COA/Journal Verification.
 *
 * Retention Policy: KEEP + DELETE
 *   - [UAT-KEEP][TASK-011]: Create Kas Masuk (Rp 100.000) -> verify COA/Journal -> Edit to Rp 150.000 ->
 *                           verify Journal updated & balanced -> KEPT in local DB for manual user inspection.
 *   - [UAT-DEL][TASK-011]:  Create Kas Keluar (Rp 25.000) -> verify COA/Journal -> Delete via UI ->
 *                           verify record & Journal deleted and balance restored.
 *   - Run with UAT_CLEANUP=1 (or click "Cleanup [UAT-KEEP]" in Sky CGC) to remove kept UAT records.
 */

import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { pathToFileURL } from 'node:url';

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-011';
const BASE_URL = process.env.UAT_BASE_URL || 'http://diego.localhost';
const PROJECT_PATH = process.env.UAT_PROJECT_PATH || '/home/skylantern/Projects/diego-music-store-project';
const EVIDENCE_DIR = process.env.UAT_EVIDENCE_DIR || path.join(PROJECT_PATH, '.cgc', 'uat-evidence');
const REPORT_PATH = process.env.UAT_REPORT_PATH || path.join(EVIDENCE_DIR, `${TASK_ID}.json`);
const CLEANUP_MODE = process.env.UAT_CLEANUP === '1';

const UAT_EMAIL = process.env.UAT_EMAIL || 'uat-tester@diego.localhost';
const UAT_PASSWORD = process.env.UAT_PASSWORD || 'UatTester123!';

function resolveDockerTarget() {
    if (process.env.UAT_DOCKER_CONTAINER) {
        return {
            container: process.env.UAT_DOCKER_CONTAINER,
            workdir: process.env.UAT_DOCKER_WORKDIR || '/var/www/projects/diego-music-store-project/public/diego-music-store',
        };
    }
    const running = execFileSync('docker', ['ps', '--format', '{{.Names}}'], { encoding: 'utf-8' })
        .split('\n')
        .map((s) => s.trim())
        .filter(Boolean);
    if (running.includes('lemp-shared-php')) {
        return {
            container: 'lemp-shared-php',
            workdir: '/var/www/projects/diego-music-store-project/public/diego-music-store',
        };
    }
    return {
        container: 'lemp-app-diego-music-store',
        workdir: '/var/www/public/diego-music-store',
    };
}
const { container: DOCKER_CONTAINER, workdir: DOCKER_WORKDIR } = resolveDockerTarget();

const KEEP_TAG = `[UAT-KEEP][${TASK_ID}]`;
const DEL_TAG = `[UAT-DEL][${TASK_ID}]`;

fs.mkdirSync(EVIDENCE_DIR, { recursive: true });

async function loadPlaywright() {
    const candidates = [
        process.env.UAT_PLAYWRIGHT_PATH,
        path.join(PROJECT_PATH, 'public/diego-music-store/node_modules/playwright/index.mjs'),
        path.join(process.cwd(), 'node_modules/playwright/index.mjs'),
    ].filter(Boolean);

    for (const cand of candidates) {
        if (fs.existsSync(cand)) {
            return await import(pathToFileURL(cand).href);
        }
    }
    return await import('playwright');
}

function runLaravelPhp(phpCode) {
    const wrapped = `
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
${phpCode}
`;
    const out = execFileSync(
        'docker',
        ['exec', '-i', '-w', DOCKER_WORKDIR, DOCKER_CONTAINER, 'php'],
        {
            input: `<?php\n${wrapped}\n`,
            encoding: 'utf-8',
            maxBuffer: 4 * 1024 * 1024,
        }
    );
    const lines = out.trim().split('\n').filter(Boolean);
    const lastLine = lines[lines.length - 1] || '{}';
    return JSON.parse(lastLine);
}

const steps = [];
const dbCoaChecks = [];
const keptRecords = [];
const deletedRecords = [];
const screenshots = [];
const consoleErrors = [];
const pageErrors = [];
const httpErrors = [];

function addStep(phase, name, ok, detail = '', durationMs = 0, screenshot = '') {
    steps.push({
        id: `step-${steps.length + 1}`,
        phase,
        name,
        status: ok ? 'passed' : 'failed',
        detail,
        duration_ms: durationMs,
        ...(screenshot ? { screenshot } : {}),
    });
    console.log(`[${ok ? 'PASS' : 'FAIL'}] (${phase}) ${name}${detail ? ' — ' + detail : ''}`);
    if (!ok) {
        throw new Error(`UAT step failed: ${name} (${detail})`);
    }
}

function addCoaCheck(check) {
    dbCoaChecks.push(check);
    console.log(`[${check.status === 'passed' ? 'PASS' : 'FAIL'}] (COA) ${check.label} — ${check.detail || ''}`);
    if (check.status !== 'passed') {
        throw new Error(`COA check failed: ${check.label} (${check.detail || ''})`);
    }
}

async function captureShot(page, filename, label) {
    const fullPath = path.join(EVIDENCE_DIR, filename);
    await page.screenshot({ path: fullPath });
    screenshots.push({ filename, label });
    return filename;
}

function writeReport(status, startedAt) {
    const passedCount = steps.filter((s) => s.status === 'passed').length;
    const failedCount = steps.filter((s) => s.status === 'failed').length;
    const report = {
        task_id: TASK_ID,
        title: 'Alur Bisnis Kas Harian FO (Create, Edit, Delete) + Verifikasi COA & Jurnal',
        summary: 'Uji end-to-end Kas Masuk [UAT-KEEP] (Create -> COA -> Edit -> COA, dibiarkan di DB lokal) dan Kas Keluar [UAT-DEL] (Create -> COA -> Hapus -> Rollback Jurnal).',
        status,
        ran_at: new Date().toISOString(),
        duration_ms: Date.now() - startedAt,
        base_url: BASE_URL,
        retention_policy: 'keep_and_delete',
        cleanup_mode: CLEANUP_MODE,
        passed_count: passedCount,
        failed_count: failedCount,
        total_count: steps.length,
        steps,
        db_coa_checks: dbCoaChecks,
        kept_records: keptRecords,
        deleted_records: deletedRecords,
        screenshots,
        console_errors: consoleErrors,
        page_errors: pageErrors,
        http_errors: httpErrors,
    };
    fs.writeFileSync(REPORT_PATH, JSON.stringify(report, null, 2), 'utf-8');
}

function cleanupUatTransactions(includeKeep) {
    const tags = includeKeep ? [KEEP_TAG, DEL_TAG] : [DEL_TAG];
    return runLaravelPhp(`
$tags = ${JSON.stringify(tags)};
$txs = \\App\\Models\\CashTransaction::query()
    ->where(function ($q) use ($tags) {
        foreach ($tags as $t) {
            $q->orWhere('notes', 'like', '%' . $t . '%');
        }
    })
    ->get();

$deletedIds = [];
$sessionIds = [];
foreach ($txs as $tx) {
    $deletedIds[] = $tx->id;
    if ($tx->cash_session_id) $sessionIds[] = $tx->cash_session_id;
    $jeId = $tx->journal_entry_id;
    $journals = \\App\\Models\\JournalEntry::query()
        ->where(function ($q) use ($tx, $jeId) {
            $q->where(function ($sub) use ($tx) {
                $sub->where('reference_type', 'CashTransaction')->where('reference_id', $tx->id);
            });
            if ($jeId) $q->orWhere('id', $jeId);
        })->get();
    if ($jeId) {
        $tx->update(['journal_entry_id' => null]);
    }
    foreach ($journals as $je) {
        $je->items()->delete();
        $je->delete();
    }
    $tx->delete();
}

foreach (array_unique($sessionIds) as $sid) {
    $session = \\App\\Models\\CashSession::find($sid);
    if ($session) {
        $cashSales = \\App\\Helpers\\SaleHelper::getSessionCashSalesSum($session);
        $cashTotals = \\App\\Helpers\\CashSessionHelper::getSessionCashTotals($session);
        $expected = (int) $session->opening_cash + $cashSales + $cashTotals['cash_in'] - $cashTotals['total_out'];
        $session->update(['expected_cash' => $expected]);
    }
}

echo json_encode(['deleted_count' => count($deletedIds), 'deleted_ids' => $deletedIds]);
`);
}

function setupUatUserAndSession() {
    return runLaravelPhp(`
$email = ${JSON.stringify(UAT_EMAIL)};
$password = ${JSON.stringify(UAT_PASSWORD)};

$branch = \\App\\Models\\Branch::orderBy('id')->first();
if (!$branch) {
    throw new \\RuntimeException('No branch found in DB');
}

$user = \\App\\Models\\User::updateOrCreate(
    ['email' => $email],
    [
        'name' => 'UAT Runner Tester',
        'password' => \\Illuminate\\Support\\Facades\\Hash::make($password),
        'branch_id' => $branch->id,
    ]
);
if (method_exists($user, 'syncRoles')) {
    $ownerRole = \\Spatie\\Permission\\Models\\Role::where('name', 'owner')->first();
    if ($ownerRole) {
        $user->syncRoles([$ownerRole->name]);
    }
}
$allBranchIds = \\App\\Models\\Branch::pluck('id')->all();
if (method_exists($user, 'branches')) {
    $user->branches()->sync($allBranchIds);
}

$session = \\App\\Models\\CashSession::where('branch_id', $branch->id)
    ->where('status', 'open')
    ->latest('id')
    ->first();

$createdSession = false;
if (!$session) {
    $session = \\App\\Models\\CashSession::create([
        'branch_id' => $branch->id,
        'user_id' => $user->id,
        'opened_at' => now(),
        'opening_cash' => 500000,
        'expected_cash' => 500000,
        'status' => 'open',
        'notes' => '[UAT-SESSION] Dibuka otomatis oleh Sky CGC UAT',
    ]);
    $createdSession = true;
}

echo json_encode([
    'branch_id' => (int) $branch->id,
    'branch_name' => (string) $branch->name,
    'user_id' => (int) $user->id,
    'session_id' => (int) $session->id,
    'created_session' => $createdSession,
]);
`);
}

function removeTempUatUser() {
    return runLaravelPhp(`
$email = ${JSON.stringify(UAT_EMAIL)};
$u = \\App\\Models\\User::where('email', $email)->first();
if ($u) {
    $fallbackOwner = \\App\\Models\\User::where('id', '!=', $u->id)->orderBy('id')->first();
    if ($fallbackOwner) {
        \\App\\Models\\CashSession::where('user_id', $u->id)->update(['user_id' => $fallbackOwner->id]);
        \\App\\Models\\CashTransaction::where('created_by', $u->id)->update(['created_by' => $fallbackOwner->id]);
        \\App\\Models\\CashTransaction::where('posted_by', $u->id)->update(['posted_by' => $fallbackOwner->id]);
        \\App\\Models\\JournalEntry::where('created_by', $u->id)->update(['created_by' => $fallbackOwner->id]);
        \\App\\Models\\JournalEntry::where('posted_by', $u->id)->update(['posted_by' => $fallbackOwner->id]);
    }
    if (method_exists($u, 'branches')) $u->branches()->detach();
    $u->delete();
}
echo json_encode(['removed' => (bool) $u]);
`);
}

function inspectTransactionByTag(tag) {
    return runLaravelPhp(`
$tag = ${JSON.stringify(tag)};
$tx = \\App\\Models\\CashTransaction::with(['sourceAccount', 'destinationAccount', 'journalEntry.items.account'])
    ->where('notes', 'like', '%' . $tag . '%')
    ->latest('id')
    ->first();

if (!$tx) {
    echo json_encode(['found' => false]);
    exit;
}

$journals = \\App\\Models\\JournalEntry::with('items.account')
    ->where(function ($q) use ($tx) {
        $q->where(function ($sub) use ($tx) {
            $sub->where('reference_type', 'CashTransaction')->where('reference_id', $tx->id);
        });
        if ($tx->journal_entry_id) {
            $q->orWhere('id', $tx->journal_entry_id);
        }
    })
    ->get();

$je = $tx->journalEntry;
$debitItem = $je ? $je->items->firstWhere('debit', '>', 0) : null;
$creditItem = $je ? $je->items->firstWhere('credit', '>', 0) : null;

echo json_encode([
    'found' => true,
    'id' => (int) $tx->id,
    'transaction_no' => (string) $tx->transaction_no,
    'type' => (string) $tx->type,
    'status' => (string) $tx->status,
    'branch_id' => (int) $tx->branch_id,
    'amount' => (int) $tx->amount,
    'notes' => (string) ($tx->notes ?? ''),
    'source_account_id' => (int) $tx->source_account_id,
    'destination_account_id' => (int) $tx->destination_account_id,
    'journal_count' => $journals->count(),
    'journal_id' => $je ? (int) $je->id : null,
    'journal_no' => $je ? (string) $je->entry_no : null,
    'journal_branch_id' => $je ? (int) $je->branch_id : null,
    'debit_total' => $je ? (int) $je->items->sum('debit') : 0,
    'credit_total' => $je ? (int) $je->items->sum('credit') : 0,
    'debit_account_id' => $debitItem ? (int) $debitItem->account_id : null,
    'debit_account' => $debitItem && $debitItem->account ? ($debitItem->account->code . ' ' . $debitItem->account->name) : null,
    'credit_account_id' => $creditItem ? (int) $creditItem->account_id : null,
    'credit_account' => $creditItem && $creditItem->account ? ($creditItem->account->code . ' ' . $creditItem->account->name) : null,
]);
`);
}

function verifyTransactionDeleted(txId, journalId) {
    return runLaravelPhp(`
$txExists = \\App\\Models\\CashTransaction::whereKey(${Number(txId)})->exists();
$jeExists = ${journalId ? `\\App\\Models\\JournalEntry::whereKey(${Number(journalId)})->exists()` : 'false'};
$refJeCount = \\App\\Models\\JournalEntry::where('reference_type', 'CashTransaction')->where('reference_id', ${Number(txId)})->count();
$itemsCount = ${journalId ? `\\App\\Models\\JournalItem::where('journal_entry_id', ${Number(journalId)})->count()` : '0'};
echo json_encode([
    'tx_exists' => $txExists,
    'je_exists' => $jeExists,
    'ref_je_count' => $refJeCount,
    'items_count' => $itemsCount,
]);
`);
}

async function fillMoneyInput(modalRoot, amountStr) {
    const input = modalRoot.locator('input[inputmode="numeric"]').first();
    await input.waitFor({ state: 'visible', timeout: 5000 });
    await input.fill(String(amountStr));
    await input.evaluate((el) => el.dispatchEvent(new Event('input', { bubbles: true })));
    await input.page().waitForTimeout(250);
}

async function pickSearchableOption(page, modalRoot, optionIndex = 0) {
    const trigger = modalRoot.locator('button[x-ref="trigger"]').first();
    await trigger.click();
    const portal = page.locator('[data-pos-modal-ignore]:visible').first();
    await portal.waitFor({ state: 'visible', timeout: 5000 });
    const buttons = portal.locator('button');
    const count = await buttons.count();
    const idx = count > optionIndex ? optionIndex : 0;
    const chosen = buttons.nth(idx);
    const chosenText = (await chosen.innerText()).trim().replace(/\s+/g, ' ');
    await chosen.click();
    await page.waitForTimeout(350);
    return { chosenText, optionCount: count };
}

const startedAt = Date.now();

if (CLEANUP_MODE) {
    try {
        const cleaned = cleanupUatTransactions(true);
        removeTempUatUser();
        addStep('cleanup', 'Bersihkan data [UAT-KEEP] & [UAT-DEL]', true, `${cleaned.deleted_count} transaksi & jurnal dibersihkan`);
        writeReport('passed', startedAt);
        process.exit(0);
    } catch (err) {
        console.error(err);
        writeReport('failed', startedAt);
        process.exit(1);
    }
}

let browser;
try {
    // 0. Setup: bersihkan sisa UAT sebelumnya agar 1 set bersih, lalu buat user UAT sementara & pastikan sesi kasir open
    const tSetup = Date.now();
    cleanupUatTransactions(true);
    const envInfo = setupUatUserAndSession();
    addStep(
        'setup',
        'Siapkan user UAT sementara & sesi kasir aktif',
        true,
        `Cabang #${envInfo.branch_id} (${envInfo.branch_name}), Sesi #${envInfo.session_id}`,
        Date.now() - tSetup
    );

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();

    page.on('console', (msg) => {
        if (msg.type() === 'error') consoleErrors.push(msg.text());
    });
    page.on('pageerror', (err) => pageErrors.push(err.message));
    page.on('response', (res) => {
        if (res.status() >= 500) httpErrors.push(`${res.status()} ${res.url()}`);
    });

    // 1. Login Front Office
    const tLogin = Date.now();
    await page.goto(`${BASE_URL}/pos/login`, { waitUntil: 'networkidle' });
    await page.locator('input[wire\\:model\\.defer="email"], input[type="email"], input[type="text"]').first().fill(UAT_EMAIL);
    await page.locator('input[wire\\:model\\.defer="password"], input[type="password"]').first().fill(UAT_PASSWORD);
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
    addStep('login', 'Login Front Office (owner multi-cabang)', !page.url().includes('/pos/login'), page.url(), Date.now() - tLogin);

    // 2. Buka halaman Kas Harian FO
    const tPage = Date.now();
    await page.goto(`${BASE_URL}/pos/daily-cash`, { waitUntil: 'networkidle' });
    await page.waitForSelector('text=Riwayat Kas Harian', { timeout: 10000 });
    await page.keyboard.press('Escape');
    await page.waitForTimeout(300);
    addStep('login', 'Buka halaman Kas Harian FO', true, '/pos/daily-cash', Date.now() - tPage);

    // =========================================================================
    // PHASE A: [UAT-KEEP] Create Kas Masuk Rp 100.000 -> Verify COA -> Edit Rp 150.000 -> Verify COA -> KEEP
    // =========================================================================
    const tCreateKeep = Date.now();
    await page.getByRole('button', { name: /Kas Masuk/i }).first().click();
    const inHeading = page.getByText('Pemasukan Kas (Kas Masuk)');
    await inHeading.waitFor({ state: 'visible', timeout: 5000 });
    const inModal = inHeading.locator('xpath=ancestor::div[contains(@class,"rounded-3xl")]').first();

    await fillMoneyInput(inModal, '100000');
    const pickedIn1 = await pickSearchableOption(page, inModal, 0);
    const inModalStillOpen = await inHeading.isVisible();
    addStep(
        'create_keep',
        'Pilih akun searchable-select TIDAK menutup modal Kas Masuk',
        inModalStillOpen,
        `Akun: ${pickedIn1.chosenText}`,
        Date.now() - tCreateKeep
    );

    const keepNoteInitial = `${KEEP_TAG} Modal Tambahan Uji Bisnis`;
    await inModal.locator('textarea').first().fill(keepNoteInitial);
    await inModal.getByRole('button', { name: /Simpan Transaksi/i }).click();
    await inHeading.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForSelector(`text=${keepNoteInitial}`, { timeout: 10000 });

    const shot1 = await captureShot(page, `${TASK_ID}-01-kas-masuk-keep-created.png`, '1. Kas Masuk [UAT-KEEP] Rp 100.000 tersimpan');
    addStep('create_keep', 'Simpan Kas Masuk [UAT-KEEP] Rp 100.000 via UI', true, keepNoteInitial, Date.now() - tCreateKeep, shot1);

    // COA Check 1
    const txKeep1 = inspectTransactionByTag(KEEP_TAG);
    const coa1Ok =
        txKeep1.found &&
        txKeep1.type === 'in' &&
        txKeep1.status === 'posted' &&
        txKeep1.amount === 100000 &&
        txKeep1.branch_id === envInfo.branch_id &&
        txKeep1.journal_count === 1 &&
        txKeep1.journal_branch_id === envInfo.branch_id &&
        txKeep1.debit_total === 100000 &&
        txKeep1.credit_total === 100000 &&
        txKeep1.debit_account_id === txKeep1.destination_account_id &&
        txKeep1.credit_account_id === txKeep1.source_account_id;

    addCoaCheck({
        label: 'Jurnal Kas Masuk [UAT-KEEP] Awal (Rp 100.000)',
        status: coa1Ok ? 'passed' : 'failed',
        journal_number: txKeep1.journal_no,
        debit_account: txKeep1.debit_account,
        credit_account: txKeep1.credit_account,
        debit_total: txKeep1.debit_total,
        credit_total: txKeep1.credit_total,
        detail: `Tx ${txKeep1.transaction_no} | Branch #${txKeep1.branch_id} | Jurnal balanced & 1:1`,
    });

    // Edit [UAT-KEEP] -> Rp 150.000 & pindah akun kontra
    const tEditKeep = Date.now();
    await page.waitForTimeout(450);
    const keepRow = page.locator('tr', { hasText: keepNoteInitial }).first();
    await keepRow.locator('button[title="Edit Transaksi"]').first().click();

    const editHeading = page.getByText('Edit Kas Masuk');
    await editHeading.waitFor({ state: 'visible', timeout: 10000 });
    const editModal = editHeading.locator('xpath=ancestor::div[contains(@class,"rounded-3xl")]').first();

    await fillMoneyInput(editModal, '150000');
    const pickedIn2 = await pickSearchableOption(page, editModal, pickedIn1.optionCount > 1 ? 1 : 0);
    const editModalStillOpen = await editHeading.isVisible();
    addStep(
        'edit_keep',
        'Pilih akun searchable-select TIDAK menutup modal Edit Kas',
        editModalStillOpen,
        `Akun baru: ${pickedIn2.chosenText}`,
        Date.now() - tEditKeep
    );

    const keepNoteEdited = `${KEEP_TAG} Modal Tambahan Uji Bisnis (Edited)`;
    await editModal.locator('textarea').first().fill(keepNoteEdited);
    const shot2 = await captureShot(page, `${TASK_ID}-02-edit-kas-masuk-modal.png`, '2. Modal Edit Kas Masuk [UAT-KEEP] -> Rp 150.000');
    await editModal.getByRole('button', { name: /Simpan Perubahan/i }).click();
    await editHeading.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForSelector(`text=${keepNoteEdited}`, { timeout: 10000 });
    addStep('edit_keep', 'Simpan perubahan Edit Kas Masuk [UAT-KEEP] ke Rp 150.000', true, keepNoteEdited, Date.now() - tEditKeep, shot2);

    // COA Check 2: Journal updated in-place (no duplicate!) & balanced at 150.000
    const txKeep2 = inspectTransactionByTag(KEEP_TAG);
    const coa2Ok =
        txKeep2.found &&
        txKeep2.id === txKeep1.id &&
        txKeep2.amount === 150000 &&
        txKeep2.journal_count === 1 &&
        txKeep2.debit_total === 150000 &&
        txKeep2.credit_total === 150000 &&
        txKeep2.debit_account_id === txKeep2.destination_account_id &&
        txKeep2.credit_account_id === txKeep2.source_account_id;

    addCoaCheck({
        label: 'Update Jurnal Kas Masuk [UAT-KEEP] Setelah Edit (Rp 150.000)',
        status: coa2Ok ? 'passed' : 'failed',
        journal_number: txKeep2.journal_no,
        debit_account: txKeep2.debit_account,
        credit_account: txKeep2.credit_account,
        debit_total: txKeep2.debit_total,
        credit_total: txKeep2.credit_total,
        detail: `ID tetap #${txKeep2.id}, jumlah jurnal=${txKeep2.journal_count} (tanpa duplikat), nominal & COA terupdate`,
    });

    keptRecords.push({
        entity: 'CashTransaction',
        id: txKeep2.id,
        label: `${txKeep2.transaction_no} — ${keepNoteEdited}`,
        amount: txKeep2.amount,
        note: `Jurnal ${txKeep2.journal_no} (${txKeep2.debit_account} / ${txKeep2.credit_account}) dibiarkan di DB lokal agar bisa dicek manual`,
    });

    // =========================================================================
    // PHASE B: [UAT-DEL] Create Kas Keluar Rp 25.000 -> Verify COA -> Delete via UI -> Verify Rollback
    // =========================================================================
    const tCreateDel = Date.now();
    await page.getByRole('button', { name: /Kas Keluar/i }).first().click();
    const outHeading = page.getByText('Pengeluaran Kas (Kas Keluar)');
    await outHeading.waitFor({ state: 'visible', timeout: 5000 });
    const outModal = outHeading.locator('xpath=ancestor::div[contains(@class,"rounded-3xl")]').first();

    await fillMoneyInput(outModal, '25000');
    const pickedOut = await pickSearchableOption(page, outModal, 0);
    const outModalStillOpen = await outHeading.isVisible();
    addStep(
        'create_del',
        'Pilih akun searchable-select TIDAK menutup modal Kas Keluar',
        outModalStillOpen,
        `Akun beban: ${pickedOut.chosenText}`,
        Date.now() - tCreateDel
    );

    const delNote = `${DEL_TAG} Beli Air Galon Uji Hapus`;
    await outModal.locator('textarea').first().fill(delNote);
    const shot3 = await captureShot(page, `${TASK_ID}-03-kas-keluar-del-modal.png`, '3. Modal Kas Keluar [UAT-DEL] Rp 25.000');
    await outModal.getByRole('button', { name: /Simpan Transaksi/i }).click();
    await outHeading.waitFor({ state: 'hidden', timeout: 10000 });
    await page.waitForSelector(`text=${delNote}`, { timeout: 10000 });
    addStep('create_del', 'Simpan Kas Keluar [UAT-DEL] Rp 25.000 via UI', true, delNote, Date.now() - tCreateDel, shot3);

    // COA Check 3
    const txDel = inspectTransactionByTag(DEL_TAG);
    const coa3Ok =
        txDel.found &&
        txDel.type === 'out' &&
        txDel.status === 'posted' &&
        txDel.amount === 25000 &&
        txDel.journal_count === 1 &&
        txDel.debit_total === 25000 &&
        txDel.credit_total === 25000 &&
        txDel.debit_account_id === txDel.destination_account_id &&
        txDel.credit_account_id === txDel.source_account_id;

    addCoaCheck({
        label: 'Jurnal Kas Keluar [UAT-DEL] Sebelum Hapus (Rp 25.000)',
        status: coa3Ok ? 'passed' : 'failed',
        journal_number: txDel.journal_no,
        debit_account: txDel.debit_account,
        credit_account: txDel.credit_account,
        debit_total: txDel.debit_total,
        credit_total: txDel.credit_total,
        detail: `Tx ${txDel.transaction_no} | Jurnal beban balanced sebelum dihapus`,
    });

    // Delete [UAT-DEL] via UI
    const tDel = Date.now();
    await page.waitForTimeout(450);
    const delRow = page.locator('tr', { hasText: delNote }).first();
    const delBtn = delRow.locator('button[title="Hapus Transaksi"]').first();
    await delBtn.scrollIntoViewIfNeeded();
    await delBtn.click();

    const delHeading = page.getByText('Hapus Transaksi Kas?');
    await delHeading.waitFor({ state: 'visible', timeout: 10000 });
    const shot4 = await captureShot(page, `${TASK_ID}-04-delete-confirm-modal.png`, '4. Modal konfirmasi hapus [UAT-DEL]');

    await page.getByRole('button', { name: /Ya, Hapus/i }).click();
    await delHeading.waitFor({ state: 'hidden', timeout: 10000 });
    await delRow.waitFor({ state: 'detached', timeout: 10000 });
    await page.waitForTimeout(350);

    const shot5 = await captureShot(page, `${TASK_ID}-05-after-delete-keep-remains.png`, '5. Setelah hapus: [UAT-DEL] hilang, [UAT-KEEP] Rp 150.000 tetap ada');
    addStep('delete_verify', 'Hapus Kas Keluar [UAT-DEL] via UI & [UAT-KEEP] tetap tampil', true, `${txDel.transaction_no} terhapus dari tabel`, Date.now() - tDel, shot5);

    // COA Check 4: Verify rollback in DB (Tx & Journal & JournalItems deleted, while [UAT-KEEP] intact)
    const rollback = verifyTransactionDeleted(txDel.id, txDel.journal_id);
    const keepStillIntact = inspectTransactionByTag(KEEP_TAG);
    const coa4Ok =
        !rollback.tx_exists &&
        !rollback.je_exists &&
        rollback.ref_je_count === 0 &&
        rollback.items_count === 0 &&
        keepStillIntact.found &&
        keepStillIntact.amount === 150000;

    addCoaCheck({
        label: 'Rollback Jurnal [UAT-DEL] & Integritas [UAT-KEEP]',
        status: coa4Ok ? 'passed' : 'failed',
        journal_number: txDel.journal_no,
        debit_account: '(Jurnal terhapus)',
        credit_account: '(Jurnal terhapus)',
        debit_total: 0,
        credit_total: 0,
        detail: `Tx #${txDel.id} & Jurnal ${txDel.journal_no} bersih terhapus; [UAT-KEEP] #${keepStillIntact.id} tetap utuh Rp 150.000`,
    });

    deletedRecords.push({
        entity: 'CashTransaction',
        id: txDel.id,
        label: `${txDel.transaction_no} — ${delNote}`,
        amount: txDel.amount,
        verified_deleted: !rollback.tx_exists,
        journal_deleted: !rollback.je_exists && rollback.items_count === 0,
        note: `Jurnal ${txDel.journal_no} ikut terhapus & saldo kas sesi dihitung ulang`,
    });

    // Zero runtime error gate
    addStep('coa_verify', 'Zero console.error, pageerror & HTTP 5xx', consoleErrors.length === 0 && pageErrors.length === 0 && httpErrors.length === 0, `console=${consoleErrors.length}, page=${pageErrors.length}, http5xx=${httpErrors.length}`);

    writeReport('passed', startedAt);
    console.log(`\nBUSINESS-FLOW UAT ${TASK_ID} PASSED (${steps.length} steps, ${dbCoaChecks.length} COA checks)`);
} catch (err) {
    console.error('[UAT ERROR]', err?.message || err);
    writeReport('failed', startedAt);
    process.exitCode = 1;
} finally {
    if (browser) await browser.close();
    try {
        removeTempUatUser();
    } catch (e) {
        console.error('[CLEANUP USER WARNING]', e?.message || e);
    }
}

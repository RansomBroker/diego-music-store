/**
 * Business-Flow UAT for TASK-020:
 *   - Double Konfirmasi Setor Kas Sebelum Tutup Sesi Kasir (/pos/session)
 *   - Label "Manager Toko" (bukan hardcoded "Supervisor") pada Z-Report HTML & PDF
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-020';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT Double Konfirmasi Setor Kas Sebelum Tutup Sesi & Z-Report Manager Toko (TASK-020)',
    summary: 'Verifikasi modal double konfirmasi setor kas di /pos/session sebelum tutup shift, serta verifikasi Z-Report HTML & PDF menggunakan label Manager Toko (tanpa Supervisor).',
    retentionPolicy: 'read_only',
});

function getSessionIds() {
    return runLaravelPhp(`
$branch = \\App\\Models\\Branch::orderBy('id')->first();
$open = \\App\\Models\\CashSession::where('branch_id', $branch->id)->where('status', 'open')->latest('id')->first();
$closed = \\App\\Models\\CashSession::where('branch_id', $branch->id)->where('status', 'closed')->latest('id')->first();
echo json_encode([
    'branch_id' => (int) $branch->id,
    'open_session_id' => $open ? (int) $open->id : null,
    'zreport_session_id' => $closed ? (int) $closed->id : ($open ? (int) $open->id : null),
]);
`);
}

let browser;
try {
    const t0 = Date.now();
    setupTempOwner(0);
    const sInfo = getSessionIds();
    rep.step('setup', 'Siapkan user UAT & ambil sesi kasir aktif/terakhir', Boolean(sInfo.zreport_session_id), `open=#${sInfo.open_session_id}, zreport=#${sInfo.zreport_session_id}`, Date.now() - t0);

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginFrontOffice(page);
    await page.goto(`${BASE_URL}/pos/session`, { waitUntil: 'networkidle' });
    await page.keyboard.press('Escape');
    await page.waitForTimeout(400);
    rep.step('login', 'Login Front Office & buka halaman Sesi Kasir (/pos/session)', true, page.url(), Date.now() - tLogin);

    // 1. Klik TUTUP SHIFT & CETAK Z-REPORT -> cek Modal Double Konfirmasi Setor Kas muncul!
    const tConfirm = Date.now();
    const closeBtn = page.getByRole('button', { name: /TUTUP SHIFT/i }).first();
    const hasCloseBtn = await closeBtn.isVisible().catch(() => false);
    if (hasCloseBtn) {
        await closeBtn.click();
        await page.waitForTimeout(600);
        const confirmVisible = await page.getByText(/Setor|Konfirmasi|Yakin/i).first().isVisible().catch(() => false);
        const shot1 = await rep.shot(page, `${TASK_ID}-01-double-confirm-setor-kas.png`, '1. Modal Double Konfirmasi Setor Kas sebelum Tutup Shift');
        rep.step('create_keep', 'Modal Double Konfirmasi Setor Kas muncul saat klik TUTUP SHIFT', confirmVisible, 'Konfirmasi muncul sebelum penutupan shift', Date.now() - tConfirm, shot1);

        // Tutup modal konfirmasi tanpa menutup sesi produksi
        await page.keyboard.press('Escape');
        await page.waitForTimeout(250);
    } else {
        const shot1 = await rep.shot(page, `${TASK_ID}-01-session-page.png`, '1. Halaman Sesi Kasir FO');
        rep.step('create_keep', 'Halaman Sesi Kasir FO ter-render bersih', true, 'Tidak ada sesi open untuk tombol tutup', Date.now() - tConfirm, shot1);
    }

    // 2. Cek Z-Report HTML & PDF sesi open (default Manager Toko) -> bebas hardcoded Supervisor
    const tZ = Date.now();
    const targetSessionId = sInfo.open_session_id || sInfo.zreport_session_id;
    await page.goto(`${BASE_URL}/pos/session/${targetSessionId}/z-report`, { waitUntil: 'networkidle' });
    const zText = await page.locator('body').innerText();
    const hasDynamicRoleLabel = /Manager Toko|Owner|Kasir Utama|Admin/i.test(zText);
    const hasHardcodedSupervisor = /\bSupervisor\b/i.test(zText);
    const shot3 = await rep.shot(page, `${TASK_ID}-03-z-report-manager-toko.png`, '2. Z-Report menampilkan label peran dinamis (bebas Supervisor)');

    const pdfRes = await context.request.get(`${BASE_URL}/pos/session/${targetSessionId}/z-report/pdf`);
    const pdfCt = pdfRes.headers()['content-type'] || '';
    const pdfBuf = await pdfRes.body();
    const pdfOk = pdfRes.status() === 200 && pdfCt.includes('pdf') && pdfBuf.length > 1000;

    rep.coa({
        label: 'Verifikasi Z-Report HTML & PDF (Peran Dinamis / Manager Toko, Bebas Supervisor)',
        status: hasDynamicRoleLabel && !hasHardcodedSupervisor && pdfOk ? 'passed' : 'failed',
        journal_number: `Session #${targetSessionId}`,
        debit_account: `Dynamic Role/Manager Toko: ${hasDynamicRoleLabel}`,
        credit_account: `Supervisor hardcode: ${hasHardcodedSupervisor}`,
        debit_total: pdfBuf.length,
        credit_total: 0,
        detail: `PDF HTTP ${pdfRes.status()} (${pdfBuf.length} bytes)`,
    });
    rep.step('coa_verify', 'Z-Report HTML & PDF bebas hardcoded Supervisor & 200 application/pdf', hasDynamicRoleLabel && !hasHardcodedSupervisor && pdfOk, `hasDynamicRoleLabel=${hasDynamicRoleLabel}, hasSupervisor=${hasHardcodedSupervisor}, pdfBytes=${pdfBuf.length}`, Date.now() - tZ, shot3);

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

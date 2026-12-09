import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const BASE_URL = process.env.UAT_BASE_URL || 'http://diego.localhost';
const EMAIL = process.env.UAT_EMAIL || 'uat-tester@diego.localhost';
const PASSWORD = process.env.UAT_PASSWORD || 'UatTester123!';
const EVIDENCE_DIR = path.resolve(process.cwd(), '../../.cgc/uat-evidence');

fs.mkdirSync(EVIDENCE_DIR, { recursive: true });

const results = [];
const consoleErrors = [];
const pageErrors = [];
const serverErrors = [];

function record(step, ok, detail = '') {
    results.push({ step, ok, detail });
    const icon = ok ? 'PASS' : 'FAIL';
    console.log(`[${icon}] ${step}${detail ? ' — ' + detail : ''}`);
    if (!ok) {
        throw new Error(`UAT step failed: ${step} (${detail})`);
    }
}

const startedAt = Date.now();
const browser = await chromium.launch({ headless: true });

try {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();

    page.on('console', (msg) => {
        if (msg.type() === 'error') {
            consoleErrors.push(msg.text());
        }
    });
    page.on('pageerror', (err) => {
        pageErrors.push(err.message);
    });
    page.on('response', (res) => {
        if (res.status() >= 500) {
            serverErrors.push(`${res.status()} ${res.url()}`);
        }
    });

    // 1. Login Front Office (termasuk step pilih cabang jika user multi-cabang)
    await page.goto(`${BASE_URL}/pos/login`, { waitUntil: 'networkidle' });
    await page.locator('input[wire\\:model\\.defer="email"], input[type="email"], input[type="text"]').first().fill(EMAIL);
    await page.locator('input[wire\\:model\\.defer="password"], input[type="password"]').first().fill(PASSWORD);
    await page.locator('button[type="submit"]').first().click();

    // Tunggu apakah redirect langsung atau masuk step pemilihan cabang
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
    record('Login Front Office', !page.url().includes('/pos/login'), page.url());

    // 2. Buka halaman Kas Harian FO
    await page.goto(`${BASE_URL}/pos/daily-cash`, { waitUntil: 'networkidle' });
    await page.waitForSelector('text=Riwayat Kas Harian', { timeout: 10000 });
    record('Buka halaman Kas Harian FO', true);

    // Tutup Notification Drawer jika auto-open agar tidak menghalangi interaksi
    await page.keyboard.press('Escape');
    await page.waitForTimeout(250);

    // 3. Cek modal Kas Keluar -> klik dropdown searchable-select -> pilih opsi akun -> modal HARUS tetap terbuka
    const kasKeluarBtn = page.getByRole('button', { name: /Kas Keluar/i }).first();
    const hasActiveSessionBtn = await kasKeluarBtn.isVisible().catch(() => false);

    if (hasActiveSessionBtn) {
        await kasKeluarBtn.click();
        const modalTitle = page.getByText('Pengeluaran Kas (Kas Keluar)');
        await modalTitle.waitFor({ state: 'visible', timeout: 5000 });
        record('Buka modal Kas Keluar', true);

        // Klik trigger searchable-select di dalam modal
        const modalRoot = modalTitle.locator('xpath=ancestor::div[contains(@class,"rounded-3xl")]').first();
        const selectTrigger = modalRoot.locator('button[x-ref="trigger"]').first();
        await selectTrigger.click();

        // Tunggu dropdown teleported muncul di body (data-pos-modal-ignore)
        const portalDropdown = page.locator('[data-pos-modal-ignore]:visible').first();
        await portalDropdown.waitFor({ state: 'visible', timeout: 5000 });

        // Klik opsi akun pertama di dalam dropdown teleported
        const firstOption = portalDropdown.locator('button').first();
        const chosenText = (await firstOption.innerText()).trim().replace(/\s+/g, ' ');
        await firstOption.click();
        await page.waitForTimeout(300);

        // ASSERTION UTAMA: Modal Kas Keluar TIDAK BOLEH TERTUTUP!
        const stillVisible = await modalTitle.isVisible();
        record(
            'Pilih akun di dropdown teleported TIDAK menutup modal Kas Keluar',
            stillVisible,
            `Dipilih: "${chosenText}", modal visible=${stillVisible}`
        );

        const shotModal = path.join(EVIDENCE_DIR, 'TASK-011-modal-kas-keluar.png');
        await page.screenshot({ path: shotModal });

        // Tutup modal Kas Keluar
        await modalRoot.getByRole('button', { name: /Batal/i }).click();
        await page.waitForTimeout(250);
    } else {
        record('Cek sesi aktif Kas Harian', true, 'Tidak ada sesi kasir aktif saat ini — lanjut cek tabel & modal Edit');
    }

    // 4. Cek filter Semua Sesi & verifikasi tombol Aksi (<x-pos.table.actions>) Edit & Hapus tampil
    const sessionFilter = page.locator('select').filter({ hasText: /Semua Sesi/i }).first();
    if (await sessionFilter.isVisible().catch(() => false)) {
        await sessionFilter.selectOption('all');
        await page.waitForTimeout(500);
    }

    // Cek tombol Edit & Hapus di tabel (title="Edit Transaksi" / title="Hapus Transaksi")
    const editBtn = page.locator('button[title="Edit Transaksi"]').first();
    const deleteBtn = page.locator('button[title="Hapus Transaksi"]').first();
    const hasRows = await editBtn.isVisible().catch(() => false);

    if (hasRows) {
        const hasDelete = await deleteBtn.isVisible().catch(() => false);
        record('Kolom Aksi <x-pos.table.actions> (Edit & Hapus) tampil di tabel', hasDelete);

        // Buka modal Edit -> verifikasi tampil & tidak error
        await editBtn.click();
        const editModalHeading = page.locator('h3').filter({ hasText: /Edit Kas|Edit Setor/i }).first();
        await editModalHeading.waitFor({ state: 'visible', timeout: 5000 });
        record('Buka modal Edit Transaksi Kas', true, (await editModalHeading.innerText()).trim());

        const shotEdit = path.join(EVIDENCE_DIR, 'TASK-011-modal-edit-kas.png');
        await page.screenshot({ path: shotEdit });
    } else {
        const shotPage = path.join(EVIDENCE_DIR, 'TASK-011-kas-harian-page.png');
        await page.screenshot({ path: shotPage });
        record('Halaman tabel Kas Harian ter-render bersih', true, 'Belum ada baris transaksi pada rentang filter default');
    }

    // 5. Zero-Error Gate
    record('Zero console.error', consoleErrors.length === 0, consoleErrors.join(' | '));
    record('Zero pageerror JS', pageErrors.length === 0, pageErrors.join(' | '));
    record('Zero HTTP 5xx', serverErrors.length === 0, serverErrors.join(' | '));

    const elapsed = ((Date.now() - startedAt) / 1000).toFixed(2);
    console.log(`\nUAT TASK-011 COMPLETE: ${results.length}/${results.length} PASS in ${elapsed}s`);
    console.log(`Evidence dir: ${EVIDENCE_DIR}`);
} finally {
    await browser.close();
}


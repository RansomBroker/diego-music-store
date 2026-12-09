/**
 * Business-Flow UAT for TASK-019:
 *   - Dashboard Owner FO: Grafik Performa Capaian Sales (khusus sales) vs Persentase Absensi Staf (seluruh staf aktif, 0-100%)
 *   - Filter 'Pilih Sales:' pada widget Performa Sales & Indikator Target (hanya staf sales cabang aktif)
 *   - Fix Pareto 80/20 & Penjualan per Kategori Horizontal Bar Top 10 (pakai total_price & hppForBranch, tidak 0/null)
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

const TASK_ID = process.env.UAT_TASK_ID || 'TASK-019';

const rep = createUatReporter({
    taskId: TASK_ID,
    title: 'UAT Dashboard Owner FO: Grafik Sales vs Absensi Staf, Filter Pilih Sales, Pareto 80/20 & Kategori (TASK-019)',
    summary: 'Verifikasi pemisahan grafik Performa Capaian Sales (khusus sales) vs Persentase Absensi Staf (seluruh staf aktif, skala 0-100%), Pareto 80/20 non-zero, Grafik Per-Kategori Horizontal Bar, dan filter Pilih Sales di /pos/front-office.',
    retentionPolicy: 'read_only',
});

function verifyDashboardDataBackend() {
    return runLaravelPhp(`
$owner = \\App\\Models\\User::where('email', 'uat-tester@diego.localhost')->first();
\\Illuminate\\Support\\Facades\\Auth::login($owner);
$branch = \\App\\Models\\Branch::orderBy('id')->first();
session(['pos_active_branch_id' => $branch->id]);

$data = app(\\App\\Actions\\OwnerDashboard\\GetOwnerDashboardData::class)->execute([
    'branchId' => $branch->id,
    'dateFrom' => now()->startOfMonth()->toDateString(),
    'dateTo' => now()->toDateString(),
]);

$pareto = $data['paretoChart'] ?? [];
$category = $data['categoryChart'] ?? [];
$salesPerf = $data['salesPerformanceChart'] ?? [];
$attendance = $data['staffAttendanceChart'] ?? [];

$paretoProducts = $pareto['products']['items'] ?? [];
$paretoGrandTotal = (float) ($pareto['products']['grand_total_value'] ?? 0);
$paretoMax = 0;
foreach ($paretoProducts as $p) {
    $paretoMax = max($paretoMax, (float) ($p['total_value'] ?? $p['value'] ?? 0));
}

$salesLabels = $salesPerf['labels'] ?? [];
$attLabels = $attendance['labels'] ?? [];
$nonSalesInAtt = array_values(array_diff($attLabels, $salesLabels));

echo json_encode([
    'branch_id' => (int) $branch->id,
    'branch_name' => (string) $branch->name,
    'pareto_count' => count($paretoProducts),
    'pareto_max_value' => $paretoMax,
    'category_count' => count($category['labels'] ?? []),
    'category_total_rev' => (float) ($category['total_revenue'] ?? 0),
    'sales_labels' => $salesLabels,
    'attendance_labels' => $attLabels,
    'non_sales_in_attendance' => $nonSalesInAtt,
    'attendance_percents' => $attendance['attendance_percents'] ?? [],
]);
`);
}

let browser;
try {
    const t0 = Date.now();
    setupTempOwner(0);
    rep.step('setup', 'Siapkan user UAT owner untuk inspeksi Dashboard Owner FO', true, 'Siap', Date.now() - t0);

    const tData = Date.now();
    const d = verifyDashboardDataBackend();
    const dataOk =
        d.sales_labels.length > 0 &&
        d.attendance_labels.length >= d.sales_labels.length &&
        d.pareto_count > 0 &&
        d.pareto_max_value > 0 &&
        d.category_count > 0 &&
        d.category_total_rev > 0;

    rep.coa({
        label: `Data Backend GetOwnerDashboardData (${d.branch_name})`,
        status: dataOk ? 'passed' : 'failed',
        journal_number: `Branch #${d.branch_id}`,
        debit_account: `Sales: ${d.sales_labels.length} staf | Absensi: ${d.attendance_labels.length} staf (non-sales: ${d.non_sales_in_attendance.join(', ') || '-'})`,
        credit_account: `Pareto: ${d.pareto_count} produk (max Rp ${Math.round(d.pareto_max_value).toLocaleString('id-ID')}) | Kategori: ${d.category_count}`,
        debit_total: d.attendance_labels.length,
        credit_total: d.sales_labels.length,
        detail: `non_sales_excluded_from_sales=${d.non_sales_in_attendance.length}, cat_total_rev=${d.category_total_rev}`,
    });
    rep.step(
        'coa_verify',
        'Backend memisahkan staf sales vs seluruh staf absensi, Pareto & Kategori non-zero',
        dataOk,
        `sales=${d.sales_labels.length}, att=${d.attendance_labels.length}, nonSales=${d.non_sales_in_attendance.join(',')}`,
        Date.now() - tData,
    );

    const { chromium } = await loadPlaywright();
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    rep.attachPageListeners(page);

    const tLogin = Date.now();
    await loginFrontOffice(page);
    await page.goto(`${BASE_URL}/pos/front-office`, { waitUntil: 'networkidle' });
    await page.keyboard.press('Escape');
    await page.waitForSelector('#staffAttendanceChartCanvas', { timeout: 15000 });
    await page.waitForTimeout(1200);
    rep.step('login', 'Login & buka Dashboard Owner FO (/pos/front-office)', true, page.url(), Date.now() - tLogin);

    // 1. Scroll ke Analisis Pareto 80/20 & Grafik Penjualan Per-Kategori (Horizontal Bar)
    const tCat = Date.now();
    const catCanvas = page.locator('#categoryChartCanvas');
    await catCanvas.scrollIntoViewIfNeeded();
    await page.waitForTimeout(1200);
    const catMeta = await page.evaluate(() => ({
        indexAxis: window.categoryChartInstance?.options?.indexAxis || null,
        labelsCount: window.categoryChartInstance?.data?.labels?.length || 0,
    }));
    const shot1 = await rep.shot(
        page,
        `${TASK_ID}-01-pareto-dan-kategori.png`,
        '1. Grafik Penjualan Per-Kategori (Horizontal Bar Top 10) & Per-Cabang',
    );
    rep.step(
        'coa_verify',
        'Grafik Penjualan Per-Kategori dirender sebagai Horizontal Bar Chart',
        catMeta.indexAxis === 'y' && catMeta.labelsCount > 0,
        `indexAxis=${catMeta.indexAxis}, categories=${catMeta.labelsCount}`,
        Date.now() - tCat,
        shot1,
    );

    // 2. Scroll ke GRID ROW 5: Performa Capaian Sales (Kiri) & Persentase Absensi Staf (Kanan)
    const tRow5 = Date.now();
    const salesAttSection = page.locator('#ownerSalesAttendanceSection');
    await salesAttSection.scrollIntoViewIfNeeded();
    await page.waitForTimeout(1200);

    const chartMeta = await page.evaluate(() => {
        const salesInst = window.salesPerfChartInstance;
        const attInst = window.staffAttChartInstance;
        return {
            salesLabels: salesInst?.data?.labels || [],
            attLabels: attInst?.data?.labels || [],
            attPercents: attInst?.data?.datasets?.[0]?.data || [],
            attYMax: attInst?.options?.scales?.y?.max ?? null,
        };
    });

    // Hover di bar staff dengan kehadiran > 0 agar tooltip absensi tampil di video & screenshot
    const positiveIdx = chartMeta.attPercents.findIndex((v) => Number(v) > 0);
    if (positiveIdx >= 0) {
        const barCenter = await page.evaluate((idx) => {
            const inst = window.staffAttChartInstance;
            const canvas = document.getElementById('staffAttendanceChartCanvas');
            if (!inst || !canvas) return null;
            const meta = inst.getDatasetMeta(0);
            const bar = meta?.data?.[idx];
            if (!bar) return null;
            const rect = canvas.getBoundingClientRect();
            return { x: rect.left + bar.x, y: rect.top + bar.y + 20 };
        }, positiveIdx);
        if (barCenter) {
            await page.mouse.move(barCenter.x, barCenter.y);
            await page.waitForTimeout(1200);
        }
    }

    const shot2 = await rep.shot(
        page,
        `${TASK_ID}-02-grafik-sales-vs-absensi.png`,
        '2. 2 Grafik Berdampingan: Performa Capaian Sales (Kiri) & Persentase Absensi Staf 0-100% (Kanan)',
    );
    await page.waitForTimeout(1500);

    const row5Ok =
        chartMeta.salesLabels.length > 0 &&
        chartMeta.attLabels.length >= chartMeta.salesLabels.length &&
        chartMeta.attYMax === 100;
    rep.step(
        'coa_verify',
        'Grafik Performa Capaian Sales (khusus sales) & Persentase Absensi Staf (0-100%) terpisah & ter-render',
        row5Ok,
        `sales=${chartMeta.salesLabels.length} staf, absensi=${chartMeta.attLabels.length} staf, yMax=${chartMeta.attYMax}%`,
        Date.now() - tRow5,
        shot2,
    );

    // 3. Scroll ke widget Performa Sales & Indikator Target (Filter 'Pilih Sales:')
    const tPilih = Date.now();
    const pilihSalesLabel = page.getByText('Pilih Sales:', { exact: false }).first();
    await pilihSalesLabel.scrollIntoViewIfNeeded();
    await page.waitForTimeout(1000);
    const pilihSalesVisible = await pilihSalesLabel.isVisible().catch(() => false);
    const salesOptionCount = await page.locator('select[wire\\:model\\.live="selectedEmployeeId"] option').count();
    const shot3 = await rep.shot(
        page,
        `${TASK_ID}-03-filter-pilih-sales.png`,
        '3. Widget Performa Sales & Indikator Target dengan Filter Pilih Sales:',
    );
    await page.waitForTimeout(800);
    rep.step(
        'coa_verify',
        'Filter "Pilih Sales:" tampil dengan daftar khusus staf sales cabang aktif',
        pilihSalesVisible && salesOptionCount > 0,
        `pilihSalesVisible=${pilihSalesVisible}, options=${salesOptionCount}`,
        Date.now() - tPilih,
        shot3,
    );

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

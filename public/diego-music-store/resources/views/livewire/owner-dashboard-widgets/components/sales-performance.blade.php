<!-- GRID ROW 5: 2 Grafik Berdampingan — Performa Capaian Sales (Kiri) & Persentase Absensi Staf (Kanan) -->
@php
    $salesCount = count($salesPerformanceChart['labels'] ?? []);
    $attPercents = $staffAttendanceChart['attendance_percents'] ?? [];
    $attStaffCount = count($staffAttendanceChart['labels'] ?? []);
    $avgAttPercent = $attStaffCount > 0 ? round(array_sum($attPercents) / $attStaffCount, 1) : 0;
@endphp
<div id="ownerSalesAttendanceSection" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Grafik 1: Performa Capaian Sales (Khusus Staf Sales) -->
    <div class="bg-slate-50 dark:bg-slate-800/80 p-5 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 transition">
        <div class="flex items-start justify-between gap-2 mb-4">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <i class="ph-bold ph-chart-bar text-emerald-600 dark:text-emerald-400"></i> Performa Capaian Sales
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Khusus staf sales — capaian omzet vs target periode terpilih</p>
            </div>
            <span class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                {{ $salesCount }} Staf Sales
            </span>
        </div>
        @if(empty($salesPerformanceChart['labels'] ?? []))
            <div class="h-64 flex flex-col items-center justify-center text-slate-400 text-xs">
                <i class="ph-duotone ph-users-three text-3xl mb-2"></i>
                <span>Belum ada data staf sales pada cabang/periode ini.</span>
            </div>
        @else
            <div class="h-64">
                <canvas id="salesPerformanceChartCanvas"></canvas>
            </div>
        @endif
    </div>

    <!-- Grafik 2: Persentase Absensi Staf (Seluruh Staf Aktif Cabang) -->
    <div class="bg-slate-50 dark:bg-slate-800/80 p-5 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 transition">
        <div class="flex items-start justify-between gap-2 mb-4">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <i class="ph-bold ph-user-check text-blue-600 dark:text-blue-400"></i> Persentase Absensi Staf
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Tingkat kehadiran seluruh staf aktif cabang (periode {{ $staffAttendanceChart['total_days'] ?? 1 }} hari)</p>
            </div>
            <span class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                {{ $attStaffCount }} Staf • Avg {{ $avgAttPercent }}%
            </span>
        </div>
        @if(empty($staffAttendanceChart['labels'] ?? []))
            <div class="h-64 flex flex-col items-center justify-center text-slate-400 text-xs">
                <i class="ph-duotone ph-calendar-x text-3xl mb-2"></i>
                <span>Belum ada data staf aktif pada cabang ini.</span>
            </div>
        @else
            <div class="h-64">
                <canvas id="staffAttendanceChartCanvas"></canvas>
            </div>
        @endif
    </div>
</div>

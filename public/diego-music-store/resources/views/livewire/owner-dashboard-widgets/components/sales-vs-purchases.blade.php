<!-- Grafik Penjualan vs Pembelian -->
<div class="bg-slate-50 dark:bg-slate-800/80 p-5 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 transition h-full flex flex-col justify-between">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                <i class="ph-bold ph-chart-line-up text-emerald-600 dark:text-emerald-400"></i> Penjualan vs Pembelian
            </h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Grafik area perbandingan omzet vs pasokan barang</p>
        </div>
        @if(!empty($salesVsPurchasesChart['period_label']))
            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-slate-200/70 dark:bg-slate-700/70 text-slate-600 dark:text-slate-300">
                {{ $salesVsPurchasesChart['period_label'] }}
            </span>
        @endif
    </div>
    <div class="h-64">
        <canvas id="salesVsPurchasesChartCanvas"></canvas>
    </div>
</div>

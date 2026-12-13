@if($showPurchaseHistoryModal && $selectedPurchaseVariant)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl shadow-xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden">

            {{-- Modal Header --}}
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between bg-gray-50/60 dark:bg-gray-800/40">
                <div class="flex items-center space-x-3">
                    <div class="p-2 rounded-lg bg-primary-100 dark:bg-primary-900/50 text-primary-600 dark:text-primary-400">
                        <x-heroicon-o-arrow-trending-up class="w-6 h-6" />
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 dark:text-white text-base">
                            {{ $selectedPurchaseVariant['full_name'] }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            SKU: <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $selectedPurchaseVariant['sku'] }}</span>
                            &bull; Golongan: {{ $selectedPurchaseVariant['category'] }}
                            @if(($selectedPurchaseVariant['brand'] ?? '-') !== '-')
                                &bull; Merk: {{ $selectedPurchaseVariant['brand'] }}
                            @endif
                            &bull; Cabang: <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $purchaseHistoryBranchLabel ?? 'Aktif' }}</span>
                        </p>
                    </div>
                </div>

                <button
                    wire:click="closePurchaseHistory"
                    type="button"
                    class="p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                    <x-heroicon-o-x-mark class="w-6 h-6" />
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-6 overflow-y-auto space-y-5 flex-1">
                {{-- Summary Strip --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="p-3.5 bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-xl">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 block">Stok & Harga Beli Saat Ini</span>
                        <div class="text-base font-extrabold text-gray-900 dark:text-white mt-1">
                            {{ \App\Helpers\FinancialReportHelper::formatRupiah($selectedPurchaseVariant['hpp'] ?? 0) }}
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400">
                            Stok: <strong>{{ number_format($selectedPurchaseVariant['stock'] ?? 0, 0, ',', '.') }} {{ $selectedPurchaseVariant['unit'] ?? 'Pcs' }}</strong>
                        </span>
                    </div>

                    <div class="p-3.5 bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-xl">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 block">Total Faktur Pembelian</span>
                        <div class="text-base font-extrabold text-gray-900 dark:text-white mt-1">
                            {{ number_format($purchaseHistorySummary['purchase_count'] ?? 0, 0, ',', '.') }} Faktur
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400">
                            Total Dibeli: {{ number_format($purchaseHistorySummary['total_qty_purchased'] ?? 0, 0, ',', '.') }} {{ $selectedPurchaseVariant['unit'] ?? 'Pcs' }}
                        </span>
                    </div>

                    <div class="p-3.5 bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-xl">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 block">Harga Netto Terakhir</span>
                        <div class="text-base font-extrabold text-gray-900 dark:text-white mt-1">
                            @if(($purchaseHistorySummary['latest_net_cost'] ?? null) !== null)
                                {{ \App\Helpers\FinancialReportHelper::formatRupiah($purchaseHistorySummary['latest_net_cost']) }}
                            @else
                                -
                            @endif
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400">
                            @php
                                $latestTrend = $purchaseHistorySummary['latest_trend'] ?? 'none';
                                $latestChange = (int) ($purchaseHistorySummary['latest_change'] ?? 0);
                                $latestPct = (float) ($purchaseHistorySummary['latest_change_percent'] ?? 0);
                            @endphp
                            @if($latestTrend === 'up')
                                <span class="text-rose-600 dark:text-rose-400 font-semibold">Naik {{ \App\Helpers\FinancialReportHelper::formatRupiah($latestChange) }} (+{{ number_format($latestPct, 2, ',', '.') }}%)</span>
                            @elseif($latestTrend === 'down')
                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Turun {{ \App\Helpers\FinancialReportHelper::formatRupiah(abs($latestChange)) }} ({{ number_format($latestPct, 2, ',', '.') }}%)</span>
                            @elseif($latestTrend === 'same')
                                <span class="text-gray-500">Sama dengan faktur sebelumnya</span>
                            @else
                                Tgl: {{ $purchaseHistorySummary['last_purchase_date'] ?? '-' }}
                            @endif
                        </span>
                    </div>

                    <div class="p-3.5 bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-xl">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 block">Rentang Harga Netto</span>
                        <div class="text-sm font-extrabold text-gray-900 dark:text-white mt-1">
                            @if(($purchaseHistorySummary['min_net_cost'] ?? null) !== null)
                                {{ \App\Helpers\FinancialReportHelper::formatRupiah($purchaseHistorySummary['min_net_cost']) }}
                                <span class="font-normal text-gray-400">&ndash;</span>
                                {{ \App\Helpers\FinancialReportHelper::formatRupiah($purchaseHistorySummary['max_net_cost']) }}
                            @else
                                -
                            @endif
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400">Min &ndash; Maks sepanjang periode</span>
                    </div>
                </div>

                {{-- Chronological Purchase Invoice History Table --}}
                <div class="border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-xs">
                    <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                        <h4 class="font-bold text-gray-900 dark:text-white text-xs uppercase tracking-wider flex items-center gap-x-2">
                            <x-heroicon-o-document-text class="w-4 h-4 text-primary-500" />
                            Riwayat Pergerakan Harga Beli per Faktur Pembelian
                        </h4>
                        <span class="text-xs text-gray-500">{{ count($purchaseHistoryRows) }} Faktur Tercatat</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-gray-700 dark:text-gray-300">
                            <thead class="bg-gray-100/70 dark:bg-gray-800/40 uppercase font-semibold text-gray-600 dark:text-gray-400 border-b border-gray-200 dark:border-gray-800">
                                <tr>
                                    <th class="py-2.5 px-3 whitespace-nowrap">Tanggal</th>
                                    <th class="py-2.5 px-3 whitespace-nowrap">No Faktur</th>
                                    <th class="py-2.5 px-3 whitespace-nowrap">Supplier</th>
                                    <th class="py-2.5 px-3 whitespace-nowrap text-right">Harga Beli</th>
                                    <th class="py-2.5 px-3 whitespace-nowrap text-center">Disc</th>
                                    <th class="py-2.5 px-3 whitespace-nowrap text-right">Jumlah</th>
                                    <th class="py-2.5 px-3 whitespace-nowrap text-right">Harga Netto</th>
                                    <th class="py-2.5 px-3 whitespace-nowrap text-right">Perubahan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                @forelse($purchaseHistoryRows as $entry)
                                    <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/30 transition-colors">
                                        <td class="py-2.5 px-3 whitespace-nowrap font-medium text-gray-900 dark:text-white">
                                            {{ $entry['date'] }}
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <div class="font-bold text-gray-900 dark:text-white">{{ $entry['invoice_number'] }}</div>
                                            <div class="text-[10px] text-gray-400">
                                                @if($entry['has_external_invoice'])
                                                    Ref: {{ $entry['transaction_no'] }}
                                                @endif
                                                @if(($entry['branch_name'] ?? '-') !== '-')
                                                    {{ $entry['has_external_invoice'] ? '•' : '' }} {{ $entry['branch_name'] }}
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 font-semibold text-gray-800 dark:text-gray-200">
                                            {{ $entry['supplier_name'] }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap text-gray-600 dark:text-gray-300">
                                            {{ \App\Helpers\FinancialReportHelper::formatRupiah($entry['invoice_price']) }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <span class="font-medium">{{ $entry['discount_label'] }}</span>
                                            @if(($entry['header_discount'] ?? 0) > 0)
                                                <div class="text-[10px] text-emerald-600 dark:text-emerald-400">+ Diskon Faktur</div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap font-semibold text-gray-900 dark:text-white">
                                            {{ $entry['qty_label'] }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                            <div class="font-extrabold text-primary-600 dark:text-primary-400">
                                                {{ \App\Helpers\FinancialReportHelper::formatRupiah($entry['net_unit_cost']) }}
                                            </div>
                                            @if(($entry['shipping_share'] ?? 0) > 0 || ($entry['tax_amount'] ?? 0) > 0)
                                                <div class="text-[10px] text-gray-400">
                                                    Termasuk
                                                    @if(($entry['shipping_share'] ?? 0) > 0)
                                                        ongkir {{ \App\Helpers\FinancialReportHelper::formatRupiah($entry['shipping_share']) }}
                                                    @endif
                                                    @if(($entry['shipping_share'] ?? 0) > 0 && ($entry['tax_amount'] ?? 0) > 0)
                                                        &amp;
                                                    @endif
                                                    @if(($entry['tax_amount'] ?? 0) > 0)
                                                        PPN {{ \App\Helpers\FinancialReportHelper::formatRupiah($entry['tax_amount']) }}
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                            @if($entry['trend'] === 'up')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                                    +{{ \App\Helpers\FinancialReportHelper::formatRupiah($entry['price_change']) }} ({{ number_format($entry['price_change_percent'], 1, ',', '.') }}%)
                                                </span>
                                            @elseif($entry['trend'] === 'down')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                    -{{ \App\Helpers\FinancialReportHelper::formatRupiah(abs($entry['price_change'])) }} ({{ number_format($entry['price_change_percent'], 1, ',', '.') }}%)
                                                </span>
                                            @elseif($entry['trend'] === 'same')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                                    Tetap
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">
                                                    Faktur Awal
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-8 text-center text-gray-400 text-xs">
                                            Belum ada faktur pembelian berstatus posted untuk barang ini pada cabang/filter yang dipilih.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800 flex justify-end bg-gray-50/50 dark:bg-gray-800/40">
                <button
                    wire:click="closePurchaseHistory"
                    type="button"
                    class="px-4 py-2 text-xs font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endif


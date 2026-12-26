<!-- Table Card (Dynamic per View Mode) -->
<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 font-bold text-sm text-slate-900 dark:text-white flex justify-between items-center">
        <span>
            @if ($viewMode === 'detail')
                Detail Transaksi Penjualan Harian (Per Barang)
            @elseif ($viewMode === 'per_day')
                Ringkasan Penjualan Per Hari
            @elseif ($viewMode === 'per_nota')
                Ringkasan Penjualan Per Nota / Invoice
            @elseif ($viewMode === 'top_selling')
                Laporan Produk Terlaris (Top Selling)
            @endif
        </span>
        <span class="text-sm text-slate-400 font-normal uppercase">Mode: {{ str_replace('_', ' ', $viewMode) }}</span>
    </div>

    <x-pos.table.container>
        <x-pos.table :data-custom-stripe="$viewMode === 'detail' ? 'true' : null">
            @if ($viewMode === 'detail')
                <thead class="bg-slate-50 dark:bg-slate-800/40 border-b border-slate-400 dark:border-slate-600 text-slate-700 dark:text-slate-200 font-medium">
                    <tr class="divide-x divide-slate-400 dark:divide-slate-600">
                        <x-pos.table.th sortable field="invoice_date" sortField="invoice_date" :sortDirection="$sortOrder === 'oldest' ? 'asc' : 'desc'">Tanggal &amp; Jam</x-pos.table.th>
                        <x-pos.table.th>Kategori Jual</x-pos.table.th>
                        <x-pos.table.th>No. Invoice</x-pos.table.th>
                        <x-pos.table.th>Pelanggan</x-pos.table.th>
                        <x-pos.table.th>Catatan / Note</x-pos.table.th>
                        <x-pos.table.th>Kasir</x-pos.table.th>
                        <x-pos.table.th>Sales</x-pos.table.th>
                        <x-pos.table.th>Jenis Bayar</x-pos.table.th>
                        <x-pos.table.th>Kode Barang</x-pos.table.th>
                        <x-pos.table.th>Nama Barang</x-pos.table.th>
                        <x-pos.table.th class="text-center">Jlh / Qty</x-pos.table.th>
                        <x-pos.table.th class="text-right">Harga Satuan</x-pos.table.th>
                        <x-pos.table.th class="text-right">Diskon Item</x-pos.table.th>
                        <x-pos.table.th class="text-right">PPN / Pajak</x-pos.table.th>
                        <x-pos.table.th class="text-right">Subtotal</x-pos.table.th>
                        <x-pos.table.th class="text-right">Grand Total</x-pos.table.th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-400 dark:divide-slate-600">
                    @php
                        $invoiceGroupIndex = 0;
                    @endphp
                    @forelse ($paginatedReportData['paginated_items'] ?? [] as $item)
                        @php
                            if (!empty($item['is_first_item'])) {
                                $invoiceGroupIndex++;
                            }
                            $isStripeRow = ($invoiceGroupIndex % 2) === 0;
                            $stripeBgClass = $isStripeRow
                                ? 'bg-slate-50/90 dark:bg-slate-800/45'
                                : 'bg-white dark:bg-slate-900';
                            $invoiceRowBorder = (!empty($item['is_first_item']) && !$loop->first)
                                ? '!border-t !border-slate-400 dark:!border-slate-600'
                                : '';
                        @endphp
                        <x-pos.table.tr class="align-top {{ $stripeBgClass }} hover:!bg-blue-50/80 dark:hover:!bg-slate-700/60 transition-colors {{ $invoiceRowBorder }}">
                            @if (!empty($item['is_first_item']))
                                <x-pos.table.td rowspan="{{ $item['rowspan'] }}" class="font-bold text-slate-900 dark:text-white whitespace-nowrap border-r border-slate-400 dark:border-slate-600 align-top">
                                    {{ $item['invoice_date'] }}
                                    @if (!empty($item['invoice_time']))
                                        <span class="block mt-0.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ $item['invoice_time'] }}</span>
                                    @endif
                                </x-pos.table.td>
                                <x-pos.table.td rowspan="{{ $item['rowspan'] }}" class="font-bold text-slate-900 dark:text-white whitespace-nowrap border-r border-slate-400 dark:border-slate-600 align-top">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-bold text-slate-800 dark:text-slate-200">{{ $item['sale_category'] }}</span>
                                </x-pos.table.td>
                                <x-pos.table.td rowspan="{{ $item['rowspan'] }}" class="font-bold text-primary dark:text-blue-400 whitespace-nowrap border-r border-slate-400 dark:border-slate-600 align-top">
                                    {{ $item['invoice_number'] }}
                                </x-pos.table.td>
                                <x-pos.table.td rowspan="{{ $item['rowspan'] }}" class="font-bold text-slate-900 dark:text-white whitespace-nowrap border-r border-slate-400 dark:border-slate-600 align-top">
                                    {{ $item['customer_name'] }}
                                </x-pos.table.td>
                                <x-pos.table.td rowspan="{{ $item['rowspan'] }}" class="font-bold text-slate-800 dark:text-slate-200 italic whitespace-normal border-r border-slate-400 dark:border-slate-600 align-top" style="min-width: 180px; max-width: 260px; overflow-wrap: anywhere;">
                                    {{ $item['notes'] }}
                                </x-pos.table.td>
                                <x-pos.table.td rowspan="{{ $item['rowspan'] }}" class="font-bold text-slate-900 dark:text-white whitespace-nowrap border-r border-slate-400 dark:border-slate-600 align-top">
                                    {{ $item['cashier_name'] }}
                                </x-pos.table.td>
                                <x-pos.table.td rowspan="{{ $item['rowspan'] }}" class="font-bold text-slate-900 dark:text-white whitespace-nowrap border-r border-slate-400 dark:border-slate-600 align-top">
                                    {{ $item['sales_rep_name'] }}
                                </x-pos.table.td>
                                <x-pos.table.td rowspan="{{ $item['rowspan'] }}" class="font-bold text-slate-900 dark:text-white whitespace-nowrap border-r border-slate-400 dark:border-slate-600 align-top">
                                    {{ $item['payment_method'] }}
                                </x-pos.table.td>
                            @endif
                            <x-pos.table.td class="font-bold text-slate-800 dark:text-slate-200 whitespace-nowrap border-r border-slate-400 dark:border-slate-600">{{ $item['sku'] }}</x-pos.table.td>
                            <x-pos.table.td class="font-bold text-slate-900 dark:text-white whitespace-normal border-r border-slate-400 dark:border-slate-600" style="min-width: 220px; max-width: 340px; overflow-wrap: anywhere;">
                                <div>
                                    {{ $item['product_name'] }}
                                    @if (!empty($item['operational_type_label']))
                                        <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-700 text-[10px] font-bold">
                                            {{ $item['operational_type_label'] }}
                                        </span>
                                    @endif
                                </div>
                                @if (!empty($item['item_sales_rep_name']))
                                    <div class="mt-0.5 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">
                                        Sales : {{ $item['item_sales_rep_name'] }}
                                    </div>
                                @endif
                            </x-pos.table.td>
                            <x-pos.table.td class="text-center font-bold text-slate-900 dark:text-white whitespace-nowrap border-r border-slate-400 dark:border-slate-600">{{ $item['quantity'] }}</x-pos.table.td>
                            <x-pos.table.td class="text-right font-bold text-slate-900 dark:text-white whitespace-nowrap border-r border-slate-400 dark:border-slate-600">
                                @if (!empty($item['is_censored']))
                                    ****
                                @elseif (!empty($item['operational_type_label']))
                                    <span class="line-through text-slate-400">Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</span>
                                @else
                                    Rp {{ number_format($item['unit_price'], 0, ',', '.') }}
                                @endif
                            </x-pos.table.td>
                            <x-pos.table.td class="text-right font-bold text-rose-600 dark:text-rose-400 whitespace-nowrap border-r border-slate-400 dark:border-slate-600">{{ !empty($item['is_censored']) ? '****' : 'Rp ' . number_format($item['discount_amount'], 0, ',', '.') }}</x-pos.table.td>
                            @if (!empty($item['is_first_item']))
                                <x-pos.table.td rowspan="{{ $item['rowspan'] }}" class="text-right font-bold text-blue-600 dark:text-blue-400 whitespace-nowrap border-r border-slate-400 dark:border-slate-600 align-top">
                                    {{ !empty($item['is_censored']) ? '****' : 'Rp ' . number_format($item['tax_amount'], 0, ',', '.') }}
                                </x-pos.table.td>
                            @endif
                            <x-pos.table.td data-keep-border-r="true" class="text-right font-bold {{ !empty($item['operational_type_label']) ? 'text-purple-600 dark:text-purple-400' : 'text-emerald-600 dark:text-emerald-400' }} whitespace-nowrap border-r border-slate-400 dark:border-slate-600">
                                @if (!empty($item['is_censored']))
                                    ****
                                @elseif (!empty($item['operational_type_label']))
                                    Rp 0
                                @else
                                    Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                @endif
                            </x-pos.table.td>
                            @if (!empty($item['is_first_item']))
                                <x-pos.table.td rowspan="{{ $item['rowspan'] }}" class="text-right font-extrabold text-emerald-700 dark:text-emerald-400 whitespace-nowrap border-l border-slate-400 dark:border-slate-600 align-top">
                                    {{ !empty($item['is_censored']) ? '****' : 'Rp ' . number_format($item['grand_total'] ?? $item['subtotal'], 0, ',', '.') }}
                                </x-pos.table.td>
                            @endif
                        </x-pos.table.tr>
                    @empty
                        <x-pos.table.empty colspan="16" icon="ph-receipt" message="Belum ada transaksi penjualan harian pada periode ini." />
                    @endforelse
                </tbody>
            @elseif ($viewMode === 'per_day')
                <thead class="bg-slate-50 dark:bg-slate-800/40 border-b border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 font-medium">
                    <tr>
                        <x-pos.table.th sortable field="invoice_date" sortField="invoice_date" :sortDirection="$sortOrder === 'oldest' ? 'asc' : 'desc'">Tanggal</x-pos.table.th>
                        <x-pos.table.th class="text-center">Jumlah Nota / Transaksi</x-pos.table.th>
                        <x-pos.table.th class="text-right">Total Subtotal</x-pos.table.th>
                        <x-pos.table.th class="text-right">Total Diskon</x-pos.table.th>
                        <x-pos.table.th class="text-right">Total PPN / Pajak</x-pos.table.th>
                        <x-pos.table.th class="text-right">Grand Total Penjualan</x-pos.table.th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($paginatedReportData['paginated_items'] ?? [] as $row)
                        <x-pos.table.tr class="odd:bg-white even:bg-slate-50/90 dark:odd:bg-slate-900 dark:even:bg-slate-800/45 hover:!bg-blue-50/80 dark:hover:!bg-slate-700/60 transition-colors">
                            <x-pos.table.td class="font-bold text-slate-900 dark:text-white">{{ $row['date'] }}</x-pos.table.td>
                            <x-pos.table.td class="text-center font-bold text-slate-900 dark:text-white">
                                <span class="px-2.5 py-1 rounded bg-blue-50 dark:bg-blue-950/40 text-blue-600 font-bold">{{ $row['invoice_count'] }} Nota</span>
                                @if (!empty($row['censored_count']))
                                    <span class="block text-[10px] text-amber-600 dark:text-amber-400 font-semibold mt-0.5">{{ $row['censored_count'] }} tersensor dikecualikan</span>
                                @endif
                            </x-pos.table.td>
                            <x-pos.table.td class="text-right  font-bold text-slate-900 dark:text-white">{{ !empty($row['all_censored']) ? '****' : 'Rp ' . number_format($row['subtotal'], 0, ',', '.') }}</x-pos.table.td>
                            <x-pos.table.td class="text-right  font-bold text-rose-600 dark:text-rose-400">{{ !empty($row['all_censored']) ? '****' : 'Rp ' . number_format($row['discount_amount'], 0, ',', '.') }}</x-pos.table.td>
                            <x-pos.table.td class="text-right  font-bold text-blue-600 dark:text-blue-400">{{ !empty($row['all_censored']) ? '****' : 'Rp ' . number_format($row['tax_amount'], 0, ',', '.') }}</x-pos.table.td>
                            <x-pos.table.td class="text-right  font-bold text-emerald-600 dark:text-emerald-400">{{ !empty($row['all_censored']) ? '****' : 'Rp ' . number_format($row['grand_total'], 0, ',', '.') }}</x-pos.table.td>
                        </x-pos.table.tr>
                    @empty
                        <x-pos.table.empty colspan="6" icon="ph-calendar" message="Belum ada data penjualan per hari pada periode ini." />
                    @endforelse
                </tbody>
            @elseif ($viewMode === 'per_nota')
                <thead class="bg-slate-50 dark:bg-slate-800/40 border-b border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 font-medium">
                    <tr>
                        <x-pos.table.th>No. Invoice</x-pos.table.th>
                        <x-pos.table.th sortable field="invoice_date" sortField="invoice_date" :sortDirection="$sortOrder === 'oldest' ? 'asc' : 'desc'">Tanggal &amp; Jam</x-pos.table.th>
                        <x-pos.table.th>Kategori Jual</x-pos.table.th>
                        <x-pos.table.th>Pelanggan</x-pos.table.th>
                        <x-pos.table.th>Kasir</x-pos.table.th>
                        <x-pos.table.th>Sales</x-pos.table.th>
                        <x-pos.table.th>Jenis Bayar</x-pos.table.th>
                        <x-pos.table.th class="text-center">Jlh Item</x-pos.table.th>
                        <x-pos.table.th class="text-right">Subtotal</x-pos.table.th>
                        <x-pos.table.th class="text-right">Diskon</x-pos.table.th>
                        <x-pos.table.th class="text-right">PPN / Pajak</x-pos.table.th>
                        <x-pos.table.th class="text-right">Grand Total</x-pos.table.th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($paginatedReportData['paginated_items'] ?? [] as $nota)
                        <x-pos.table.tr class="odd:bg-white even:bg-slate-50/90 dark:odd:bg-slate-900 dark:even:bg-slate-800/45 hover:!bg-blue-50/80 dark:hover:!bg-slate-700/60 transition-colors">
                            <x-pos.table.td class=" font-bold text-primary dark:text-blue-400">{{ $nota['invoice_number'] }}</x-pos.table.td>
                            <x-pos.table.td class="font-bold text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                {{ $nota['date'] }}
                                @if (!empty($nota['invoice_time']))
                                    <span class="block mt-0.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ $nota['invoice_time'] }}</span>
                                @endif
                            </x-pos.table.td>
                            <x-pos.table.td class="font-bold text-slate-900 dark:text-white"><span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-bold text-slate-800 dark:text-slate-200">{{ $nota['sale_category'] }}</span></x-pos.table.td>
                            <x-pos.table.td class="font-bold text-slate-900 dark:text-white">{{ $nota['customer_name'] }}</x-pos.table.td>
                            <x-pos.table.td class="font-bold text-slate-900 dark:text-white">{{ $nota['cashier_name'] }}</x-pos.table.td>
                            <x-pos.table.td class="font-bold text-slate-900 dark:text-white">{{ $nota['sales_rep_name'] }}</x-pos.table.td>
                            <x-pos.table.td class="font-bold text-slate-900 dark:text-white">{{ $nota['payment_method'] }}</x-pos.table.td>
                            <x-pos.table.td class="text-center font-bold text-slate-900 dark:text-white">{{ $nota['item_count'] }}</x-pos.table.td>
                            <x-pos.table.td class="text-right  font-bold text-slate-900 dark:text-white">{{ !empty($nota['is_censored']) ? '****' : 'Rp ' . number_format($nota['subtotal'], 0, ',', '.') }}</x-pos.table.td>
                            <x-pos.table.td class="text-right  font-bold text-rose-600 dark:text-rose-400">{{ !empty($nota['is_censored']) ? '****' : 'Rp ' . number_format($nota['discount_amount'], 0, ',', '.') }}</x-pos.table.td>
                            <x-pos.table.td class="text-right  font-bold text-blue-600 dark:text-blue-400">{{ !empty($nota['is_censored']) ? '****' : 'Rp ' . number_format($nota['tax_amount'], 0, ',', '.') }}</x-pos.table.td>
                            <x-pos.table.td class="text-right  font-bold text-emerald-600 dark:text-emerald-400">{{ !empty($nota['is_censored']) ? '****' : 'Rp ' . number_format($nota['grand_total'], 0, ',', '.') }}</x-pos.table.td>
                        </x-pos.table.tr>
                    @empty
                        <x-pos.table.empty colspan="12" icon="ph-receipt" message="Belum ada transaksi nota penjualan pada periode ini." />
                    @endforelse
                </tbody>
            @elseif ($viewMode === 'top_selling')
                <thead class="bg-slate-50 dark:bg-slate-800/40 border-b border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 font-medium">
                    <tr>
                        <x-pos.table.th class="text-center">Rangking</x-pos.table.th>
                        <x-pos.table.th>Kode Barang (SKU/Barcode)</x-pos.table.th>
                        <x-pos.table.th>Nama Barang</x-pos.table.th>
                        <x-pos.table.th>Kategori Produk</x-pos.table.th>
                        <x-pos.table.th class="text-center">Total Qty Terjual</x-pos.table.th>
                        <x-pos.table.th class="text-right">Total Omzet Penjualan</x-pos.table.th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($paginatedReportData['paginated_items'] ?? [] as $rank => $prod)
                        <x-pos.table.tr class="odd:bg-white even:bg-slate-50/90 dark:odd:bg-slate-900 dark:even:bg-slate-800/45 hover:!bg-blue-50/80 dark:hover:!bg-slate-700/60 transition-colors">
                            <x-pos.table.td class="text-center font-black">
                                <span class="w-6 h-6 inline-flex items-center justify-center rounded-full font-bold {{ $rank === 0 ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' : ($rank === 1 ? 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' : ($rank === 2 ? 'bg-amber-50 text-amber-800 dark:bg-amber-900/40 dark:text-amber-400' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400')) }}">
                                    #{{ $rank + 1 }}
                                </span>
                            </x-pos.table.td>
                            <x-pos.table.td class=" font-bold text-slate-800 dark:text-slate-200">{{ $prod['sku'] }}</x-pos.table.td>
                            <x-pos.table.td class="font-bold text-slate-900 dark:text-white">{{ $prod['product_name'] }}</x-pos.table.td>
                            <x-pos.table.td class="font-bold text-slate-900 dark:text-white">{{ $prod['category_name'] }}</x-pos.table.td>
                            <x-pos.table.td class="text-center font-extrabold text-primary dark:text-blue-400">{{ number_format($prod['total_qty'], 0, ',', '.') }}</x-pos.table.td>
                            <x-pos.table.td class="text-right  font-bold text-emerald-600 dark:text-emerald-400">
                                {{ !empty($prod['is_censored']) ? '****' : 'Rp ' . number_format($prod['total_revenue'], 0, ',', '.') }}
                                @if (empty($prod['is_censored']) && !empty($prod['censored_count']))
                                    <span class="block text-[10px] text-amber-600 dark:text-amber-400 font-semibold">{{ $prod['censored_count'] }} tersensor dikecualikan</span>
                                @endif
                            </x-pos.table.td>
                        </x-pos.table.tr>
                    @empty
                        <x-pos.table.empty colspan="6" icon="ph-trophy" message="Belum ada data produk terlaris pada periode ini." />
                    @endforelse
                </tbody>
            @endif
        </x-pos.table>
        <x-pos.table.footer :paginator="$paginatedReportData['paginated_items'] ?? null" :perPage="$perPage" :total="count($reportData['items'] ?? [])" perPageModel="perPage" />
    </x-pos.table.container>
</div>

<x-filament-panels::page>
    @php
        $data = $this->report_data;
        $canViewCost = \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost');
    @endphp

    {{-- Filter Form --}}
    <div>
        {{ $this->form }}
    </div>

    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 {{ $canViewCost ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }} gap-4">
        <div class="p-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-sm">
            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Total Variasi Barang</span>
            <div class="text-xl font-extrabold text-gray-900 dark:text-white mt-1">
                {{ number_format($data['total_variants'], 0, ',', '.') }} SKU
            </div>
            <span class="text-xs text-gray-400">Menampilkan produk aktif sesuai filter</span>
        </div>

        <div class="p-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-sm">
            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Barang Pernah Dibeli</span>
            <div class="text-xl font-extrabold text-gray-900 dark:text-white mt-1">
                {{ number_format($data['variants_with_purchases'], 0, ',', '.') }} SKU
            </div>
            <span class="text-xs text-gray-400">Memiliki histori faktur pembelian</span>
        </div>

        <div class="p-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-sm">
            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Total Catatan Faktur</span>
            <div class="text-xl font-extrabold text-gray-900 dark:text-white mt-1">
                {{ number_format($data['total_purchase_lines'], 0, ',', '.') }} Baris
            </div>
            <span class="text-xs text-gray-400">Dari faktur pembelian posted</span>
        </div>

        @if ($canViewCost)
            <div class="p-4 bg-gray-100 dark:bg-white/10 border-2 border-gray-400 dark:border-gray-600 rounded-xl shadow-sm">
                <span class="text-xs font-extrabold text-gray-900 dark:text-white uppercase tracking-wider block">Tren Harga Beli Terakhir</span>
                <div class="text-xl font-extrabold text-gray-900 dark:text-white mt-1">
                    <span class="text-rose-600 dark:text-rose-400">{{ number_format($data['price_increased_count'], 0, ',', '.') }} Naik</span>
                    <span class="text-gray-400 font-normal">/</span>
                    <span class="text-emerald-600 dark:text-emerald-400">{{ number_format($data['price_decreased_count'], 0, ',', '.') }} Turun</span>
                </div>
                <span class="text-xs text-gray-700 dark:text-gray-300 font-semibold">Dibanding faktur pembelian sebelumnya</span>
            </div>
        @endif
    </div>

    {{-- Main Table Section --}}
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-gray-900 dark:bg-white"></span>
                <span class="font-extrabold tracking-wide text-gray-900 dark:text-white uppercase">
                    DAFTAR PERGERAKAN HARGA BELI BARANG
                </span>
            </div>
        </x-slot>

        <x-slot name="headerEnd">
            <span class="text-xs text-gray-500 dark:text-gray-400">
                Cabang: <strong>{{ $data['branch_name'] }}</strong>
                &bull; Golongan: <strong>{{ $data['category'] }}</strong>
                @if ($canViewCost)
                    &bull; <span class="text-primary-600 dark:text-primary-400 font-semibold">Klik baris barang untuk lihat histori faktur</span>
                @endif
            </span>
        </x-slot>

        <div class="divide-y divide-gray-200 dark:divide-gray-800 -mx-6 -mb-6 border-t border-gray-200 dark:border-white/10 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-gray-100/70 dark:bg-white/5 text-gray-700 dark:text-gray-300 text-xs uppercase font-bold border-b border-gray-300 dark:border-gray-700">
                        <th class="py-2.5 px-3 whitespace-nowrap text-center w-12">No</th>
                        <th class="py-2.5 px-4 whitespace-nowrap">SKU / Barcode</th>
                        <th class="py-2.5 px-4 whitespace-nowrap">Nama Barang</th>
                        <th class="py-2.5 px-4 whitespace-nowrap">Golongan</th>
                        @if ($canViewCost)
                            <th class="py-2.5 px-4 whitespace-nowrap text-right">
                                <div class="pb-1 text-gray-700 dark:text-gray-300">Harga Beli</div>
                                <div class="pt-1 border-t border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300">Harga Beli (HPP)</div>
                            </th>
                            <th class="py-2.5 px-4 whitespace-nowrap text-right">Netto Terakhir</th>
                            <th class="py-2.5 px-4 whitespace-nowrap text-center">Perubahan</th>
                        @endif
                        <th class="py-2.5 px-4 whitespace-nowrap text-right">Jumlah Stok</th>
                        <th class="py-2.5 px-4 whitespace-nowrap text-center">Histori Pembelian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($data['rows'] as $row)
                        <tr
                            @if ($canViewCost)
                                wire:click="openPriceHistory({{ $row['id'] }})"
                                title="Klik untuk melihat riwayat faktur & pergerakan harga beli"
                                class="hover:bg-primary-50/60 dark:hover:bg-primary-950/30 text-gray-700 dark:text-gray-300 cursor-pointer transition-colors"
                            @else
                                class="hover:bg-gray-50/80 dark:hover:bg-white/5 text-gray-700 dark:text-gray-300"
                            @endif
                        >
                            <td class="py-2.5 px-3 text-center text-xs text-gray-500 font-semibold whitespace-nowrap">
                                {{ $row['no'] }}
                            </td>
                            <td class="py-2.5 px-4 text-xs font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                {{ $row['sku'] }}
                                <div class="text-[10px] text-gray-400 font-normal">BC: {{ $row['barcode'] }}</div>
                            </td>
                            <td class="py-2.5 px-4 text-xs whitespace-nowrap">
                                <div class="flex items-center gap-x-1.5">
                                    <span class="font-bold {{ $canViewCost ? 'text-primary-600 dark:text-primary-400 hover:underline' : 'text-gray-900 dark:text-white' }}">
                                        {{ $row['full_name'] }}
                                    </span>
                                    @if ($canViewCost)
                                        <x-heroicon-o-arrow-trending-up class="w-4 h-4 text-primary-500 shrink-0" />
                                    @endif
                                </div>
                                @if ($row['brand'] !== '-')
                                    <span class="text-[10px] font-normal text-gray-500 block">Merk: {{ $row['brand'] }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-4 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                {{ $row['category'] }}
                            </td>
                            @if ($canViewCost)
                                <td class="py-2.5 px-4 text-right text-xs whitespace-nowrap">
                                    <div class="pb-1 font-semibold text-gray-800 dark:text-gray-200">
                                        {{ \App\Helpers\FinancialReportHelper::formatRupiah($row['cost_price']) }}
                                    </div>
                                    <div class="pt-1 border-t border-gray-200 dark:border-gray-700 font-semibold text-gray-800 dark:text-gray-200">
                                        {{ \App\Helpers\FinancialReportHelper::formatRupiah($row['hpp']) }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-4 text-right text-xs whitespace-nowrap">
                                    @if ($row['last_net_cost'] !== null)
                                        <div class="font-extrabold text-gray-900 dark:text-white">
                                            {{ \App\Helpers\FinancialReportHelper::formatRupiah($row['last_net_cost']) }}
                                        </div>
                                        <div class="text-[10px] text-gray-400">{{ $row['last_supplier_name'] }}</div>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 text-center text-xs whitespace-nowrap">
                                    @if ($row['trend'] === 'up')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                            +{{ number_format($row['price_change_percent'], 1, ',', '.') }}%
                                        </span>
                                    @elseif ($row['trend'] === 'down')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                            {{ number_format($row['price_change_percent'], 1, ',', '.') }}%
                                        </span>
                                    @elseif ($row['trend'] === 'same')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                            Tetap
                                        </span>
                                    @elseif ($row['trend'] === 'initial')
                                        <span class="text-[11px] text-gray-400">1 Faktur</span>
                                    @else
                                        <span class="text-[11px] text-gray-400">-</span>
                                    @endif
                                </td>
                            @endif
                            <td class="py-2.5 px-4 text-right text-xs font-extrabold text-gray-900 dark:text-white whitespace-nowrap">
                                {{ number_format($row['stock'], 0, ',', '.') }} {{ $row['unit'] }}
                            </td>
                            <td class="py-2.5 px-4 text-center text-xs whitespace-nowrap">
                                @if ($row['purchase_count'] > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary-50 text-primary-700 dark:bg-primary-950/60 dark:text-primary-300">
                                        {{ $row['purchase_count'] }} Faktur
                                    </span>
                                    <div class="text-[10px] text-gray-400 mt-0.5">{{ $row['last_purchase_date'] }}</div>
                                @else
                                    <span class="text-[11px] text-gray-400">Belum ada</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canViewCost ? 9 : 6 }}" class="py-6 text-center text-gray-400 text-xs">
                                Tidak ada data barang atau riwayat harga beli yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    @include('filament.pages.reports.partials.purchase-price-history-modal', [
        'purchaseHistoryBranchLabel' => $data['branch_name'],
    ])
</x-filament-panels::page>


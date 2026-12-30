<!-- Modal Detail Transaksi -->
@if ($showDetailsModal && $selectedSale)
    @php
        $isCensored = \App\Helpers\PriceCensorHelper::isSaleCensored($selectedSale, Auth::user());
    @endphp
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Background overlay -->
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" wire:click="closeDetails" aria-hidden="true"></div>

            <!-- Spacer to center modal -->
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <!-- Modal panel -->
            <div class="relative inline-block align-middle bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200 dark:border-slate-800">
                
                <!-- Modal Header -->
                <div class="px-6 py-4.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-primary-light dark:bg-blue-950/50 text-primary dark:text-blue-400 flex items-center justify-center">
                            <i class="ph-bold ph-receipt text-lg"></i>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-black text-slate-900 dark:text-white" id="modal-title">
                                    Detail Transaksi {{ $selectedSale->invoice_number }}
                                </h3>
                                @if ($selectedSale->salesQuotation)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                                        Ref SQ: {{ $selectedSale->salesQuotation->quotation_number }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-400 dark:text-slate-500 font-semibold mt-0.5">
                                {{ $selectedSale->invoice_date->format('d F Y') }} • {{ $selectedSale->created_at->format('H:i') }} WIB
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeDetails" class="text-slate-400 hover:text-slate-500 dark:hover:text-slate-300">
                        <i class="ph-bold ph-x text-lg"></i>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-6 max-h-[60vh] overflow-y-auto no-scrollbar">
                    <!-- Transaction Metadata -->
                    <div class="grid grid-cols-2 gap-4 bg-slate-50 dark:bg-slate-950/50 p-4 rounded-xl border border-slate-100 dark:border-slate-800/40 text-xs">
                        <div>
                            <span class="block font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Kasir</span>
                            <span class="font-black text-slate-850 dark:text-slate-200 text-sm">{{ $selectedSale->receipt_cashier_name ?: '-' }}</span>
                        </div>
                        <div>
                            <span class="block font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Sales</span>
                            <span class="font-black text-slate-850 dark:text-slate-200 text-sm">{{ $selectedSale->receipt_sales_rep_name ?: '-' }}</span>
                        </div>
                        <div class="mt-2">
                            <span class="block font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Pelanggan</span>
                            <span class="font-black text-slate-850 dark:text-slate-200 text-sm">{{ $selectedSale->customer->name ?? 'Pelanggan Umum' }}</span>
                        </div>
                        <div class="mt-2">
                            <span class="block font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Metode Pembayaran</span>
                            <span class="font-black text-slate-850 dark:text-slate-200 text-sm">{{ $selectedSale->payment_method_display }}</span>
                        </div>
                        <div class="mt-2">
                            <span class="block font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Kategori Penjualan</span>
                            <span class="font-black text-slate-850 dark:text-slate-200 text-sm">{{ $selectedSale->sale_category_display }}</span>
                        </div>
                        <div class="mt-2 col-span-2">
                            <span class="block font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-1">Catatan Transaksi</span>
                            <span class="font-black text-slate-850 dark:text-slate-200 text-sm italic">{{ $selectedSale->notes ?: '-' }}</span>
                        </div>
                    </div>

                    <!-- Product Items Table -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-3">Item Produk</h4>
                        <div class="border border-slate-200 dark:border-slate-850 rounded-xl overflow-hidden">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-850 text-slate-400 font-bold uppercase tracking-wider">
                                        <th class="px-4 py-3">Barang</th>
                                        <th class="px-4 py-3 text-center">Qty</th>
                                        <th class="px-4 py-3 text-right">Harga Satuan</th>
                                        <th class="px-4 py-3 text-right">Diskon</th>
                                        <th class="px-4 py-3 text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-150 dark:divide-slate-850 text-slate-700 dark:text-slate-300 font-semibold">
                                    @foreach($selectedSale->items as $item)
                                        @php
                                            $itemCensored = $isCensored || \App\Helpers\PriceCensorHelper::isSaleItemCensored($item, $selectedSale, Auth::user());
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3">
                                                <span class="font-black text-slate-850 dark:text-slate-200 block">
                                                    {{ $item->variant->product->name ?? 'Produk Tidak Dikenal' }}
                                                    @if ($item->isOperational())
                                                        <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-700 text-[10px] font-bold">
                                                            {{ $item->operational_type_label }}
                                                        </span>
                                                    @endif
                                                </span>
                                                @if($item->variant && $item->variant->name && $item->variant->name !== 'Default')
                                                    <span class="block text-[10px] text-slate-400 dark:text-slate-550 font-medium mt-0.5">Varian: {{ $item->variant->name }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-center font-bold">
                                                {{ $item->quantity }}
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                {{ $itemCensored ? '****' : 'Rp ' . number_format($item->unit_price, 0, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3 text-right text-red-500">
                                                @if($itemCensored)
                                                    ****
                                                @elseif($item->discount_amount > 0)
                                                    -Rp {{ number_format($item->discount_amount, 0, ',', '.') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right font-black text-slate-900 dark:text-white">
                                                {{ $itemCensored ? '****' : 'Rp ' . number_format($item->total_price, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <x-pos.table.footer :total="$selectedSale->items->count()" />
                        </div>
                    </div>

                    <!-- Financial Summary -->
                    <div class="space-y-2 border-t border-slate-150 dark:border-slate-800 pt-4 text-xs font-semibold">
                        <div class="flex items-center justify-between text-slate-500 dark:text-slate-400">
                            <span>Subtotal</span>
                            <span>{{ $isCensored ? '****' : 'Rp ' . number_format($selectedSale->subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if($selectedSale->discount_amount > 0)
                            <div class="flex items-center justify-between text-rose-500">
                                <span>Diskon</span>
                                <span>{{ $isCensored ? '****' : '-Rp ' . number_format($selectedSale->discount_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($selectedSale->tax_amount > 0)
                            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400">
                                <span>PPN ({{ $selectedSale->tax_rate }}%)</span>
                                <span>{{ $isCensored ? '****' : 'Rp ' . number_format($selectedSale->tax_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex items-center justify-between text-base font-black text-slate-900 dark:text-white pt-2 border-t border-slate-200 dark:border-slate-800">
                            <span>Grand Total</span>
                            <span class="text-primary dark:text-primaryLight">{{ $isCensored ? '****' : 'Rp ' . number_format($selectedSale->grand_total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Payment Details -->
                    <div class="bg-slate-50 dark:bg-slate-950/40 p-4 rounded-xl space-y-2 text-xs border border-slate-200/60 dark:border-slate-850">
                        <div class="flex items-center justify-between text-slate-500 font-bold">
                            <span>Metode Pembayaran</span>
                            <span class="text-slate-800 dark:text-slate-200 uppercase">{{ $selectedSale->payment_method_display ?: 'TUNAI' }}</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-500 font-bold">
                            <span>Nominal Dibayar</span>
                            <span class="text-slate-800 dark:text-slate-200">{{ $isCensored ? '****' : 'Rp ' . number_format($selectedSale->paid_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-500 font-bold">
                            <span>Kembalian</span>
                            <span class="text-emerald-600 font-black">{{ $isCensored ? '****' : 'Rp ' . number_format($selectedSale->change_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-3.5 bg-slate-50 dark:bg-slate-950/40 border-t border-slate-200 dark:border-slate-850 rounded-b-2xl flex flex-wrap items-center justify-between gap-3">
                    <!-- Grup Kiri: Aksi Transaksi -->
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($selectedSale->status !== 'cancelled' && \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.edit_sale'))
                            <x-pos.utility.button
                                type="button"
                                size="sm"
                                variant="warning"
                                wire:click="requestEditSale({{ $selectedSale->id }})"
                                icon="ph-pencil"
                            >
                                Edit
                            </x-pos.utility.button>
                        @endif
                        @if (\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.transactions.delete'))
                            <x-pos.utility.button
                                type="button"
                                size="sm"
                                variant="danger"
                                wire:click="confirmDeleteSale({{ $selectedSale->id }})"
                                icon="ph-trash"
                            >
                                Hapus
                            </x-pos.utility.button>
                        @endif
                        @if ($selectedSale->status !== 'cancelled' && \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.transactions.return') && $selectedSale->items->sum(fn($item) => $item->quantity - $item->returnItems()->sum('quantity')) > 0)
                            <x-pos.utility.button
                                type="button"
                                size="sm"
                                variant="soft-danger"
                                wire:click="startReturn({{ $selectedSale->id }})"
                                icon="ph-arrow-counter-clockwise"
                            >
                                Retur
                            </x-pos.utility.button>
                        @endif
                    </div>

                    <!-- Grup Kanan: Split Button Cetak + Tutup -->
                    <div class="flex items-center gap-2 ml-auto">
                        @if (\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.print'))
                            <div
                                class="relative inline-flex"
                                x-data="{ openPrintMenu: false }"
                                @click.outside="openPrintMenu = false"
                                @keydown.escape.window="openPrintMenu = false"
                            >
                                <x-pos.utility.button
                                    type="button"
                                    size="sm"
                                    variant="success"
                                    wire:click="printReceipt({{ $selectedSale->id }})"
                                    icon="ph-printer"
                                    class="!rounded-r-none"
                                >
                                    Cetak Struk
                                </x-pos.utility.button>
                                <button
                                    type="button"
                                    @click="openPrintMenu = !openPrintMenu"
                                    aria-haspopup="menu"
                                    :aria-expanded="openPrintMenu.toString()"
                                    title="Format cetak lainnya"
                                    class="bg-emerald-600 hover:bg-emerald-700 text-white border-l border-emerald-500/60 px-2.5 py-2 rounded-r-lg text-xs font-bold flex items-center justify-center cursor-pointer transition-colors"
                                >
                                    <i class="ph-bold ph-caret-down transition-transform" :class="openPrintMenu ? 'rotate-180' : ''"></i>
                                </button>

                                <div
                                    x-show="openPrintMenu"
                                    x-cloak
                                    x-transition.opacity.duration.150ms
                                    class="absolute right-0 bottom-full mb-2 w-48 rounded-xl bg-white dark:bg-slate-800 shadow-xl border border-slate-200 dark:border-slate-700 py-1.5 z-50"
                                >
                                    <a
                                        href="{{ route('pos.receipt', ['sale' => $selectedSale->id]) }}"
                                        target="_blank"
                                        @click="openPrintMenu = false"
                                        class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/70 transition-colors"
                                    >
                                        <i class="ph-bold ph-receipt text-sm text-emerald-600 dark:text-emerald-400"></i>
                                        <span>Preview / PDF Struk</span>
                                    </a>
                                    <a
                                        href="{{ route('pos.receipt', ['sale' => $selectedSale->id, 'format' => 'invoice']) }}"
                                        target="_blank"
                                        @click.prevent="openPrintMenu = false; window.dispatchEvent(new CustomEvent('print-invoice', { detail: { saleId: {{ $selectedSale->id }}, previewUrl: $el.href, pdfUrl: '{{ route('pos.receipt.pdf', ['sale' => $selectedSale->id, 'format' => 'invoice']) }}' } }))"
                                        class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/70 transition-colors"
                                    >
                                        <i class="ph-bold ph-file-text text-sm text-indigo-600 dark:text-indigo-400"></i>
                                        <span>Cetak Invoice</span>
                                    </a>
                                    @if ($selectedSale->hasOperationalItems())
                                        <a
                                            href="{{ route('pos.receipt.operational', ['sale' => $selectedSale->id]) }}"
                                            target="_blank"
                                            @click="openPrintMenu = false"
                                            class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-bold text-purple-700 dark:text-purple-300 hover:bg-purple-50 dark:hover:bg-purple-900/30 transition-colors"
                                        >
                                            <i class="ph-bold ph-briefcase text-sm"></i>
                                            <span>Rincian Operasional</span>
                                        </a>
                                        <a
                                            href="{{ route('pos.receipt.operational.pdf', ['sale' => $selectedSale->id]) }}"
                                            target="_blank"
                                            @click="openPrintMenu = false"
                                            class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-bold text-purple-700 dark:text-purple-300 hover:bg-purple-50 dark:hover:bg-purple-900/30 transition-colors"
                                        >
                                            <i class="ph-bold ph-file-pdf text-sm"></i>
                                            <span>PDF Operasional</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif
                        <x-pos.utility.button
                            type="button"
                            size="sm"
                            variant="secondary"
                            wire:click="closeDetails"
                        >
                            Tutup
                        </x-pos.utility.button>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endif

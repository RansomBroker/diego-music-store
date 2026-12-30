@props([
    'cart',
    'customerSearch',
    'customerLimit' => 20,
    'customers',
    'selectedCustomerId',
    'selectedCustomerName',
    'isLoyaltyMember',
    'subtotal',
    'discountAmount',
    'discountValue' => 0,
    'discountType' => 'percent',
    'taxAmount',
    'grandTotal',
    'pricingTiers' => [],
    'selectedPricingTierId' => null,
    'enableTax' => true,
    'taxPercent' => 11,
    'usePoints' => false,
    'customerPoints' => 0,
    'redeemPoints' => 0,
    'maxRedeemablePoints' => 0,
    'canRedeemPoints' => false,
    'pointDiscountAmount' => 0,
    'estimatedEarnedPoints' => 0,
    'loyaltySetting' => null,
    'customerLoyaltyIsExpired' => false,
    'customerLoyaltyExpiresAt' => null,
    'selectedBranchId' => null,
    'heldTransactions' => [],
    'heldTransactionsCount' => null,
    'lastSaleId' => null,
    'salesSearch' => '',
    'selectedSalesRepId' => null,
    'selectedSalesRepName' => '',
    'saleCategory' => 'Store',
    'salesReps' => [],
    'allSalesReps' => null,
    'technicians' => [],
    'saleCategories' => [],
    'editingSaleId' => null,
    'operationalMode' => false,
    'sourceSalesQuotationId' => null,
    'sourceSalesQuotationNumber' => '',
    'sourceProspectName' => '',
    'sourceServiceOrderId' => null,
    'sourceServiceTicketCode' => '',
    'sourceServiceDeviceName' => '',
    'cartVariants' => [],
    'selectedBranchId' => null,
    'censorPrices' => false,
])

<div class="flex-1 w-full bg-white dark:bg-slate-800 flex flex-col h-full min-h-0 transition-colors overflow-hidden">
    <!-- Cart Header -->
    <div class="px-3 sm:px-4 py-2.5 sm:py-3 border-b border-slate-200 dark:border-slate-700 flex-shrink-0">
        @if ($operationalMode)
            <div class="mb-2.5 p-2.5 bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/60 rounded-xl flex items-center justify-between gap-2 transition-colors duration-200">
                <div class="flex items-center gap-2 text-indigo-800 dark:text-indigo-200 min-w-0">
                    <i class="ph-fill ph-briefcase text-base flex-shrink-0"></i>
                    <div class="text-[11px] leading-tight truncate">
                        <span class="font-extrabold block">Mode Pengeluaran Operasional</span>
                        <span class="font-medium text-indigo-700/80 dark:text-indigo-300/80 block">Nomor dokumen OPR terpisah dari invoice penjualan (tagihan Rp 0). Jenis dipilih saat konfirmasi.</span>
                    </div>
                </div>
                <x-pos.utility.button
                    variant="secondary"
                    size="xs"
                    icon="ph-arrow-left"
                    href="{{ url('/pos/reports/operational') }}"
                >
                    Manajemen Operasional
                </x-pos.utility.button>
            </div>
        @endif

        @if ($editingSaleId)
            <div class="mb-2.5 p-2 bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/60 rounded-xl flex items-center justify-between gap-2 transition-colors duration-200">
                <div class="flex items-center gap-2 text-amber-700 dark:text-amber-450">
                    <i class="ph-fill ph-warning-circle text-base"></i>
                    <div class="text-[10px] leading-tight">
                        <span class="font-extrabold block">Mode Edit Transaksi</span>
                        <span class="font-medium text-slate-500 dark:text-slate-400 block">Perubahan akan diperbarui saat checkout.</span>
                    </div>
                </div>
                <button 
                    type="button"
                    wire:click="cancelEdit"
                    class="px-2 py-1 text-[9px] font-black text-amber-700 hover:text-white bg-amber-100 hover:bg-amber-600 dark:bg-amber-900/40 dark:hover:bg-amber-600 rounded-lg transition-all"
                >
                    Batal Edit
                </button>
            </div>
        @endif

        @if ($sourceSalesQuotationId && $sourceSalesQuotationNumber)
            <div class="mb-2.5 p-2.5 bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 rounded-xl flex items-center justify-between gap-2 transition-colors duration-200">
                <div class="flex items-center gap-2 text-blue-700 dark:text-blue-300 min-w-0">
                    <i class="ph-fill ph-file-text text-base flex-shrink-0"></i>
                    <div class="text-[11px] leading-tight truncate">
                        <span class="font-extrabold block">Ref: {{ $sourceSalesQuotationNumber }}</span>
                        @if ($sourceProspectName !== '')
                            <span class="font-medium text-blue-600/80 dark:text-blue-400/80 block truncate">Prospek: {{ $sourceProspectName }}</span>
                        @else
                            <span class="font-medium text-blue-600/80 dark:text-blue-400/80 block">Harga negosiasi SQ dimuat ke keranjang</span>
                        @endif
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="clearSourceSalesQuotation"
                    class="text-[11px] font-bold text-blue-600 hover:text-blue-800 dark:text-blue-300 px-1.5 py-0.5 rounded"
                    title="Lepas Referensi SQ"
                >
                    <i class="ph-bold ph-x"></i>
                </button>
            </div>
        @endif

        @if ($sourceServiceOrderId && $sourceServiceTicketCode)
            <div class="mb-2.5 p-2.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 rounded-xl flex items-center justify-between gap-2 transition-colors duration-200">
                <div class="flex items-center gap-2 text-amber-800 dark:text-amber-300 min-w-0">
                    <i class="ph-fill ph-wrench text-base flex-shrink-0"></i>
                    <div class="text-[11px] leading-tight truncate">
                        <span class="font-extrabold block">Ref Service: {{ $sourceServiceTicketCode }}</span>
                        @if ($sourceServiceDeviceName !== '')
                            <span class="font-medium text-amber-700/80 dark:text-amber-400/80 block truncate">Unit: {{ $sourceServiceDeviceName }}</span>
                        @else
                            <span class="font-medium text-amber-700/80 dark:text-amber-400/80 block">Item tiket service dimuat ke keranjang</span>
                        @endif
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="clearSourceServiceOrder"
                    class="text-[11px] font-bold text-amber-700 hover:text-amber-900 dark:text-amber-300 px-1.5 py-0.5 rounded"
                    title="Lepas Referensi Service"
                >
                    <i class="ph-bold ph-x"></i>
                </button>
            </div>
        @endif

        @php
            $posUser = Auth::user();
            $canPosTransactions = \App\Helpers\PermissionHelper::can($posUser, 'fo.transactions.view');
            $canPosHold = \App\Helpers\PermissionHelper::can($posUser, 'fo.pos.hold');
            $canPosPrint = \App\Helpers\PermissionHelper::can($posUser, 'fo.pos.print');
            $canPosDiscount = \App\Helpers\PermissionHelper::can($posUser, 'fo.pos.discount');
            $canPosCheckout = $editingSaleId
                ? \App\Helpers\PermissionHelper::can($posUser, 'fo.pos.edit_sale')
                : \App\Helpers\PermissionHelper::can($posUser, 'fo.pos.checkout');
            $hCount = $heldTransactionsCount ?? count($heldTransactions);
        @endphp

        <div class="flex flex-wrap items-center justify-between gap-2">
            <!-- Left: Title & Invoice Pill -->
            <div class="flex flex-col flex-shrink-0">
                <h2 class="text-base xl:text-lg font-bold text-slate-800 dark:text-slate-100 whitespace-nowrap leading-tight">{{ $operationalMode ? 'Pengeluaran Operasional' : 'Transaksi Saat Ini' }}</h2>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <span class="text-xs font-bold {{ $operationalMode ? 'text-indigo-700 dark:text-indigo-300' : 'text-slate-900 dark:text-slate-100' }}">
                        {{ $this->previewInvoiceNumber }}
                    </span>
                    @if ($operationalMode)
                        <x-pos.utility.pill variant="info" size="xs">
                            Operasional
                        </x-pos.utility.pill>
                    @elseif ($editingSaleId)
                        <x-pos.utility.pill variant="warning" size="xs">
                            Edit Mode
                        </x-pos.utility.pill>
                    @else
                        <x-pos.utility.pill variant="warning" size="xs">
                            Draft
                        </x-pos.utility.pill>
                    @endif
                </div>
            </div>

            <!-- Right: Antrian Sales, Tambah Produk & Menu Aksi (...) -->
            <div class="flex flex-wrap items-center gap-2">
                @if (! $operationalMode)
                    <!-- Antrian Sales (Di Sebelah Kiri Tambah Produk) -->
                    <livewire:pos.sales-queue-widget :branch-id="$selectedBranchId" wire:key="pos-sales-queue-widget" />
                @endif

                <!-- Tombol Utama Tambah Produk -->
                <button
                    @click="Livewire.dispatch('open-pos-product-search', { pricingTierId: $wire.selectedPricingTierId })"
                    type="button"
                    title="Tambah Produk (F1 / Klik)"
                    class="flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-500 dark:bg-emerald-600 dark:hover:bg-emerald-500 text-white font-black rounded-xl px-3 py-2 transition-all active:scale-[0.98] flex-shrink-0 border border-emerald-500/30 group cursor-pointer shadow-xs text-xs"
                >
                    <i class="ph-bold ph-plus text-sm group-hover:scale-110 transition-transform"></i>
                    <span>Tambah Produk</span>
                </button>

                @if ($canPosTransactions)
                    <!-- Tombol Daftar Transaksi -->
                    <a
                        href="/pos/transactions?fromDate={{ now()->format('Y-m-d') }}&toDate={{ now()->format('Y-m-d') }}"
                        title="Daftar Transaksi Hari Ini"
                        class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-bold transition-all active:scale-[0.98] flex-shrink-0 border border-indigo-500/30 shadow-xs text-xs"
                    >
                        <i class="ph-bold ph-list-dashes text-sm"></i>
                        <span>Daftar Transaksi</span>
                    </a>
                @endif

                @if (! $operationalMode)
                <!-- Tombol Dropdown Option -->
                <div
                    class="relative"
                    x-data="{ moreOpen: false }"
                    @click.away="moreOpen = false"
                    @keydown.escape.window="moreOpen = false"
                >
                    <button
                        type="button"
                        @click="moreOpen = !moreOpen"
                        title="Menu Option"
                        aria-label="Menu Option"
                        class="relative flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-600 transition-colors cursor-pointer text-xs font-bold flex-shrink-0"
                    >
                        <span>Option</span>
                        <i class="ph-bold ph-caret-down text-xs transition-transform duration-150" :class="moreOpen ? 'rotate-180' : ''"></i>
                        @if ($canPosHold && $hCount > 0)
                            <span class="absolute -top-1.5 -right-1.5 flex h-4 min-w-4 px-1 rounded-full bg-rose-600 items-center justify-center text-[9px] font-bold text-white shadow-xs border border-rose-700 pointer-events-none">
                                {{ $hCount }}
                            </span>
                        @endif
                    </button>

                    <div
                        x-show="moreOpen"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                        x-cloak
                        class="absolute right-0 mt-2 w-60 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl z-40 py-1.5"
                    >
                        <!-- Grup Aksi Transaksi -->
                        <div class="px-1.5 space-y-0.5">
                            @if ($canPosHold && ! $operationalMode)
                                <button
                                    type="button"
                                    wire:click="openHeldTransactionsModal"
                                    @click="moreOpen = false"
                                    class="w-full px-2.5 py-2 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/70 flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                >
                                    <span class="flex items-center gap-2.5">
                                        <i class="ph-bold ph-folder-open text-base text-amber-500 dark:text-amber-400"></i>
                                        <span>Tunda</span>
                                    </span>
                                    @if ($hCount > 0)
                                        <span class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full bg-rose-600 text-[10px] font-bold text-white">
                                            {{ $hCount }}
                                        </span>
                                    @endif
                                </button>

                                <button
                                    type="button"
                                    wire:click="holdTransaction"
                                    @click="moreOpen = false"
                                    @disabled(empty($cart))
                                    class="w-full px-2.5 py-2 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/70 flex items-center gap-2.5 transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                                >
                                    <i class="ph-bold ph-folder-simple-plus text-base text-amber-500 dark:text-amber-400"></i>
                                    <span>Buat Transaksi Baru</span>
                                </button>
                            @endif

                            @if ($canPosPrint && ! $operationalMode)
                                <button
                                    type="button"
                                    wire:click="reprintLastReceipt"
                                    @click="moreOpen = false"
                                    @disabled(!$lastSaleId)
                                    class="w-full px-2.5 py-2 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/70 flex items-center gap-2.5 transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                                >
                                    <i class="ph-bold ph-printer text-base text-emerald-600 dark:text-emerald-400"></i>
                                    <span>Struk</span>
                                </button>
                            @endif
                        </div>

                        @if ($canPosPrint && ! $operationalMode)
                            <!-- Grup Cetak Dokumen -->
                            <div class="border-t border-slate-100 dark:border-slate-700 my-1 pt-1 px-1.5 space-y-0.5">
                                <button
                                    type="button"
                                    wire:click="printDraft('bill')"
                                    @click="moreOpen = false"
                                    @disabled(empty($cart))
                                    class="w-full px-2.5 py-2 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/70 flex items-center gap-2.5 transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                                >
                                    <i class="ph-bold ph-receipt text-base text-blue-500 dark:text-blue-400"></i>
                                    <span>Bill</span>
                                </button>

                                <button
                                    type="button"
                                    wire:click="printDraft('large')"
                                    @click="moreOpen = false"
                                    @disabled(empty($cart))
                                    class="w-full px-2.5 py-2 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/70 flex items-center gap-2.5 transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                                >
                                    <i class="ph-bold ph-file-text text-base text-blue-500 dark:text-blue-400"></i>
                                    <span>Large Bill</span>
                                </button>

                                <button
                                    type="button"
                                    wire:click="printLastInvoice"
                                    @click="moreOpen = false"
                                    @disabled(!$lastSaleId)
                                    class="w-full px-2.5 py-2 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/70 flex items-center gap-2.5 transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                                >
                                    <i class="ph-bold ph-file-arrow-up text-base text-emerald-600 dark:text-emerald-400"></i>
                                    <span>Invoice</span>
                                </button>
                            </div>
                        @endif

                        <!-- Grup Reset -->
                        <div class="border-t border-slate-100 dark:border-slate-700 my-1 pt-1 px-1.5">
                            <button
                                type="button"
                                @click="moreOpen = false; $dispatch('confirm-open', { 
                                    title: 'Reset Transaksi?', 
                                    message: 'Ini akan mengosongkan seluruh keranjang belanja dan mengatur ulang data pelanggan.', 
                                    onConfirm: 'livewire:clearCart', 
                                    confirmLabel: 'Ya, Reset', 
                                    isDanger: true 
                                })"
                                class="w-full px-2.5 py-2 rounded-lg text-xs font-bold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 flex items-center gap-2.5 transition-colors cursor-pointer"
                            >
                                <i class="ph-bold ph-trash text-base"></i>
                                <span>Reset</span>
                            </button>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Main 2-Column Workspace -->
    <div class="flex-1 min-h-0 flex flex-col lg:flex-row overflow-hidden">
        <!-- Kolom Kiri: Daftar Produk / Keranjang -->
        <div class="flex-1 min-w-0 flex flex-col overflow-hidden bg-white dark:bg-slate-800">
            <div class="flex-1 overflow-x-auto overflow-y-auto no-scrollbar px-3 sm:px-4 py-2">
                @if (empty($cart))
                    <div class="flex-1 flex flex-col items-center justify-center text-slate-400 py-16">
                        <i class="ph ph-shopping-cart text-5xl mb-3 opacity-50"></i>
                        <span class="text-sm font-medium">Keranjang belanja kosong</span>
                        <button type="button" @click="Livewire.dispatch('open-pos-product-search', { pricingTierId: $wire.selectedPricingTierId })" class="mt-4 px-4 py-2 bg-primary hover:bg-primaryHover text-white text-sm font-semibold rounded-xl transition-colors cursor-pointer flex items-center gap-2">
                            <i class="ph-bold ph-plus"></i> Tambah Produk
                        </button>
                    </div>
                @else
                    <table class="w-full text-sm">
                        <thead class="sticky top-0 bg-slate-900/95 dark:bg-slate-950/95 z-[1]">
                            <tr class="border-b border-slate-800 dark:border-slate-800">
                                <th class="text-left py-2 px-1.5 text-[10px] font-black text-slate-200 dark:text-slate-300 uppercase tracking-wider w-8">No</th>
                                <th class="text-left py-2 px-1.5 text-[10px] font-black text-slate-200 dark:text-slate-300 uppercase tracking-wider w-24 sm:w-28">SKU</th>
                                <th class="text-left py-2 px-1.5 text-[10px] font-black text-slate-200 dark:text-slate-300 uppercase tracking-wider">Item</th>
                                <th class="text-right py-2 px-1.5 text-[10px] font-black text-slate-200 dark:text-slate-300 uppercase tracking-wider !bg-slate-800 dark:!bg-slate-900/60 w-24 sm:w-28">Harga</th>
                                <th class="text-center py-2 px-1.5 text-[10px] font-black text-slate-200 dark:text-slate-300 uppercase tracking-wider w-24">Qty</th>
                                <th class="text-right py-2 px-1.5 text-[10px] font-black text-slate-200 dark:text-slate-300 uppercase tracking-wider !bg-emerald-900/40 dark:!bg-emerald-950/60 w-28 sm:w-32">Subtotal</th>
                                <th class="text-center py-2 px-1.5 text-[10px] font-black text-slate-200 dark:text-slate-300 uppercase tracking-wider w-9"></th>
                            </tr>
                        </thead>
                        @foreach ($cart as $id => $item)
                            @php 
                                $rowSubtotal = ($item['price'] * $item['qty']) - intval($item['discount_amount'] ?? 0); 
                                $itemVariant = $cartVariants[$id] ?? null;
                                $itemSku = $item['sku'] ?? ($itemVariant?->branchStocks?->firstWhere('branch_id', $selectedBranchId)?->branch_sku ?: ($itemVariant?->sku ?? '-'));
                            @endphp
                            <tbody
                                wire:key="cart-item-row-{{ $id }}"
                                x-data="{
                                    qty: {{ (int) $item['qty'] }},
                                    timer: null,
                                    notes: @js($item['notes'] ?? ''),
                                    originalNotes: @js($item['notes'] ?? ''),
                                    discountVal: @js(($item['discount_value'] ?? 0) > 0 ? (string)$item['discount_value'] : ''),
                                    originalDiscount: @js(($item['discount_value'] ?? 0) > 0 ? (string)$item['discount_value'] : ''),
                                    taxVal: @js(($item['tax_value'] ?? 0) > 0 ? (string)$item['tax_value'] : ''),
                                    originalTax: @js(($item['tax_value'] ?? 0) > 0 ? (string)$item['tax_value'] : ''),
                                    init() {
                                        this.$watch(() => $wire.cart?.['{{ $id }}']?.qty, (val) => {
                                            if (val !== undefined && this.timer === null) {
                                                this.qty = parseInt(val) || 0;
                                            }
                                        });
                                        this.$watch(() => $wire.cart?.['{{ $id }}']?.discount_value, (val) => {
                                            const parsed = parseInt(val) || 0;
                                            const formatted = parsed > 0 ? String(parsed) : '';
                                            if (formatted !== this.originalDiscount) {
                                                this.discountVal = formatted;
                                                this.originalDiscount = formatted;
                                            }
                                        });
                                    },
                                    syncFromServer(quantities) {
                                        if (this.timer === null && quantities && quantities['{{ $id }}'] !== undefined) {
                                            this.qty = parseInt(quantities['{{ $id }}']) || 0;
                                        }
                                    },
                                    changeQty(diff) {
                                        let next = this.qty + diff;
                                        if (next < 0) next = 0;
                                        this.qty = next;
                                        clearTimeout(this.timer);
                                        this.timer = setTimeout(() => {
                                            this.timer = null;
                                            $wire.setCartQty({{ $id }}, this.qty);
                                        }, 300);
                                    },
                                    setDirectQty(val) {
                                        let parsed = parseInt(val) || 0;
                                        if (parsed < 0) parsed = 0;
                                        this.qty = parsed;
                                        clearTimeout(this.timer);
                                        this.timer = setTimeout(() => {
                                            this.timer = null;
                                            $wire.setCartQty({{ $id }}, this.qty);
                                        }, 300);
                                    },
                                    saveNotes() {
                                        if (this.notes !== this.originalNotes) {
                                            this.originalNotes = this.notes;
                                            $wire.updateItemNote({{ $id }}, this.notes);
                                        }
                                    },
                                    saveDiscount() {
                                        if (this.discountVal !== this.originalDiscount) {
                                            this.originalDiscount = this.discountVal;
                                            $wire.updateItemDiscountValue({{ $id }}, this.discountVal || 0);
                                        }
                                    },
                                    saveTax() {
                                        if (this.taxVal !== this.originalTax) {
                                            this.originalTax = this.taxVal;
                                            $wire.updateItemTaxValue({{ $id }}, this.taxVal || 0);
                                        }
                                    }
                                }"
                                @pos-cart-synced.window="syncFromServer($event.detail?.quantities)"
                                class="border-b border-slate-200 dark:border-slate-700 hover:bg-slate-50/70 dark:hover:bg-slate-700/20 transition-colors"
                            >
                                <!-- Baris 1: Informasi Utama Item -->
                                <tr>
                                    <td class="pt-2.5 pb-1.5 px-1.5 text-xs font-extrabold text-slate-700 dark:text-slate-300 align-middle">{{ $loop->iteration }}</td>
                                    <td class="pt-2.5 pb-1.5 px-1.5 text-[10px] sm:text-[11px] font-mono font-bold text-slate-600 dark:text-slate-300 align-middle whitespace-nowrap">{{ $itemSku }}</td>
                                    <td class="pt-2.5 pb-1.5 px-1.5 align-middle">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="text-base flex-shrink-0">{{ $item['emoji'] ?? '🎵' }}</span>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <div class="font-extrabold text-slate-900 dark:text-white text-xs whitespace-normal leading-snug min-w-0">
                                                        {{ $item['name'] }}
                                                        @if ($operationalMode || !empty($item['operational_type']))
                                                            <span class="ml-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-700 text-[10px] font-bold">
                                                                <i class="ph-bold ph-briefcase text-[9px]"></i>
                                                                Operasional
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                                @if ($operationalMode || !empty($item['operational_type']))
                                                    <div class="mt-0.5 text-[10px] font-semibold text-indigo-700 dark:text-indigo-300">
                                                        Dicatat di Laporan Manajemen Operasional (tagihan Rp 0).
                                                    </div>
                                                @endif
                                                @if (!empty($item['discount_event_name']) && intval($item['discount_amount'] ?? 0) > 0)
                                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[10px] sm:text-[11px] font-bold leading-none">
                                                            <i class="ph-bold ph-tag text-[10px]"></i>
                                                            <span>{{ $item['discount_event_name'] }} (-{{ ($item['discount_type'] ?? 'percent') === 'fixed' ? ($censorPrices ? '****' : \App\Helpers\FormatHelper::rupiah($item['discount_value'])) : ($item['discount_value'] . '%') }})</span>
                                                        </span>
                                                        <button
                                                            type="button"
                                                            wire:click="cancelItemEventDiscount({{ $id }})"
                                                            wire:loading.attr="disabled"
                                                            wire:loading.class="opacity-50 cursor-wait"
                                                            title="Batalkan diskon event untuk item ini"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-rose-600 hover:bg-rose-700 active:scale-95 text-white shadow-sm text-[10px] sm:text-[11px] font-extrabold leading-none transition-all cursor-pointer"
                                                        >
                                                            <i class="ph-bold ph-x-circle text-xs"></i>
                                                            <span>Batalkan Diskon</span>
                                                        </button>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="pt-2.5 pb-1.5 px-1.5 text-xs font-bold text-slate-900 dark:text-slate-100 text-right align-middle whitespace-nowrap bg-slate-50/50 dark:bg-slate-800/20">{{ $censorPrices ? '****' : \App\Helpers\FormatHelper::rupiah($item['price']) }}</td>
                                    <td class="pt-2.5 pb-1.5 px-1.5 align-middle">
                                        <div class="flex items-center justify-center gap-0.5 bg-slate-100 dark:bg-slate-900 border border-slate-400 dark:border-slate-600 rounded-md p-0.5 mx-auto w-fit select-none">
                                            <button 
                                                type="button"
                                                @click.stop="changeQty(-1)" 
                                                class="w-5 h-5 rounded bg-white dark:bg-slate-700 shadow border border-slate-200 dark:border-slate-600 flex items-center justify-center text-slate-700 dark:text-slate-300 hover:text-rose-500 hover:border-rose-300 dark:hover:text-rose-400 transition-colors cursor-pointer active:scale-90"
                                                title="Kurangi"
                                            >
                                                <i class="ph-bold ph-minus text-[10px]"></i>
                                            </button>
                                            <input 
                                                type="number"
                                                min="0"
                                                :value="qty"
                                                @input="setDirectQty($event.target.value)"
                                                @keydown.enter.prevent="$el.blur()"
                                                class="w-7 text-center text-xs font-extrabold text-slate-900 dark:text-white bg-transparent border-none p-0 focus:ring-0 focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                            />
                                            <button 
                                                type="button"
                                                @click.stop="changeQty(1)" 
                                                class="w-5 h-5 rounded bg-white dark:bg-slate-700 shadow border border-slate-200 dark:border-slate-600 flex items-center justify-center text-slate-700 dark:text-slate-300 hover:text-primary hover:border-blue-400 dark:hover:text-blue-400 transition-colors cursor-pointer active:scale-90"
                                                title="Tambah"
                                            >
                                                <i class="ph-bold ph-plus text-[10px]"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="pt-2.5 pb-1.5 px-1.5 text-xs sm:text-sm font-black text-emerald-500 dark:text-emerald-300 text-right align-middle whitespace-nowrap bg-emerald-50/30 dark:bg-emerald-950/15">
                                        @if (intval($item['discount_amount'] ?? 0) > 0 && !$censorPrices)
                                            <div class="text-[10px] font-semibold text-slate-400 line-through leading-tight">{{ \App\Helpers\FormatHelper::rupiah($item['price'] * $item['qty']) }}</div>
                                        @endif
                                        <div>{{ $censorPrices ? '****' : \App\Helpers\FormatHelper::rupiah($rowSubtotal) }}</div>
                                    </td>
                                    <td class="pt-2.5 pb-1.5 px-1.5 text-center align-middle">
                                        <button wire:click="updateQty({{ $id }}, -{{ $item['qty'] }})" wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-wait" class="w-6 h-6 rounded-md bg-red-500 hover:bg-red-600 dark:bg-red-600 dark:hover:bg-red-700 text-white flex items-center justify-center transition-colors cursor-pointer mx-auto" title="Hapus item">
                                            <i class="ph-bold ph-trash text-[10px]"></i>
                                        </button>
                                    </td>
                                </tr>

                                <!-- Baris 2: Sub-Baris Kontrol Item -->
                                @php
                                    $isServiceItem = ($item['type'] ?? null) === 'service';
                                @endphp
                                <tr>
                                    <td colspan="7" class="pt-0 pb-2.5 pl-8 pr-2">
                                        <div class="grid grid-cols-2 sm:grid-cols-12 gap-1.5 items-center bg-slate-50/90 dark:bg-slate-900/40 rounded-lg p-1.5 border border-slate-200/70 dark:border-slate-700/60">
                                            <!-- Tingkat Harga -->
                                            <div class="{{ $isServiceItem ? 'col-span-2 sm:col-span-2' : 'col-span-2 sm:col-span-3' }} relative flex items-center bg-white dark:bg-slate-900 rounded-md border border-slate-300 dark:border-slate-600 overflow-hidden h-7">
                                                <i class="ph ph-tag-chevron text-slate-500 dark:text-slate-400 text-[10px] absolute left-1.5 pointer-events-none"></i>
                                                <select 
                                                    onchange="@this.call('updateItemPricingTier', {{ $id }}, this.value)"
                                                    title="Tingkat Harga Item"
                                                    class="w-full pl-5 pr-4 py-0 h-full bg-transparent border-none text-[10px] sm:text-[11px] font-bold text-slate-800 dark:text-slate-200 outline-none focus:ring-0 cursor-pointer appearance-none truncate"
                                                >
                                                    @foreach ($pricingTiers as $tier)
                                                        @php
                                                            $tierPrice = $item['tier_prices'][$tier->id] ?? ($itemVariant ? $itemVariant->priceForTier($tier->id, $selectedBranchId ?? null) : ($item['base_price'] ?? $item['price']));
                                                            $hideTierOptionPrice = $censorPrices || ((bool) ($tier->censor_prices ?? false) && !\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.view_censored_prices'));
                                                        @endphp
                                                        <option value="{{ $tier->id }}" {{ ($item['pricing_tier_id'] ?? '') == $tier->id ? 'selected' : '' }} class="bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                                                            {{ $hideTierOptionPrice ? $tier->name : $tier->name . ' (' . \App\Helpers\FormatHelper::rupiah($tierPrice) . ')' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <i class="ph ph-caret-down text-slate-500 dark:text-slate-400 absolute right-1.5 pointer-events-none text-[8px]"></i>
                                            </div>

                                            <!-- Sales Rep (Opt) -->
                                            <div class="col-span-1 sm:col-span-2 relative flex items-center bg-white dark:bg-slate-900 rounded-md border border-slate-300 dark:border-slate-600 overflow-hidden h-7">
                                                <i class="ph ph-identification-card text-slate-500 dark:text-slate-400 text-[10px] absolute left-1.5 pointer-events-none"></i>
                                                <select 
                                                    onchange="@this.call('updateItemSalesRep', {{ $id }}, this.value)"
                                                    title="Sales Item (Opsional)"
                                                    class="w-full pl-5 pr-4 py-0 h-full bg-transparent border-none text-[10px] sm:text-[11px] font-semibold text-slate-800 dark:text-slate-200 outline-none focus:ring-0 cursor-pointer appearance-none truncate"
                                                >
                                                    <option value="">- Utama -</option>
                                                    @foreach (($allSalesReps ?? $salesReps) as $rep)
                                                        <option value="{{ $rep->id }}" {{ ($item['sales_rep_id'] ?? '') == $rep->id ? 'selected' : '' }} class="bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                                                            {{ $rep->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <i class="ph ph-caret-down text-slate-500 dark:text-slate-400 absolute right-1.5 pointer-events-none text-[8px]"></i>
                                            </div>

                                            @if ($isServiceItem)
                                                <!-- Teknisi (Opsional untuk Produk Jasa/Service) -->
                                                <div class="col-span-1 sm:col-span-2 relative flex items-center bg-white dark:bg-slate-900 rounded-md border border-slate-300 dark:border-slate-600 overflow-hidden h-7">
                                                    <i class="ph ph-wrench text-slate-500 dark:text-slate-400 text-[10px] absolute left-1.5 pointer-events-none"></i>
                                                    <select 
                                                        onchange="@this.call('updateItemTechnician', {{ $id }}, this.value)"
                                                        title="Teknisi (Opsional)"
                                                        class="w-full pl-5 pr-4 py-0 h-full bg-transparent border-none text-[10px] sm:text-[11px] font-semibold text-slate-800 dark:text-slate-200 outline-none focus:ring-0 cursor-pointer appearance-none truncate"
                                                    >
                                                        <option value="">- Teknisi (Opt) -</option>
                                                        @foreach ($technicians as $tech)
                                                            <option value="{{ $tech->id }}" {{ ($item['technician_id'] ?? '') == $tech->id ? 'selected' : '' }} class="bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                                                                {{ $tech->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <i class="ph ph-caret-down text-slate-500 dark:text-slate-400 absolute right-1.5 pointer-events-none text-[8px]"></i>
                                                </div>
                                            @endif

                                            <!-- Diskon Item -->
                                            <div class="col-span-1 sm:col-span-2">
                                                @php
                                                    $itemOpType = $item['operational_type'] ?? null;
                                                    $itemAllowManualDisc = (bool) ($item['allow_manual_discount'] ?? true);
                                                @endphp
                                                @if (!empty($itemOpType))
                                                    <div class="h-7 px-2 flex items-center justify-center text-[10px] text-purple-700 dark:text-purple-300 font-bold bg-purple-50 dark:bg-purple-950/40 rounded-md border border-purple-200 dark:border-purple-800 truncate" title="Diskon otomatis 100% (Operasional)">
                                                        100% Ops
                                                    </div>
                                                @elseif (\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.discount'))
                                                    <div class="relative flex items-center bg-white dark:bg-slate-900 rounded-md border {{ !$itemAllowManualDisc ? 'border-amber-400 dark:border-amber-600' : 'border-slate-300 dark:border-slate-600' }} overflow-hidden h-7 w-full" title="{{ !$itemAllowManualDisc ? 'Diskon manual pada produk ini memerlukan PIN/OTP saat checkout' : 'Diskon Item' }}">
                                                        <input 
                                                            type="number" 
                                                            placeholder="Disc 0" 
                                                            title="{{ !$itemAllowManualDisc ? 'Diskon manual pada produk ini memerlukan PIN/OTP saat checkout' : 'Diskon Item' }}"
                                                            x-model="discountVal"
                                                            @blur="saveDiscount()"
                                                            @keydown.enter.prevent="$el.blur()"
                                                            class="w-full pl-1.5 pr-6 py-0 h-full bg-transparent border-none text-[10px] sm:text-[11px] font-bold text-slate-900 dark:text-slate-100 outline-none focus:ring-0" 
                                                            min="0"
                                                        >
                                                        <button type="button" wire:click="toggleItemDiscountType({{ $id }})" class="absolute right-0 top-0 bottom-0 px-1.5 bg-slate-150 dark:bg-slate-800 text-[9px] font-black border-l border-slate-300 dark:border-slate-600 text-primary dark:text-blue-400 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors cursor-pointer flex items-center justify-center">{{ ($item['discount_type'] ?? 'percent') === 'percent' ? '%' : 'Rp' }}</button>
                                                    </div>
                                                @else
                                                    <div class="h-7 px-2 flex items-center justify-end text-[11px] text-slate-500 dark:text-slate-400 font-semibold bg-white/70 dark:bg-slate-900/60 rounded-md border border-slate-200 dark:border-slate-700 truncate" title="Diskon Item">
                                                        {{ $censorPrices ? '****' : (intval($item['discount_amount'] ?? 0) > 0 ? 'Disc: Rp ' . number_format(intval($item['discount_amount']), 0, ',', '.') : 'Disc: -') }}
                                                    </div>
                                                @endif
                                            </div>

                                            <!-- PPN Item -->
                                            <div class="col-span-1 sm:col-span-2">
                                                <div class="relative flex items-center bg-white dark:bg-slate-900 rounded-md border border-slate-300 dark:border-slate-600 overflow-hidden h-7 w-full">
                                                    <input 
                                                        type="number" 
                                                        placeholder="PPN 0" 
                                                        title="PPN Item"
                                                        x-model="taxVal"
                                                        @blur="saveTax()"
                                                        @keydown.enter.prevent="$el.blur()"
                                                        class="w-full pl-1.5 pr-6 py-0 h-full bg-transparent border-none text-[10px] sm:text-[11px] font-bold text-slate-900 dark:text-slate-100 outline-none focus:ring-0" 
                                                        min="0"
                                                    >
                                                    <button type="button" wire:click="toggleItemTaxType({{ $id }})" class="absolute right-0 top-0 bottom-0 px-1.5 bg-slate-150 dark:bg-slate-800 text-[9px] font-black border-l border-slate-300 dark:border-slate-600 text-primary dark:text-blue-400 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors cursor-pointer flex items-center justify-center">{{ ($item['tax_type'] ?? 'percent') === 'percent' ? '%' : 'Rp' }}</button>
                                                </div>
                                            </div>

                                            <!-- Catatan Item -->
                                            <div class="{{ $isServiceItem ? 'col-span-2 sm:col-span-2' : 'col-span-1 sm:col-span-3' }} relative flex items-center bg-white dark:bg-slate-900 rounded-md border border-slate-300 dark:border-slate-600 overflow-hidden h-7">
                                                <i class="ph ph-note-pencil text-slate-500 dark:text-slate-400 text-[10px] absolute left-1.5 pointer-events-none"></i>
                                                <input 
                                                    type="text" 
                                                    placeholder="Catatan..." 
                                                    x-model="notes"
                                                    @blur="saveNotes()"
                                                    @keydown.enter.prevent="$el.blur()"
                                                    class="w-full pl-5 pr-2 py-0 h-full bg-transparent border-none text-[10px] sm:text-[11px] font-semibold text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:ring-0"
                                                >
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        @endforeach
                    </table>
                @endif
            </div>
        </div>

        <!-- Kolom Kanan: Informasi Pembelian, Ringkasan & Tombol Bayar -->
        <div class="w-full lg:w-[310px] xl:w-[360px] flex-shrink-0 border-t lg:border-t-0 lg:border-l border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-900/90 flex flex-col min-h-0">
            <!-- Bagian Atas Scrollable: Informasi Pembelian -->
            <div class="flex-1 overflow-y-auto no-scrollbar p-3 sm:p-4 space-y-3">
                <div class="relative z-20 bg-white dark:bg-slate-800/80 p-3 rounded-xl border border-slate-200 dark:border-slate-700 shadow-xs space-y-2.5">
                    <h3 class="text-[10px] sm:text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                        <i class="ph-bold ph-receipt text-xs sm:text-sm"></i>
                        Informasi Pembelian
                    </h3>

                    <div class="space-y-2.5">
                        <!-- Customer Selector -->
                        <div
                            class="relative z-40"
                            x-data="{
                                isOpen: false,
                                dropdownStyle: '',
                                openDropdown() {
                                    this.isOpen = true;
                                    this.$nextTick(() => this.updatePosition());
                                },
                                updatePosition() {
                                    if (!this.isOpen || !this.$refs.triggerBox) return;
                                    const rect = this.$refs.triggerBox.getBoundingClientRect();
                                    const spaceBelow = window.innerHeight - rect.bottom - 12;
                                    if (spaceBelow < 180 && rect.top > spaceBelow) {
                                        this.dropdownStyle = `left: ${rect.left}px; width: ${rect.width}px; bottom: ${window.innerHeight - rect.top + 4}px;`;
                                    } else {
                                        this.dropdownStyle = `left: ${rect.left}px; width: ${rect.width}px; top: ${rect.bottom + 4}px;`;
                                    }
                                }
                            }"
                            @click.away="isOpen = false"
                            @keydown.escape.window="isOpen = false"
                            @resize.window="updatePosition()"
                            @scroll.window.capture="updatePosition()"
                        >
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-black text-slate-800 dark:text-slate-200 uppercase tracking-wider">Pelanggan</label>
                                <div class="flex items-center gap-1.5 cursor-pointer" 
                                     @click="if ('{{ $selectedCustomerId }}') { $wire.clearCustomer(); } else { $refs.searchInput.focus(); openDropdown(); }">
                                    <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Walk-in</span>
                                    <button 
                                        type="button"
                                        class="relative inline-flex h-4 w-7 items-center rounded-full transition-colors {{ !$selectedCustomerId ? 'bg-primary dark:bg-blue-500' : 'bg-slate-300 dark:bg-slate-600' }}"
                                    >
                                        <span class="inline-block h-3 w-3 transform rounded-full bg-white transition-transform {{ !$selectedCustomerId ? 'translate-x-3.5' : 'translate-x-0.5' }}"></span>
                                    </button>
                                </div>
                            </div>
                            @if ($selectedCustomerId)
                                <div wire:key="customer-selected" class="relative">
                                    <i class="ph ph-user-plus text-slate-600 dark:text-slate-355 absolute left-2.5 top-1/2 -translate-y-1/2 text-sm font-bold"></i>
                                    <div class="w-full pl-8 pr-7 py-1.5 bg-white dark:bg-slate-800 border border-slate-400 dark:border-slate-600 rounded-lg font-bold text-xs text-slate-900 dark:text-white flex items-center justify-between gap-1.5 shadow-sm">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="truncate">{{ $selectedCustomerName }}</span>
                                            @if ($isLoyaltyMember)
                                                <span class="flex-shrink-0 inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-black uppercase bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 border border-amber-200 dark:border-amber-700/60">
                                                    (Member)
                                                </span>
                                            @endif
                                        </div>
                                        <button type="button" wire:click="clearCustomer" @click.stop="isOpen = false" class="text-slate-400 hover:text-red-500 transition-colors flex-shrink-0 ml-1">
                                            <i class="ph-bold ph-x text-sm sm:text-base"></i>
                                        </button>
                                    </div>
                                </div>
                            @else
                                <div wire:key="customer-search-box" x-ref="triggerBox">
                                <x-pos.form.input 
                                    id="customer-search-input"
                                    model="customerSearch"
                                    placeholder="Cari Pelanggan..."
                                    icon="ph-user-plus"
                                    live
                                    debounce="350ms"
                                    size="sm"
                                    @focus="openDropdown()"
                                    @click="openDropdown()"
                                    x-ref="searchInput"
                                    class="!bg-white dark:!bg-slate-800"
                                />
                                
                                <!-- Customer Search Results Dropdown -->
                                <div x-show="isOpen" x-cloak :style="dropdownStyle" class="fixed bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-2xl z-[9999] overflow-hidden flex flex-col">
                                    <div class="max-h-60 overflow-y-auto no-scrollbar">
                                    @if (count($customers) > 0)
                                        @foreach ($customers as $c)
                                            @php
                                                $cIsActiveMember = $c->isActiveLoyaltyMemberForBranch($selectedBranchId ? (int) $selectedBranchId : null);
                                            @endphp
                                            <button type="button" wire:click="selectCustomer({{ $c->id }}, @js($c->name), {{ $cIsActiveMember ? 'true' : 'false' }})" @click="isOpen = false" class="w-full px-4 py-3 text-left text-sm hover:bg-slate-50 dark:hover:bg-slate-700 border-b border-slate-100 dark:border-slate-700 last:border-0 flex items-center justify-between">
                                                <div>
                                                    <div class="font-bold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                                                        <span>{{ $c->name }}</span>
                                                        @if ($cIsActiveMember)
                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">(Member)</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $c->phone }}</div>
                                                </div>
                                            </button>
                                        @endforeach
                                    @else
                                        <div class="px-4 py-3 text-sm text-slate-550 dark:text-slate-400">Tidak ada pelanggan ditemukan</div>
                                    @endif
                                    @if (count($customers) >= $customerLimit)
                                        <div x-intersect="$wire.loadMoreCustomers()" class="py-3 text-center text-xs text-slate-400 bg-slate-50 dark:bg-slate-800 animate-pulse">
                                            Memuat lebih banyak...
                                        </div>
                                    @endif
                                    </div>
                                    @if (\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.customers.create'))
                                        <button type="button" wire:click="openCreateCustomerModal" @click="isOpen = false" class="w-full px-4 py-3 text-left text-xs bg-slate-50 dark:bg-slate-900/60 text-primary dark:text-blue-400 font-bold hover:bg-slate-100 dark:hover:bg-slate-800/80 transition-colors flex items-center gap-2 border-t border-slate-200 dark:border-slate-700 flex-shrink-0">
                                            <i class="ph-bold ph-plus-circle text-sm"></i>
                                            <span>{{ $customerSearch ? 'Daftarkan "' . $customerSearch . '" sebagai Pelanggan Baru' : 'Daftarkan Pelanggan Baru' }}</span>
                                        </button>
                                    @endif
                                </div>
                                </div>
                            @endif
                        </div>

                        <!-- Pricing Tier Dropdown Selector -->
                        @if (count($pricingTiers) > 0)
                            <x-pos.form.select 
                                label="Tingkat Harga"
                                model="selectedPricingTierId"
                                icon="ph-tag"
                                live
                                size="sm"
                                class="!bg-white dark:!bg-slate-800"
                            >
                                @if ($selectedPricingTierId === 'custom')
                                    <option value="custom" class="bg-white dark:bg-slate-800 text-slate-850 dark:text-slate-100">Kustom (Campuran)</option>
                                @endif
                                @foreach ($pricingTiers as $tier)
                                    <option value="{{ $tier->id }}" class="bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100">{{ $tier->name }}</option>
                                @endforeach
                            </x-pos.form.select>
                        @endif

                        <!-- Kategori Penjualan Dropdown Selector -->
                        @if (! $operationalMode)
                            <div>
                                <x-pos.form.select 
                                    label="Kategori Penjualan"
                                    model="saleCategory"
                                    icon="ph-storefront"
                                    live
                                    size="sm"
                                    class="!bg-white dark:!bg-slate-800"
                                >
                                    @forelse ($saleCategories as $cat)
                                        <option value="{{ $cat->name }}" class="bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100">{{ $cat->name }}</option>
                                    @empty
                                        <option value="Store" class="bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100">Store</option>
                                        <option value="Online" class="bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100">Online</option>
                                    @endforelse
                                </x-pos.form.select>
                                <div class="mt-1 flex items-center justify-between px-1">
                                    <span class="text-[10px] text-slate-500 dark:text-slate-400">Preview Invoice:</span>
                                    <span class="text-[10px] font-bold text-slate-700 dark:text-slate-300 bg-slate-200 dark:bg-slate-700 px-1.5 py-0.5 rounded">{{ $this->previewInvoiceNumber }}</span>
                                </div>
                            </div>
                        @else
                            <div class="flex flex-col justify-end">
                                <label class="block text-xs font-black text-indigo-800 dark:text-indigo-200 uppercase tracking-wider mb-1.5">Dokumen Operasional</label>
                                <div class="px-2.5 py-1.5 bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-300 dark:border-indigo-700 rounded-lg text-xs font-black text-indigo-800 dark:text-indigo-200 flex items-center justify-between gap-2">
                                    <span class="truncate">{{ $this->previewInvoiceNumber }}</span>
                                    <i class="ph-bold ph-shield-check text-sm flex-shrink-0"></i>
                                </div>
                            </div>
                        @endif

                        <!-- Sales Dropdown Selector (Searchable) -->
                        <div
                            class="relative z-30"
                            x-data="{
                                isOpen: false,
                                dropdownStyle: '',
                                openDropdown() {
                                    this.isOpen = true;
                                    this.$nextTick(() => this.updatePosition());
                                },
                                updatePosition() {
                                    if (!this.isOpen || !this.$refs.triggerBox) return;
                                    const rect = this.$refs.triggerBox.getBoundingClientRect();
                                    const spaceBelow = window.innerHeight - rect.bottom - 12;
                                    if (spaceBelow < 180 && rect.top > spaceBelow) {
                                        this.dropdownStyle = `left: ${rect.left}px; width: ${rect.width}px; bottom: ${window.innerHeight - rect.top + 4}px;`;
                                    } else {
                                        this.dropdownStyle = `left: ${rect.left}px; width: ${rect.width}px; top: ${rect.bottom + 4}px;`;
                                    }
                                }
                            }"
                            @click.away="isOpen = false"
                            @keydown.escape.window="isOpen = false"
                            @resize.window="updatePosition()"
                            @scroll.window.capture="updatePosition()"
                        >
                            <label class="block text-xs font-black text-slate-800 dark:text-slate-200 uppercase tracking-wider mb-1.5">Sales</label>
                            @if ($selectedSalesRepId)
                                <div wire:key="sales-rep-selected" class="relative">
                                    <i class="ph ph-identification-card text-slate-600 dark:text-slate-355 absolute left-2.5 top-1/2 -translate-y-1/2 text-sm font-bold"></i>
                                    <div class="w-full pl-8 pr-2.5 py-1.5 bg-white dark:bg-slate-800 border border-slate-400 dark:border-slate-600 rounded-lg font-bold text-xs text-slate-900 dark:text-white flex items-center justify-between shadow-sm">
                                        <span class="truncate">{{ $selectedSalesRepName }}</span>
                                        <button type="button" @click.stop="$wire.clearSalesRep().then(() => { $nextTick(() => { openDropdown(); document.getElementById('sales-search-input')?.focus(); }); })" title="Ganti Sales" class="text-slate-400 hover:text-red-500 transition-colors flex-shrink-0 ml-1 cursor-pointer">
                                            <i class="ph-bold ph-x text-sm sm:text-base"></i>
                                        </button>
                                    </div>
                                </div>
                            @else
                                <div wire:key="sales-rep-search-box" x-ref="triggerBox">
                                    <x-pos.form.input 
                                        id="sales-search-input"
                                        model="salesSearch"
                                        placeholder="Cari Sales..."
                                        icon="ph-identification-card"
                                        live
                                        debounce="350ms"
                                        size="sm"
                                        @focus="openDropdown()"
                                        @click="openDropdown()"
                                        class="!bg-white dark:!bg-slate-800"
                                    />
                                    
                                    <!-- Sales Search Results Dropdown -->
                                    <div x-show="isOpen" x-cloak :style="dropdownStyle" class="fixed bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-2xl z-[9999] overflow-hidden max-h-60 overflow-y-auto no-scrollbar">
                                        @if (count($salesReps) > 0)
                                            @foreach ($salesReps as $salesRep)
                                                <button type="button" wire:key="sales-rep-option-{{ $salesRep->id }}" wire:click="selectSalesRep({{ $salesRep->id }})" @click="isOpen = false" class="w-full px-4 py-3 text-left text-sm hover:bg-slate-50 dark:hover:bg-slate-700 border-b border-slate-100 dark:border-slate-700 last:border-0 flex items-center justify-between gap-2 cursor-pointer">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-slate-800 dark:text-slate-100 truncate">{{ $salesRep->name }}</div>
                                                        <div class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $salesRep->email }}</div>
                                                    </div>
                                                    @if ($salesRep->roles->isNotEmpty())
                                                        <span class="flex-shrink-0 text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                                                            {{ $salesRep->roles->pluck('name')->implode(', ') }}
                                                        </span>
                                                    @endif
                                                </button>
                                            @endforeach
                                        @else
                                            <div class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">Tidak ada data Sales</div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bagian Bawah Sticky: Ringkasan & Tombol Bayar -->
            <div class="p-3 sm:p-4 bg-slate-200/60 dark:bg-slate-950/70 border-t border-slate-300 dark:border-slate-700 space-y-2.5 flex-shrink-0">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-700 dark:text-slate-200 font-extrabold truncate">Subtotal ({{ collect($cart)->sum('qty') }} item)</span>
                        <span class="font-black text-slate-950 dark:text-white whitespace-nowrap ml-1">{{ $censorPrices ? '****' : 'Rp ' . number_format($subtotal, 0, ',', '.') }}</span>
                    </div>

                    @if (! $operationalMode)
                        <div class="flex items-center justify-between text-xs sm:text-sm gap-1">
                            <div class="flex items-center gap-2">
                                <label for="enableTax" class="inline-flex items-center cursor-pointer select-none">
                                    <div class="relative">
                                        <input type="checkbox" id="enableTax" wire:model.live="enableTax" class="sr-only peer">
                                        <div class="w-8 h-4.5 bg-slate-200 dark:bg-slate-700 rounded-full peer peer-focus:ring-0 peer-checked:after:translate-x-3.5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 dark:after:border-slate-600 after:border after:rounded-full after:h-3.5 after:w-3.5 after:transition-all dark:border-slate-600 peer-checked:bg-primary transition-colors"></div>
                                    </div>
                                    <span class="ms-2 text-xs sm:text-sm font-black text-slate-700 dark:text-slate-200">PPN</span>
                                </label>
                                @if ($enableTax)
                                    <div class="flex items-center bg-white dark:bg-slate-700 rounded-lg px-2 py-0 border border-slate-400 dark:border-slate-600 h-6">
                                        <input type="number" wire:model.live.debounce.500ms="taxPercent" class="w-8 bg-transparent text-center border-none p-0 text-[10px] sm:text-xs font-black text-slate-900 dark:text-white focus:ring-0 appearance-none h-full [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" min="0" max="100">%
                                    </div>
                                @endif
                            </div>
                            <span class="font-black text-slate-950 dark:text-white whitespace-nowrap">{{ $censorPrices ? '****' : 'Rp ' . number_format($taxAmount, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    @if (! $operationalMode && $selectedCustomerId && $isLoyaltyMember && ($loyaltySetting?->is_enabled ?? true))
                        <div class="rounded-lg border border-amber-200 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/20 p-2.5 space-y-1.5">
                            <div class="flex items-center justify-between text-xs gap-2">
                                <span class="font-black text-amber-900 dark:text-amber-200 flex items-center gap-1.5">
                                    <i class="ph-fill ph-coins text-amber-500 text-base"></i>
                                    Poin Loyalti ({{ number_format((int) $customerPoints, 0, ',', '.') }})
                                </span>
                                <span class="font-black text-green-600 dark:text-green-400 whitespace-nowrap">
                                    @if ($censorPrices)
                                        ****
                                    @elseif ($pointDiscountAmount > 0)
                                        - Rp {{ number_format($pointDiscountAmount, 0, ',', '.') }}
                                    @else
                                        Rp 0
                                    @endif
                                </span>
                            </div>

                            <div class="flex items-center justify-between text-[10px] text-amber-800/80 dark:text-amber-300/80">
                                <span>1 poin = Rp {{ number_format((int) ($loyaltySetting?->point_value_rupiah ?? 1000), 0, ',', '.') }}</span>
                                @if ($estimatedEarnedPoints > 0)
                                    <span class="font-bold text-emerald-700 dark:text-emerald-400">Estimasi +{{ number_format($estimatedEarnedPoints, 0, ',', '.') }} poin</span>
                                @endif
                            </div>

                            @if ((int) $customerPoints <= 0)
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                    Saldo poin belum tersedia untuk ditukar.
                                </div>
                            @elseif (! $canRedeemPoints)
                                <div class="text-[10px] font-semibold text-amber-700 dark:text-amber-300">
                                    Minimal belanja Rp {{ number_format((int) ($loyaltySetting?->min_spend_to_redeem ?? 0), 0, ',', '.') }} untuk tukar poin.
                                </div>
                            @else
                                <div class="flex items-center gap-1.5 pt-0.5">
                                    <div class="relative flex-1">
                                        <input
                                            type="number"
                                            id="redeemPoints"
                                            wire:model.live.debounce.300ms="redeemPoints"
                                            min="0"
                                            max="{{ $maxRedeemablePoints }}"
                                            placeholder="Jml poin (maks {{ $maxRedeemablePoints }})"
                                            class="w-full px-2.5 py-1 bg-white dark:bg-slate-900 border border-amber-300 dark:border-amber-700 rounded-md text-xs font-black text-slate-900 dark:text-white focus:ring-1 focus:ring-amber-500 focus:border-amber-500 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                        >
                                    </div>
                                    <button type="button" wire:click="applyMaxRedeemPoints" class="px-2 py-1 rounded-md bg-amber-500 hover:bg-amber-600 text-white text-[10px] font-black uppercase tracking-wide whitespace-nowrap transition-colors">
                                        Maks ({{ $maxRedeemablePoints }})
                                    </button>
                                    @if ((int) $redeemPoints > 0)
                                        <button type="button" wire:click="clearRedeemPoints" title="Reset poin" class="px-1.5 py-1 rounded-md bg-slate-200 hover:bg-slate-300 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-[10px] font-bold transition-colors">
                                            <i class="ph-bold ph-x"></i>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    @if (! $operationalMode && \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.discount'))
                        <div class="flex items-center justify-between text-xs sm:text-sm gap-2 pt-0.5">
                            <span class="text-xs sm:text-sm font-black text-slate-700 dark:text-slate-200">
                                Diskon Transaksi
                            </span>
                            <div class="w-36 flex-shrink-0">
                                <div class="relative flex items-center bg-white dark:bg-slate-900 rounded-lg border border-slate-400 dark:border-slate-600 overflow-hidden h-7">
                                    <i class="ph ph-tag text-slate-500 dark:text-slate-400 text-[10px] absolute left-2 pointer-events-none z-10"></i>
                                    @if ($discountType === 'fixed')
                                        <x-money-input 
                                            wire:model.live.debounce.500ms="discountValue"
                                            class="w-full pl-6 pr-8 py-0 h-full bg-transparent border-none text-xs font-black text-slate-900 dark:text-slate-100 outline-none focus:ring-0"
                                            placeholder="0"
                                        />
                                    @else
                                        <input 
                                            type="number" 
                                            placeholder="0 %" 
                                            wire:model.live.debounce.500ms="discountValue"
                                            class="w-full pl-6 pr-8 py-0 h-full bg-transparent border-none text-xs font-black text-slate-900 dark:text-slate-100 outline-none focus:ring-0"
                                            min="0"
                                        >
                                    @endif
                                    <button 
                                        type="button"
                                        wire:click="toggleGlobalDiscountType"
                                        class="absolute right-0 top-0 bottom-0 px-2 bg-slate-150 dark:bg-slate-800 text-[10px] font-black border-l border-slate-400 dark:border-slate-600 text-primary dark:text-blue-400 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors cursor-pointer flex items-center justify-center select-none z-10"
                                        title="Klik untuk mengubah jenis diskon (Nominal / Persentase)"
                                    >
                                        {{ $discountType === 'percent' ? '%' : 'Rp' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Total Tagihan -->
                <div class="flex items-baseline justify-between pt-2 border-t border-slate-200 dark:border-slate-700">
                    <span class="text-xs font-black text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Tagihan</span>
                    <span class="text-xl sm:text-2xl font-black text-primary dark:text-blue-400 text-right">{{ $censorPrices ? '****' : 'Rp ' . number_format($grandTotal, 0, ',', '.') }}</span>
                </div>

                @php
                    $canPosPay = $editingSaleId
                        ? \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.edit_sale')
                        : \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.checkout');
                    $hasServiceItem = collect($cart)->contains(fn ($cartItem) => ($cartItem['type'] ?? null) === 'service');
                @endphp
                @if ($hasServiceItem && !$sourceServiceOrderId && !$editingSaleId && !$operationalMode)
                    <button
                        type="button"
                        wire:click="openSaveServiceModal"
                        class="w-full py-2.5 bg-amber-500 hover:bg-amber-600 active:bg-amber-700 text-white rounded-xl flex items-center justify-center gap-2 transition-all duration-200 shadow-sm cursor-pointer"
                    >
                        <i class="ph-bold ph-wrench text-base"></i>
                        <span class="font-black text-xs sm:text-sm leading-tight">Simpan sebagai Service</span>
                    </button>
                @endif
                @if ($canPosPay)
                    @php
                        $isAllOperational = $operationalMode || $this->isAllOperationalCart;
                    @endphp
                    <button 
                        type="button"
                        wire:click="openPayment"
                        @disabled(empty($cart))
                        class="w-full py-3 {{ $isAllOperational ? 'bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 shadow-indigo-600/25' : 'bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 shadow-emerald-600/25' }} disabled:bg-slate-250 dark:disabled:bg-slate-800 text-white disabled:text-slate-400 dark:disabled:text-slate-600 rounded-xl flex items-center justify-center gap-2 transition-all duration-200 shadow-lg disabled:shadow-none cursor-pointer disabled:cursor-not-allowed group"
                    >
                        <i class="ph-bold {{ $isAllOperational ? 'ph-shield-check' : 'ph-credit-card' }} text-lg text-current group-hover:scale-110 transition-transform"></i>
                        <span class="font-black text-sm leading-tight">{{ $isAllOperational ? 'Konfirmasi Operasional' : 'Bayar' }}</span>
                        <span class="text-[10px] text-white/95 font-black bg-white/20 px-2 py-0.5 rounded-md">F9</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

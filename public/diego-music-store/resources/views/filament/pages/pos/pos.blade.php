<div 
    x-data="{ 
        showShortcuts: false,
        barcodeBuffer: '',
        barcodeTimeout: null,
        handleGlobalBarcode(e) {
            const active = document.activeElement;
            const isInput = active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA' || active.tagName === 'SELECT');
            
            if (e.key === 'Enter') {
                if (this.barcodeBuffer.length >= 2 && !isInput) {
                    e.preventDefault();
                    $wire.scanBarcode(this.barcodeBuffer);
                    this.barcodeBuffer = '';
                    return;
                }
                this.barcodeBuffer = '';
                return;
            }

            if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey && !isInput) {
                this.barcodeBuffer += e.key;
                clearTimeout(this.barcodeTimeout);
                this.barcodeTimeout = setTimeout(() => {
                    this.barcodeBuffer = '';
                }, 150);
            }
        }
    }"
    @keydown.window="handleGlobalBarcode($event)"
    @keydown.window.f1.prevent="Livewire.dispatch('open-pos-product-search', { pricingTierId: $wire.selectedPricingTierId })"
    @keydown.window.alt.p.prevent="Livewire.dispatch('open-pos-product-search', { pricingTierId: $wire.selectedPricingTierId })"
    @keydown.window.f2.prevent="document.getElementById('customer-search-input')?.focus(); document.getElementById('customer-search-input')?.select()"
    @keydown.window.alt.c.prevent="document.getElementById('customer-search-input')?.focus(); document.getElementById('customer-search-input')?.select()"
    @keydown.window.f3.prevent="document.getElementById('sales-search-input')?.focus(); document.getElementById('sales-search-input')?.select()"
    @keydown.window.alt.s.prevent="document.getElementById('sales-search-input')?.focus(); document.getElementById('sales-search-input')?.select()"
    @keydown.window.f4.prevent="$wire.set('showHeldModal', true)"
    @keydown.window.alt.l.prevent="$wire.set('showHeldModal', true)"
    @keydown.window.f7.prevent="$wire.holdTransaction()"
    @keydown.window.alt.h.prevent="$wire.holdTransaction()"
    @keydown.window.f8.prevent="$wire.reprintLastReceipt()"
    @keydown.window.alt.t.prevent="$wire.reprintLastReceipt()"
    @keydown.window.f9.prevent="$wire.openPayment()"
    @keydown.window.alt.b.prevent="$wire.openPayment()"
    @keydown.window.alt.r.prevent="$dispatch('confirm-open', { 
        title: 'Reset Transaksi?', 
        message: 'Ini akan mengosongkan seluruh keranjang belanja dan mengatur ulang data pelanggan.', 
        onConfirm: 'livewire:clearCart', 
        confirmLabel: 'Ya, Reset', 
        isDanger: true 
    })"
    @keydown.window.f12.prevent="showShortcuts = !showShortcuts"
    @keydown.window.escape="showShortcuts = false"
    class="flex flex-col flex-1 min-h-0 w-full overflow-hidden bg-slate-50 dark:bg-slate-900 transition-colors duration-200 relative"
>
    <!-- Full-Screen Transaction Area -->
    <x-pos-page::cart-sidebar 
        :cart="$cart"
        :cartVariants="$this->cartVariants"
        :customerSearch="$customerSearch"
        :customerLimit="$customerLimit"
        :customers="$this->customers"
        :selectedCustomerId="$selectedCustomerId"
        :selectedCustomerName="$selectedCustomerName"
        :isLoyaltyMember="$isLoyaltyMember"
        :subtotal="$this->subtotal"
        :discountAmount="$this->discountAmount"
        :discountValue="$discountValue"
        :discountType="$discountType"
        :taxAmount="$this->taxAmount"
        :grandTotal="$this->grandTotal"
        :pricingTiers="$this->pricingTiers"
        :selectedPricingTierId="$selectedPricingTierId"
        :enableTax="$enableTax"
        :taxPercent="$taxPercent"
        :usePoints="$usePoints"
        :customerPoints="$customerPoints"
        :redeemPoints="$this->effectiveRedeemPoints"
        :maxRedeemablePoints="$this->maxRedeemablePoints"
        :canRedeemPoints="$this->canRedeemPoints"
        :pointDiscountAmount="$this->pointDiscountAmount"
        :estimatedEarnedPoints="$this->estimatedEarnedPoints"
        :loyaltySetting="$this->loyaltySetting"
        :customerLoyaltyIsExpired="$customerLoyaltyIsExpired"
        :customerLoyaltyExpiresAt="$customerLoyaltyExpiresAt"
        :selectedBranchId="$selectedBranchId"
        :heldTransactions="$this->heldTransactions"
        :heldTransactionsCount="$this->heldTransactionsCount"
        :lastSaleId="$lastSaleId"
        :salesSearch="$salesSearch"
        :selectedSalesRepId="$selectedSalesRepId"
        :selectedSalesRepName="$selectedSalesRepName"
        :saleCategory="$saleCategory"
        :salesReps="$this->salesReps"
        :allSalesReps="$this->allSalesReps"
        :technicians="$this->technicians"
        :saleCategories="$this->saleCategories"
        :editingSaleId="$editingSaleId"
        :operationalMode="$operationalMode"
        :sourceSalesQuotationId="$sourceSalesQuotationId"
        :sourceSalesQuotationNumber="$sourceSalesQuotationNumber"
        :sourceProspectName="$sourceProspectName"
        :sourceServiceOrderId="$sourceServiceOrderId"
        :sourceServiceTicketCode="$sourceServiceTicketCode"
        :sourceServiceDeviceName="$sourceServiceDeviceName"
        :selectedBranchId="$selectedBranchId"
        :censorPrices="$this->shouldCensorPrices"
    />


    <!-- Product Search Modal (Isolated Livewire Component) -->
    <livewire:pos.product-search-modal
        :branch-id="$selectedBranchId"
        :pricing-tier-id="$selectedPricingTierId"
        :initial-cart-quantities="collect($cart)->mapWithKeys(fn ($item, $id) => [(string) $id => (int) ($item['qty'] ?? 0)])->all()"
        :initial-category-counts="$this->categoryCounts"
        wire:key="pos-product-search-modal-component"
    />

    <!-- Payment Detail Modal -->
    @if ($showPaymentModal)
        <livewire:pos.payment-modal 
            :branch-id="$selectedBranchId"
            :grand-total="$this->grandTotal"
            :subtotal="$this->subtotal"
            :discount-amount="$this->discountAmount"
            :discount-type="$discountType"
            :discount-value="$discountValue"
            :tax-amount="$this->taxAmount"
            :point-discount-amount="$this->pointDiscountAmount"
            :use-points="$usePoints"
            :redeem-points="$this->effectiveRedeemPoints"
            :customer-phone="$customerPhone"
            :censor-prices="$this->shouldCensorPrices"
        />
    @endif

    <!-- Checkout PIN/OTP & Operational Confirmation Modal -->
    @include('filament.pages.pos.components.checkout-otp-modal')

    <!-- Create Customer Modal -->
    @if ($showCreateCustomerModal)
        <x-pos-page::create-customer-modal 
            :showCreateCustomerModal="$showCreateCustomerModal"
            :newCustomerName="$newCustomerName"
            :newCustomerPhone="$newCustomerPhone"
            :newCustomerEmail="$newCustomerEmail"
            :newCustomerAddress="$newCustomerAddress"
            :newCustomerPricingTierId="$newCustomerPricingTierId"
            :newCustomerSaleCategoryId="$newCustomerSaleCategoryId"
            :newCustomerIsLoyaltyMember="$newCustomerIsLoyaltyMember"
            :pricingTiers="$this->pricingTiers"
            :saleCategories="$this->saleCategories"
        />
    @endif

    <!-- Save as Service Modal -->
    @if ($showSaveServiceModal)
        <x-pos-page::save-service-modal
            :showSaveServiceModal="$showSaveServiceModal"
            :serviceCustomerId="$serviceCustomerId"
            :serviceCustomerSearch="$serviceCustomerSearch"
            :serviceCustomerName="$serviceCustomerName"
            :serviceCustomerPhone="$serviceCustomerPhone"
            :serviceCreateNewCustomer="$serviceCreateNewCustomer"
            :serviceDeviceName="$serviceDeviceName"
            :serviceTechnicianId="$serviceTechnicianId"
            :serviceTechnicianName="$serviceTechnicianName"
            :serviceComplaint="$serviceComplaint"
            :serviceCustomers="$this->serviceCustomers"
            :technicians="$this->filteredServiceTechnicians"
        />
    @endif

    <!-- Held Transactions List Modal -->
    @if ($showHeldModal)
        <x-pos-page::modal 
            :show="$showHeldModal" 
            title="Daftar Transaksi Ditunda" 
            :closeAction="!$isHeldModalMandatory ? '$set(\'showHeldModal\', false)' : null"
            maxWidth="md"
        >
            <div class="space-y-3">
                @if ($this->heldTransactions->isEmpty())
                    <p class="text-sm text-slate-500 dark:text-slate-400 text-center py-6">Tidak ada transaksi yang ditunda.</p>
                @else
                    @foreach ($this->heldTransactions as $held)
                        <div class="flex items-center justify-between p-3.5 bg-slate-50 dark:bg-slate-900 rounded-xl border border-slate-200/50 dark:border-slate-700/60">
                            <div>
                                <div class="flex items-center gap-2">
                                    <div class="font-bold text-sm text-slate-800 dark:text-slate-100">
                                        {{ $held->customer_name }}
                                    </div>
                                    <div class="font-black text-sm text-primary dark:text-blue-400 bg-primary/10 px-2 py-0.5 rounded-lg">
                                        {{ $this->shouldCensorHeldTransaction($held) ? '****' : 'Rp ' . number_format($held->grand_total, 0, ',', '.') }}
                                    </div>
                                </div>
                                <div class="text-[10px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider mt-1">
                                    HLD-{{ strtoupper(substr($held->id, 0, 8)) }}
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                    {{ count($held->cart_data) }} item • Jam {{ $held->created_at->format('H:i') }}
                                </div>
                            </div>
                            @if (\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.hold'))
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="restoreHeldTransaction('{{ $held->id }}')" class="px-3 py-1.5 bg-primary hover:bg-primary-light text-white font-semibold text-xs rounded-lg transition-colors cursor-pointer">
                                        Lanjutkan
                                    </button>
                                    <button type="button" wire:click="deleteHeldTransaction('{{ $held->id }}')" class="p-1.5 text-slate-400 hover:text-red-500 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer" title="Hapus">
                                        <i class="ph-bold ph-trash text-sm"></i>
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endforeach
                @endif
                
                @if ($isHeldModalMandatory)
                    <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-800">
                        <x-pos.utility.button 
                            type="button" 
                            variant="primary" 
                            icon="ph-plus" 
                            wire:click="startNewTransaction"
                            class="w-full justify-center"
                        >
                            Buat Transaksi Baru
                        </x-pos.utility.button>
                    </div>
                @endif
            </div>
        </x-pos-page::modal>
    @endif

    <!-- Keyboard Shortcuts FAB and Popover -->
    <div class="fixed bottom-4 left-4 z-50 flex flex-col items-start">
        <!-- Cheat Sheet Card -->
        <div 
            x-show="showShortcuts"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 scale-95"
            class="mb-3 w-80 bg-white/95 dark:bg-slate-900/95 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden"
            x-cloak
            @click.away="showShortcuts = false"
        >
            <!-- Card Header -->
            <div class="p-3.5 border-b border-slate-200/50 dark:border-slate-800/50 flex items-center justify-between bg-slate-50/50 dark:bg-slate-900/50">
                <div class="flex items-center gap-2">
                    <i class="ph-bold ph-keyboard text-base text-primary dark:text-blue-400"></i>
                    <span class="font-black text-xs text-slate-850 dark:text-slate-200 uppercase tracking-wider">Keyboard Shortcuts</span>
                </div>
                <button @click="showShortcuts = false" class="text-slate-400 hover:text-red-500 transition-colors">
                    <i class="ph-bold ph-x text-sm"></i>
                </button>
            </div>
            
            <!-- Card Body -->
            <div class="p-3.5 space-y-2.5 max-h-[350px] overflow-y-auto no-scrollbar">
                <!-- Tambah Produk -->
                <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-slate-800/40 last:border-0 last:pb-0">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Cari/Tambah Produk</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">F1</kbd>
                        <span class="text-slate-400 text-[10px]">atau</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">Alt</kbd>
                        <span class="text-slate-400 text-[10px]">+</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">P</kbd>
                    </div>
                </div>
                <!-- Cari Pelanggan -->
                <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-slate-800/40 last:border-0 last:pb-0">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Cari Pelanggan</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">F2</kbd>
                        <span class="text-slate-400 text-[10px]">atau</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">Alt</kbd>
                        <span class="text-slate-400 text-[10px]">+</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">C</kbd>
                    </div>
                </div>
                <!-- Cari Sales -->
                <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-slate-800/40 last:border-0 last:pb-0">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Cari Sales</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">F3</kbd>
                        <span class="text-slate-400 text-[10px]">atau</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">Alt</kbd>
                        <span class="text-slate-400 text-[10px]">+</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">S</kbd>
                    </div>
                </div>
                <!-- Daftar Hold -->
                <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-slate-800/40 last:border-0 last:pb-0">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Daftar Hold (Recall)</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">F4</kbd>
                        <span class="text-slate-400 text-[10px]">atau</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">Alt</kbd>
                        <span class="text-slate-400 text-[10px]">+</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">L</kbd>
                    </div>
                </div>
                <!-- Tunda Transaksi -->
                <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-slate-800/40 last:border-0 last:pb-0">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Tunda Transaksi (Hold)</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">F7</kbd>
                        <span class="text-slate-400 text-[10px]">atau</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">Alt</kbd>
                        <span class="text-slate-400 text-[10px]">+</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">H</kbd>
                    </div>
                </div>
                <!-- Cetak Ulang Struk -->
                <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-slate-800/40 last:border-0 last:pb-0">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Cetak Struk Terakhir</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">F8</kbd>
                        <span class="text-slate-400 text-[10px]">atau</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">Alt</kbd>
                        <span class="text-slate-400 text-[10px]">+</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">T</kbd>
                    </div>
                </div>
                <!-- Bayar / Checkout -->
                <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-slate-800/40 last:border-0 last:pb-0">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Proses Bayar (Checkout)</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">F9</kbd>
                        <span class="text-slate-400 text-[10px]">atau</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">Alt</kbd>
                        <span class="text-slate-400 text-[10px]">+</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">B</kbd>
                    </div>
                </div>
                <!-- Reset Transaksi -->
                <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-slate-800/40 last:border-0 last:pb-0">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Reset Transaksi</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">Alt</kbd>
                        <span class="text-slate-400 text-[10px]">+</span>
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">R</kbd>
                    </div>
                </div>
                <!-- F12 Bantuan -->
                <div class="flex items-center justify-between py-1.5 last:border-0 last:pb-0">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Panduan Bantuan</span>
                    <div class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-[10px] font-black text-slate-800 dark:text-slate-200">F12</kbd>
                    </div>
                </div>
            </div>
            
            <!-- Card Footer -->
            <div class="px-3.5 py-2.5 bg-slate-50/50 dark:bg-slate-900/50 border-t border-slate-200/50 dark:border-slate-800/50 text-[10px] text-center text-slate-500 dark:text-slate-400 font-medium">
                Diego Music Store ERP
            </div>
        </div>

        <!-- Floating Action Button (FAB) -->
        <button 
            @click="showShortcuts = !showShortcuts" 
            class="w-12 h-12 rounded-full bg-gradient-to-tr from-primary to-blue-500 hover:from-primaryHover hover:to-blue-600 text-white flex items-center justify-center shadow-lg shadow-primary/30 hover:scale-105 active:scale-95 transition-all duration-200 cursor-pointer relative group"
            title="Keyboard Shortcuts (F12)"
        >
            <!-- Keyboard Icon -->
            <i class="ph-bold ph-keyboard text-xl" x-show="!showShortcuts"></i>
            <!-- Close Icon -->
            <i class="ph-bold ph-x text-xl" x-show="showShortcuts" x-cloak></i>
            
            <!-- Hover Tooltip -->
            <div class="absolute bottom-full left-0 mb-3 whitespace-nowrap bg-slate-950/90 text-white text-[10px] font-black px-2.5 py-1 rounded-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-opacity duration-200 shadow-md">
                Panduan Shortcut (F12)
            </div>
        </button>
    </div>

    <!-- Reusable Global Confirmation Modal -->
    <x-pos.utility.confirm-modal />
</div>

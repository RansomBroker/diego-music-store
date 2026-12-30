<div>
@php
    $allMethodsRaw = $this->paymentMethods;
    if (empty($allMethodsRaw) || count($allMethodsRaw) === 0) {
        $allMethodsRaw = [
            (object)['id' => 1, 'code' => 'cash', 'name' => 'Tunai', 'parent_id' => null, 'parent' => null, 'children' => collect()],
            (object)['id' => 2, 'code' => 'debit', 'name' => 'Debit BCA', 'parent_id' => null, 'parent' => null, 'children' => collect()],
            (object)['id' => 3, 'code' => 'credit', 'name' => 'Piutang', 'parent_id' => null, 'parent' => null, 'children' => collect()],
        ];
    }

    $allMethodsCollection = collect($allMethodsRaw);
    $parentMethods = $allMethodsCollection->filter(fn ($m) => empty($m->parent_id) && !str_contains(strtolower($m->code), 'voucher'));

    $flatMethods = collect();
    foreach ($allMethodsCollection as $m) {
        $flatMethods->push($m);
        if (isset($m->children) && count($m->children) > 0) {
            foreach ($m->children as $child) {
                $flatMethods->push($child);
            }
        }
    }
@endphp

<x-pos-page::modal 
    :show="$show" 
    title="Detail Pembayaran" 
    closeAction="closePayment"
    maxWidth="lg"
>
    <!-- Grand Total Display & Details -->
    <div class="bg-slate-50 dark:bg-slate-900 p-5 rounded-2xl mb-6 border border-slate-100 dark:border-slate-800">
        <div class="text-center mb-4">
            <span class="text-xs text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider block mb-1">Total Tagihan</span>
            <span class="text-3xl font-black text-primary dark:text-blue-400">{{ $censorPrices ? '****' : \App\Helpers\FormatHelper::rupiah($this->effectiveGrandTotal) }}</span>
        </div>
        
        <div class="border-t border-slate-200/50 dark:border-slate-700/60 pt-3 space-y-2 text-xs">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 font-medium">
                <span>Subtotal</span>
                <span>{{ $censorPrices ? '****' : \App\Helpers\FormatHelper::rupiah($subtotal) }}</span>
            </div>
            
            @if ($discountAmount > 0)
                <div class="flex items-center justify-between text-green-600 dark:text-green-400 font-semibold">
                    <span class="flex items-center gap-1">
                        <i class="ph-bold ph-tag"></i> 
                        Diskon Transaksi @if ($discountType === 'percent')({{ $discountValue }}%)@endif
                    </span>
                    <span>{{ $censorPrices ? '****' : '- ' . \App\Helpers\FormatHelper::rupiah($discountAmount) }}</span>
                </div>
            @endif

            @if ($usePoints && $pointDiscountAmount > 0)
                <div class="flex items-center justify-between text-green-600 dark:text-green-400 font-semibold">
                    <span class="flex items-center gap-1"><i class="ph-bold ph-coins"></i> Potongan Poin @if ($redeemPoints > 0)({{ number_format($redeemPoints, 0, ',', '.') }} Poin)@endif</span>
                    <span>{{ $censorPrices ? '****' : '- ' . \App\Helpers\FormatHelper::rupiah($pointDiscountAmount) }}</span>
                </div>
            @endif

            @if ($taxAmount > 0)
                <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 font-medium">
                    <span>PPN (11%)</span>
                    <span>{{ $censorPrices ? '****' : \App\Helpers\FormatHelper::rupiah($taxAmount) }}</span>
                </div>
            @endif

            @if ($this->isPureCash && $this->roundingAmount !== 0)
                <div class="flex items-center justify-between font-semibold {{ $this->roundingAmount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                    <span class="flex items-center gap-1">
                        <i class="ph-bold ph-arrows-vertical"></i>
                        Pembulatan Cash ({{ \App\Helpers\CashRoundingHelper::directionLabel($roundingDirection) }})
                    </span>
                    <span>{{ $censorPrices ? '****' : \App\Helpers\CashRoundingHelper::formatSigned($this->roundingAmount) }}</span>
                </div>
            @endif
        </div>
    </div>

    @php
        $nonVoucherSelected = array_values(array_filter(
            $selectedPaymentMethods,
            fn ($m) => !str_contains(strtolower((string) $m), 'voucher')
        ));
        $primaryMethodCode = $nonVoucherSelected[0] ?? 'cash';
        $secondaryMethodCode = $nonVoucherSelected[1] ?? null;

        $primaryDbMethod = $parentMethods->firstWhere('code', $primaryMethodCode) ?? $flatMethods->firstWhere('code', $primaryMethodCode);
        $primaryMethodLabel = $primaryDbMethod
            ? ($primaryDbMethod->parent ? $primaryDbMethod->parent->name . ' (' . $primaryDbMethod->name . ')' : $primaryDbMethod->name)
            : ucfirst($primaryMethodCode);

        $secondaryDbMethod = $secondaryMethodCode
            ? ($parentMethods->firstWhere('code', $secondaryMethodCode) ?? $flatMethods->firstWhere('code', $secondaryMethodCode))
            : null;
        $secondaryMethodLabel = $secondaryDbMethod
            ? ($secondaryDbMethod->parent ? $secondaryDbMethod->parent->name . ' (' . $secondaryDbMethod->name . ')' : $secondaryDbMethod->name)
            : ($secondaryMethodCode ? ucfirst($secondaryMethodCode) : '');

        $primaryOptions = $parentMethods->reject(fn ($pm) => $secondaryMethodCode && $pm->code === $secondaryMethodCode);
        $secondaryOptions = $parentMethods->reject(fn ($pm) => $pm->code === $primaryMethodCode);
    @endphp

    <!-- Payment Method Selection (Single-select Primary + Optional 2nd Method Button) -->
    <div class="mb-6 space-y-3">
        <!-- Slot 1: Metode Pembayaran Utama -->
        <div x-data="{ open: false }" @click.outside="open = false">
            <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">
                {{ $secondaryMethodCode ? 'Metode Pembayaran 1' : 'Metode Pembayaran' }}
            </label>
            
            <div class="relative">
                <button
                    type="button"
                    @click="open = !open"
                    class="w-full flex items-center justify-between gap-2 px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold text-sm text-slate-800 dark:text-slate-200 focus:ring-2 focus:ring-primary-light dark:focus:ring-blue-955 transition-all text-left cursor-pointer select-none"
                >
                    <span class="inline-flex items-center gap-2 font-bold text-sm text-slate-800 dark:text-slate-100">
                        <span class="w-2 h-2 rounded-full bg-primary dark:bg-blue-400"></span>
                        <span>{{ $primaryMethodLabel }}</span>
                    </span>
                    <i class="ph-bold ph-caret-down text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                </button>

                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                    class="absolute z-50 left-0 right-0 mt-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-lg dark:shadow-slate-950/80 max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800"
                    style="display: none;"
                >
                    @foreach ($primaryOptions as $pm)
                        @php
                            $iconClass = 'ph-credit-card';
                            $bgClass = 'bg-blue-50 dark:bg-blue-950/30 text-blue-600 dark:text-blue-455';
                            if ($pm->code === 'cash') {
                                $iconClass = 'ph-money';
                                $bgClass = 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-600 dark:text-emerald-450';
                            } elseif ($pm->code === 'credit') {
                                $iconClass = 'ph-hand-coins';
                                $bgClass = 'bg-amber-50 dark:bg-amber-950/30 text-amber-600 dark:text-amber-455';
                            }
                        @endphp

                        <button
                            type="button"
                            wire:key="primary-pm-{{ $pm->code }}"
                            wire:click="selectPrimaryPaymentMethod('{{ $pm->code }}')"
                            @click="open = false"
                            class="w-full flex items-center justify-between px-4 py-3 text-left hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-colors cursor-pointer"
                        >
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 {{ $bgClass }} rounded-lg flex items-center justify-center">
                                    <i class="ph-bold {{ $iconClass }} text-base"></i>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-sm font-semibold text-slate-750 dark:text-slate-300">{{ $pm->name }}</span>
                                    @if (isset($pm->children) && count($pm->children) > 0)
                                        <span class="text-[10px] text-slate-400 font-medium">Sub-metode: {{ $pm->children->pluck('name')->implode(', ') }}</span>
                                    @endif
                                </div>
                            </div>
                            @if ($pm->code === $primaryMethodCode)
                                <i class="ph-bold ph-check text-primary dark:text-blue-400 text-sm"></i>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Slot 2: Metode Pembayaran Kedua (atau Tombol Tambah) -->
        @if ($secondaryMethodCode)
            <div wire:key="secondary-payment-slot-{{ $secondaryMethodCode }}">
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                        Metode Pembayaran 2
                    </label>
                    <button
                        type="button"
                        wire:key="btn-remove-secondary-{{ $secondaryMethodCode }}"
                        wire:click="removeSecondaryPaymentMethod('{{ $secondaryMethodCode }}')"
                        class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 hover:text-rose-700 dark:text-rose-400 dark:hover:text-rose-300 transition-colors cursor-pointer"
                    >
                        <i class="ph-bold ph-trash text-xs"></i>
                        <span>Hapus Metode 2</span>
                    </button>
                </div>

                <div class="relative" x-data="{ open2: false }" @click.outside="open2 = false">
                    <button
                        type="button"
                        @click="open2 = !open2"
                        class="w-full flex items-center justify-between gap-2 px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-semibold text-sm text-slate-800 dark:text-slate-200 focus:ring-2 focus:ring-primary-light dark:focus:ring-blue-955 transition-all text-left cursor-pointer select-none"
                    >
                        <span class="inline-flex items-center gap-2 font-bold text-sm text-slate-800 dark:text-slate-100">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>{{ $secondaryMethodLabel }}</span>
                        </span>
                        <i class="ph-bold ph-caret-down text-slate-400 transition-transform duration-200" :class="open2 ? 'rotate-180' : ''"></i>
                    </button>

                    <div
                        x-show="open2"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                        class="absolute z-50 left-0 right-0 mt-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-lg dark:shadow-slate-950/80 max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800"
                        style="display: none;"
                    >
                        @foreach ($secondaryOptions as $pm)
                            @php
                                $iconClass = 'ph-credit-card';
                                $bgClass = 'bg-blue-50 dark:bg-blue-950/30 text-blue-600 dark:text-blue-455';
                                if ($pm->code === 'cash') {
                                    $iconClass = 'ph-money';
                                    $bgClass = 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-600 dark:text-emerald-450';
                                } elseif ($pm->code === 'credit') {
                                    $iconClass = 'ph-hand-coins';
                                    $bgClass = 'bg-amber-50 dark:bg-amber-950/30 text-amber-600 dark:text-amber-455';
                                }
                            @endphp

                            <button
                                type="button"
                                wire:key="secondary-pm-{{ $pm->code }}"
                                wire:click="selectSecondaryPaymentMethod('{{ $pm->code }}')"
                                @click="open2 = false"
                                class="w-full flex items-center justify-between px-4 py-3 text-left hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-colors cursor-pointer"
                            >
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 {{ $bgClass }} rounded-lg flex items-center justify-center">
                                        <i class="ph-bold {{ $iconClass }} text-base"></i>
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-sm font-semibold text-slate-750 dark:text-slate-300">{{ $pm->name }}</span>
                                        @if (isset($pm->children) && count($pm->children) > 0)
                                            <span class="text-[10px] text-slate-400 font-medium">Sub-metode: {{ $pm->children->pluck('name')->implode(', ') }}</span>
                                        @endif
                                    </div>
                                </div>
                                @if ($pm->code === $secondaryMethodCode)
                                    <i class="ph-bold ph-check text-primary dark:text-blue-400 text-sm"></i>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        @elseif ($parentMethods->count() > 1)
            <div wire:key="add-secondary-payment-wrapper">
                <button
                    type="button"
                    wire:key="btn-add-secondary-payment"
                    wire:click="addSecondaryPaymentMethod"
                    class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 text-xs font-bold text-primary dark:text-blue-400 hover:bg-primary/5 dark:hover:bg-blue-950/30 hover:border-primary/50 transition-all cursor-pointer"
                >
                    <i class="ph-bold ph-plus-circle text-sm"></i>
                    <span>Tambah Pembayaran Lainnya</span>
                </button>
            </div>
        @endif
    </div>

    <!-- Payment Inputs -->
    <div class="space-y-4 mb-6">
        @foreach ($nonVoucherSelected as $method)
            @php
                $dbMethod = $parentMethods->firstWhere('code', $method) ?? $flatMethods->firstWhere('code', $method);
                $methodName = $dbMethod ? $dbMethod->name : ucfirst($method);
                $hasChildren = $dbMethod && isset($dbMethod->children) && count($dbMethod->children) > 0;
                
                $iconClass = 'ph-credit-card';
                if ($method === 'cash') {
                    $iconClass = 'ph-money';
                } elseif ($method === 'credit') {
                    $iconClass = 'ph-hand-coins';
                }
            @endphp
            
            <div class="p-4 bg-slate-50/50 dark:bg-slate-900/30 rounded-2xl border border-slate-100 dark:border-slate-800" wire:key="payment-method-{{ $method }}">
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="ph-bold {{ $iconClass }} text-base text-primary dark:text-blue-400"></i>
                        Nominal {{ $methodName }}
                    </label>
                    @if (count($selectedPaymentMethods) === 1)
                        <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">
                            {{ $method === 'cash' ? 'Uang Pas' : 'Bayar Penuh' }}
                        </span>
                    @else
                        @php
                            $otherSum = 0;
                            foreach ($selectedPaymentMethods as $otherMethod) {
                                if ($otherMethod !== $method) {
                                    $otherSum += intval($paymentAmounts[$otherMethod] ?? ($otherMethod === 'cash' ? $amountCash : ($otherMethod === 'debit' ? $amountDebit : ($otherMethod === 'credit' ? $amountCredit : 0))));
                                }
                            }
                            $remaining = max(0, (int)$grandTotal - $otherSum);
                        @endphp
                        <button type="button"
                                wire:click="$set('paymentAmounts.{{ $method }}', {{ $remaining }})"
                                class="text-[10px] bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 font-bold px-2.5 py-1 rounded hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors uppercase tracking-wider cursor-pointer"
                        >
                            Sisa Tagihan
                        </button>
                    @endif
                </div>

                {{-- Sub-method Dropdown if Parent has Children --}}
                @if ($hasChildren)
                    <div class="mb-3">
                        <label class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">
                            Pilih Bank / Sub-Metode {{ $methodName }}
                        </label>
                        <select 
                            wire:model="paymentSubMethods.{{ $method }}" 
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold text-sm focus:ring-2 focus:ring-primary text-slate-800 dark:text-slate-100 cursor-pointer"
                        >
                            <option value="">-- Pilih Bank / Sub-Metode --</option>
                            @foreach ($dbMethod->children as $child)
                                <option value="{{ $child->name }}">{{ $child->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                
                @if ($method === 'debit')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-400 dark:text-slate-500 text-sm z-10">Rp</span>
                            <x-money-input 
                                wire:model.live.debounce.500ms="amountDebit" 
                                wire:keyup="distributePaymentAmounts" 
                                class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold text-base focus:ring-2 focus:ring-primary-light dark:focus:ring-blue-955 text-slate-850 dark:text-slate-100" 
                                placeholder="0" />
                        </div>
                        <div class="relative">
                            <input type="text" 
                                   wire:model="debitRef" 
                                   class="w-full px-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold text-sm focus:ring-2 focus:ring-primary-light dark:focus:ring-blue-955 text-slate-800 dark:text-slate-100" 
                                   placeholder="No. Bukti / Ref (Opsional)">
                        </div>
                    </div>
                @elseif ($method === 'cash')
                    @php
                        $quickAmounts = $dbMethod ? $dbMethod->getQuickAmountsList() : [];
                        $otherSumForCash = 0;
                        foreach ($selectedPaymentMethods as $otherMethod) {
                            if ($otherMethod !== 'cash') {
                                $otherSumForCash += intval($paymentAmounts[$otherMethod] ?? ($otherMethod === 'debit' ? $amountDebit : ($otherMethod === 'credit' ? $amountCredit : 0)));
                            }
                        }
                        $exactCashAmount = max(0, $this->effectiveGrandTotal - $otherSumForCash);
                    @endphp
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-400 dark:text-slate-500 text-sm z-10">Rp</span>
                        <x-money-input 
                            wire:model.live.debounce.500ms="amountCash" 
                            wire:keyup="distributePaymentAmounts" 
                            class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold text-base focus:ring-2 focus:ring-primary-light dark:focus:ring-blue-955 text-slate-800 dark:text-slate-100" 
                            placeholder="0" />
                    </div>
                    @if ($this->isPureCash)
                        <div class="mt-2.5 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/70 space-y-2" wire:key="cash-rounding-controls">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider">Pembulatan Cash</span>
                                <span class="text-[11px] font-bold {{ $this->roundingAmount > 0 ? 'text-amber-600 dark:text-amber-400' : ($this->roundingAmount < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400') }}">
                                    {{ $this->roundingAmount === 0 ? 'Sudah bulat' : \App\Helpers\CashRoundingHelper::formatSigned($this->roundingAmount) }}
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 overflow-hidden text-[11px] font-bold">
                                    <button type="button" wire:click="setRoundingDirection('up')" class="px-2.5 py-1 cursor-pointer transition-colors {{ $roundingDirection === 'up' ? 'bg-primary text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                                        Round Up
                                    </button>
                                    <button type="button" wire:click="setRoundingDirection('down')" class="px-2.5 py-1 border-l border-slate-200 dark:border-slate-700 cursor-pointer transition-colors {{ $roundingDirection === 'down' ? 'bg-primary text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                                        Round Down
                                    </button>
                                    <button type="button" wire:click="setRoundingDirection('none')" class="px-2.5 py-1 border-l border-slate-200 dark:border-slate-700 cursor-pointer transition-colors {{ $roundingDirection === 'none' ? 'bg-slate-700 text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                                        Off
                                    </button>
                                </div>
                                @if ($roundingDirection !== 'none')
                                    <div class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 overflow-hidden text-[11px] font-bold">
                                        @foreach (\App\Helpers\CashRoundingHelper::ALLOWED_UNITS as $unitOpt)
                                            <button type="button" wire:click="setRoundingUnit({{ $unitOpt }})" class="px-2 py-1 {{ ! $loop->first ? 'border-l border-slate-200 dark:border-slate-700' : '' }} cursor-pointer transition-colors {{ (int) $roundingUnit === $unitOpt ? 'bg-amber-500 text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                                                Rp {{ number_format($unitOpt, 0, ',', '.') }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                    @if (! empty($quickAmounts))
                        <div class="flex flex-wrap gap-1.5 mt-2.5" wire:key="cash-quick-amounts">
                            <button
                                type="button"
                                wire:click="setExactAmount('cash')"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-bold border transition-all cursor-pointer {{ (int) $amountCash === $exactCashAmount ? 'bg-primary text-white border-primary shadow-sm' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-primary hover:text-primary dark:hover:border-blue-500 dark:hover:text-blue-400' }}"
                            >
                                Uang Pas
                            </button>
                            @foreach ($quickAmounts as $nominal)
                                <button
                                    type="button"
                                    wire:key="cash-quick-btn-{{ $nominal }}"
                                    wire:click="setQuickAmount('cash', {{ (int) $nominal }})"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold border transition-all cursor-pointer {{ (int) $amountCash === (int) $nominal ? 'bg-primary text-white border-primary shadow-sm' : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-primary hover:text-primary dark:hover:border-blue-500 dark:hover:text-blue-400' }}"
                                >
                                    Rp {{ number_format((int) $nominal, 0, ',', '.') }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                @elseif ($method === 'credit')
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-400 dark:text-slate-500 text-sm z-10">Rp</span>
                        <x-money-input 
                            wire:model.live.debounce.500ms="amountCredit" 
                            wire:keyup="distributePaymentAmounts" 
                            class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold text-base focus:ring-2 focus:ring-primary-light dark:focus:ring-blue-955 text-slate-850 dark:text-slate-100" 
                            placeholder="0" />
                    </div>
                @else
                    @php
                        $refPlaceholder = 'No. Bukti / Ref (Opsional)';
                        if (str_contains(strtolower($method), 'complimentary')) {
                            $refPlaceholder = 'Alasan / Catatan Complimentary';
                        }
                    @endphp
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-400 dark:text-slate-500 text-sm z-10">Rp</span>
                            <x-money-input 
                                wire:model.live.debounce.500ms="paymentAmounts.{{ $method }}" 
                                wire:keyup="distributePaymentAmounts" 
                                class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold text-base focus:ring-2 focus:ring-primary-light dark:focus:ring-blue-955 text-slate-850 dark:text-slate-100" 
                                placeholder="0" />
                        </div>
                        <div class="relative">
                            <input type="text" 
                                   wire:model="paymentRefs.{{ $method }}" 
                                   class="w-full px-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold text-sm focus:ring-2 focus:ring-primary-light dark:focus:ring-blue-955 text-slate-800 dark:text-slate-100" 
                                   placeholder="{{ $refPlaceholder }}">
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Catatan Transaksi -->
    <div class="mb-6">
        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2.5">Catatan Transaksi (Opsional)</label>
        <textarea 
            wire:model="notes" 
            rows="2" 
            class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-medium text-sm text-slate-800 dark:text-slate-200 focus:ring-2 focus:ring-primary-light dark:focus:ring-blue-955 transition-all outline-none resize-none placeholder:text-slate-400"
            placeholder="Tuliskan catatan tambahan jika ada..."
        ></textarea>
    </div>

    @php
        $totalPaid = 0;
        foreach ($selectedPaymentMethods as $method) {
            $totalPaid += intval($paymentAmounts[$method] ?? ($method === 'cash' ? $amountCash : ($method === 'debit' ? $amountDebit : ($method === 'credit' ? $amountCredit : 0))));
        }
        
        $change = max(0, $totalPaid - $this->effectiveGrandTotal);
    @endphp

    <!-- Voucher Input Section -->
    <div class="mb-6">
        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2.5">Punya Kode Voucher?</label>
        <div class="space-y-2">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="relative flex items-center gap-1.5">
                    <input type="text" 
                           wire:model="voucherCodeInput" 
                           class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold uppercase text-sm focus:ring-2 focus:ring-primary text-slate-900 dark:text-white" 
                           placeholder="e.g. PROMO50K">
                    <button type="button" 
                            wire:click="validateAndApplyVoucher" 
                            class="px-3 py-2.5 bg-primary hover:bg-primary-dark text-white rounded-xl font-bold text-xs whitespace-nowrap cursor-pointer shadow-sm">
                        Cek & Pasang
                    </button>
                </div>
                @if (in_array('voucher', $selectedPaymentMethods))
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-400 dark:text-slate-500 text-sm z-10">Rp</span>
                    <x-money-input 
                        wire:model.live.debounce.500ms="paymentAmounts.voucher" 
                        wire:keyup="distributePaymentAmounts" 
                        class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-bold text-base focus:ring-2 focus:ring-primary text-slate-850 dark:text-slate-100" 
                        placeholder="0" />
                </div>
                @endif
            </div>
            @if ($voucherValidationMessage)
                <div class="p-2.5 rounded-xl text-xs font-semibold {{ $voucherIsValid ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/60' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 border border-rose-200/60 dark:border-rose-800/60' }}">
                    {{ $voucherValidationMessage }}
                </div>
            @endif
        </div>
    </div>

    <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 mb-6">
        <div>
            <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 block">Total Dibayar</span>
            <span class="text-xs text-slate-400 dark:text-slate-500 font-medium">Dari seluruh metode</span>
        </div>
        <span class="text-lg font-bold text-slate-850 dark:text-slate-200">
            {{ $censorPrices ? '****' : 'Rp ' . number_format($totalPaid, 0, ',', '.') }}
        </span>
    </div>

    @if (in_array('cash', $selectedPaymentMethods) && $change > 0)
        <div class="flex items-center justify-between p-4 bg-emerald-50 dark:bg-emerald-950/20 rounded-2xl border border-emerald-100/50 dark:border-emerald-955/50 mb-6">
            <span class="text-sm font-semibold text-emerald-800 dark:text-emerald-400">Kembalian</span>
            <span class="text-xl font-bold text-emerald-600 dark:text-emerald-400">
                {{ $censorPrices ? '****' : 'Rp ' . number_format($change, 0, ',', '.') }}
            </span>
        </div>
    @elseif (!in_array('cash', $selectedPaymentMethods) && !in_array('credit', $selectedPaymentMethods) && $totalPaid != $grandTotal)
        <div class="flex items-center justify-between p-4 bg-red-50 dark:bg-red-950/20 rounded-2xl border border-red-100/50 dark:border-red-955/50 mb-6">
            <span class="text-sm font-semibold text-red-800 dark:text-red-400">Status Pembayaran</span>
            <span class="text-xs font-bold text-red-650 dark:text-red-400">
                {{ $censorPrices ? 'Nominal harus pas dengan total tagihan' : 'Nominal harus pas Rp ' . number_format($grandTotal, 0, ',', '.') }}
            </span>
        </div>
    @elseif (in_array('credit', $selectedPaymentMethods) && $totalPaid < $grandTotal)
        <div class="flex items-center justify-between p-4 bg-amber-50 dark:bg-amber-950/20 rounded-2xl border border-amber-100/50 dark:border-amber-955/50 mb-6">
            <span class="text-sm font-semibold text-amber-800 dark:text-amber-400">Sisa Utang / Piutang Pelanggan</span>
            <span class="text-xl font-bold text-amber-600 dark:text-amber-400">
                {{ $censorPrices ? '****' : 'Rp ' . number_format($grandTotal - $totalPaid, 0, ',', '.') }}
            </span>
        </div>
    @endif

    <!-- WhatsApp Receipt Phone Input -->
    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 mb-6 space-y-2">
        <div class="flex items-center justify-between">
            <label class="text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1.5 uppercase tracking-wider">
                <i class="ph-bold ph-whatsapp-logo text-emerald-500 text-base"></i>
                <span>Kirim Bukti ke WhatsApp (Opsional)</span>
            </label>
            @if (!empty(trim($customerPhone ?? '')))
                <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-md flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Nomor Terisi
                </span>
            @endif
        </div>
        <div class="relative">
            <input 
                type="text" 
                wire:model.live.debounce.500ms="customerPhone" 
                placeholder="08xxxxxxxxxx (Kosongkan jika tidak kirim WA)"
                class="w-full pl-3.5 pr-8 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl outline-none font-semibold text-sm focus:ring-2 focus:ring-emerald-500 text-slate-800 dark:text-slate-100 placeholder:text-slate-400"
            />
            @if (!empty(trim($customerPhone ?? '')))
                <button 
                    type="button" 
                    wire:click="$set('customerPhone', '')" 
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 text-sm transition-colors cursor-pointer"
                    title="Kosongkan nomor WA"
                >
                    <i class="ph-bold ph-x-circle"></i>
                </button>
            @endif
        </div>
        <p class="text-[11px] text-slate-400 font-medium">
            @if (!empty(trim($customerPhone ?? '')))
                Bukti struk akan dikirim langsung via WhatsApp ke <strong class="text-emerald-600 dark:text-emerald-400">{{ $customerPhone }}</strong>.
            @else
                Isi nomor WA atau pilih data pelanggan untuk mengaktifkan opsi kirim bukti transaksi via WhatsApp.
            @endif
        </p>
    </div>

    <!-- Action Buttons -->
    @if (!empty(trim($customerPhone ?? '')))
        <div class="space-y-2.5">
            <!-- Cetak Struk & Kirim Bukti ke WA -->
            <button 
                type="button" 
                wire:click="checkout(true)" 
                wire:loading.attr="disabled"
                class="w-full py-3.5 px-5 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-600/20 transition-all flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <i class="ph-bold ph-whatsapp-logo text-xl" wire:loading.remove wire:target="checkout"></i>
                <i class="ph ph-spinner-gap animate-spin text-xl" wire:loading wire:target="checkout"></i>
                <span>Cetak Struk & Kirim Bukti ke WA</span>
            </button>

            <!-- Cetak Struk Saja -->
            <button 
                type="button" 
                wire:click="checkout(false)" 
                wire:loading.attr="disabled"
                class="w-full py-2.5 px-4 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold text-xs rounded-xl transition-all flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
            >
                <i class="ph-bold ph-printer text-sm"></i>
                <span>Hanya Cetak Struk (Kertas)</span>
            </button>
        </div>
    @else
        <!-- Action Button (Hanya Cetak Struk jika tidak ada nomor WA / pelanggan ber-WA) -->
        <x-pos.utility.button 
            wire:click="checkout(false)" 
            variant="success" 
            size="lg" 
            icon="ph-printer-active" 
            loading="checkout"
        >
            Konfirmasi & Cetak Struk
        </x-pos.utility.button>
    @endif
</x-pos-page::modal>
</div>

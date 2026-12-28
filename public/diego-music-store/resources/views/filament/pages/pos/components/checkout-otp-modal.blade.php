@php
    $isOpOnly = $checkoutOtpMode === 'operational_only';
    $requiresOtp = \App\Helpers\PosOtpHelper::requiresOtp(Auth::user()) && ($isOpOnly || $this->hasOperationalItems || $this->hasFullManualDiscount || $this->hasRestrictedManualDiscount);
    $operationalItems = $isOpOnly
        ? collect($cart)
        : collect($cart)->filter(fn ($it) => ! empty($it['operational_type']));
    $operationalNominalTotal = $operationalItems->sum(fn ($it) => intval($it['price'] ?? 0) * intval($it['qty'] ?? 1));
    $branchOpTypes = $this->operationalTypes;
@endphp

<x-pos.modal
    wire:model="showCheckoutOtpModal"
    title="{{ $isOpOnly ? 'Konfirmasi Pengeluaran Operasional' : 'Otorisasi PIN / OTP POS' }}"
    subtitle="{{ $isOpOnly ? 'Pilih jenis operasional, lengkapi detail opsional, dan konfirmasi.' : 'Transaksi memerlukan otorisasi PIN/OTP (item operasional, diskon nota 100%, atau diskon manual pada produk yang memerlukan PIN).' }}"
    icon="ph-shield-check"
    maxWidth="md"
>
    <div class="space-y-4">
        @if ($operationalItems->isNotEmpty())
            <div class="rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50/70 dark:bg-indigo-950/30 p-3 space-y-2">
                <div class="text-xs font-bold text-indigo-800 dark:text-indigo-200 uppercase tracking-wider">
                    Ringkasan Item Operasional
                </div>
                <div class="space-y-1 max-h-36 overflow-y-auto">
                    @foreach ($operationalItems as $opItem)
                        @php
                            $opNominal = intval($opItem['price'] ?? 0) * intval($opItem['qty'] ?? 1);
                        @endphp
                        <div class="flex items-start justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 dark:text-slate-100 truncate">{{ $opItem['name'] }}</div>
                                <div class="text-[11px] text-indigo-700 dark:text-indigo-300 font-semibold">
                                    {{ $opItem['qty'] }} pcs
                                </div>
                            </div>
                            <div class="font-bold text-slate-700 dark:text-slate-200 whitespace-nowrap">
                                Rp {{ number_format($opNominal, 0, ',', '.') }}
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="pt-2 border-t border-indigo-200 dark:border-indigo-800 flex items-center justify-between text-xs font-black text-indigo-900 dark:text-indigo-100">
                    <span>Total Nilai Nominal Harga Jual</span>
                    <span>Rp {{ number_format($operationalNominalTotal, 0, ',', '.') }}</span>
                </div>
            </div>
        @endif

        @if ($isOpOnly)
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider mb-1">
                        Jenis Operasional <span class="text-rose-500">*</span>
                    </label>
                    <select
                        wire:model="operationalTypeSelection"
                        class="w-full px-3 py-2.5 text-sm font-bold rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                    >
                        <option value="">— Pilih Jenis Operasional —</option>
                        @foreach ($branchOpTypes as $opKey => $opLabel)
                            <option value="{{ $opKey }}">{{ $opLabel }}</option>
                        @endforeach
                    </select>
                    @if ($operationalFormError !== '')
                        <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">
                            {{ $operationalFormError }}
                        </p>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider mb-1">
                            Tujuan <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                        </label>
                        <input
                            type="text"
                            wire:model="operationalPurpose"
                            placeholder="Contoh: Display toko, event..."
                            class="w-full px-3 py-2 text-sm font-semibold rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider mb-1">
                            Penerima <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                        </label>
                        <input
                            type="text"
                            wire:model="operationalRecipient"
                            placeholder="Nama penerima / divisi..."
                            class="w-full px-3 py-2 text-sm font-semibold rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                        />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider mb-1">
                        Catatan <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                    </label>
                    <textarea
                        rows="2"
                        wire:model="operationalNotes"
                        placeholder="Catatan tambahan pengeluaran operasional..."
                        class="w-full px-3 py-2 text-sm font-semibold rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none resize-none"
                    ></textarea>
                </div>
            </div>
        @endif

        @if ($requiresOtp)
            <div class="space-y-2 pt-2 border-t border-slate-200 dark:border-slate-700">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider">
                    Masukkan PIN / OTP 6 Digit (Backoffice)
                </label>
                <input
                    type="text"
                    inputmode="numeric"
                    maxlength="6"
                    wire:model="checkoutOtpCode"
                    wire:keydown.enter.prevent="confirmCheckoutOtp"
                    placeholder="••••••"
                    class="w-full px-4 py-3 text-center text-2xl font-mono font-black tracking-[0.4em] rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                />
                @if ($checkoutOtpError !== '')
                    <p class="text-xs font-semibold text-rose-600 dark:text-rose-400">
                        {{ $checkoutOtpError }}
                    </p>
                @else
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Minta kode OTP 6 digit aktif dari Owner di Backoffice untuk melanjutkan.
                    </p>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50/70 dark:bg-emerald-950/30 p-3 flex items-center gap-2 text-xs font-semibold text-emerald-800 dark:text-emerald-200">
                <i class="ph-bold ph-check-circle text-base"></i>
                <span>Akun Owner: otorisasi PIN/OTP otomatis dilewati (bypass).</span>
            </div>
        @endif

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-700">
            <x-pos.utility.button type="button" variant="secondary" wire:click="closeCheckoutOtpModal">
                Batal
            </x-pos.utility.button>
            <x-pos.utility.button type="button" variant="primary" icon="ph-check" wire:click="confirmCheckoutOtp">
                {{ $isOpOnly ? 'Simpan Operasional' : 'Verifikasi & Lanjutkan' }}
            </x-pos.utility.button>
        </div>
    </div>
</x-pos.modal>

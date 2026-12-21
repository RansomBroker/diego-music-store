{{-- ===================== REUSABLE MODAL: FORM TAMBAH / EDIT ===================== --}}
<x-pos.modal
    wire:model="showModal"
    :title="$isEditing ? 'Ubah Metode Pembayaran' : 'Tambah Metode Pembayaran'"
    :subtitle="$isEditing ? 'Perbarui detail metode pembayaran terpilih' : 'Tambahkan metode pembayaran baru ke sistem'"
    :icon="$isEditing ? 'ph-pencil-simple' : 'ph-credit-card'"
    maxWidth="lg"
>
    <form wire:submit.prevent="save" class="space-y-4">
        <!-- Nama Metode Pembayaran -->
        <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Nama Metode Pembayaran <span class="text-rose-500">*</span></label>
            <input
                type="text"
                wire:model="name"
                wire:keyup="$set('code', require('slugify') ? slugify(name) : name.toLowerCase().replace(/ /g, '-').replace(/[^\w-]+/g, ''))"
                class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:border-primary dark:focus:border-blue-500 focus:ring-1 focus:ring-primary dark:focus:ring-blue-500 focus:outline-none transition-colors"
                placeholder="e.g. QRIS, Transfer Mandiri"
            >
            @error('name') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
        </div>

        <!-- Kode Unik -->
        <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Kode Unik (Slug) <span class="text-rose-500">*</span></label>
            <input
                type="text"
                wire:model="code"
                class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:border-primary dark:focus:border-blue-500 focus:ring-1 focus:ring-primary dark:focus:ring-blue-500 focus:outline-none transition-colors"
                placeholder="e.g. qris, transfer-mandiri"
            >
            @error('code') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
        </div>

        <!-- Kategori / Parent Group (Opsional) -->
        <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Kategori / Parent Group (Opsional)</label>
            <select
                wire:model.live="parent_id"
                @disabled($editingHasChildren)
                class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:border-primary dark:focus:border-blue-500 focus:ring-1 focus:ring-primary dark:focus:ring-blue-500 focus:outline-none transition-colors disabled:opacity-60 disabled:cursor-not-allowed"
            >
                <option value="">Tanpa Parent (Metode Utama / Standalone)</option>
                @foreach ($parentOptions as $parent)
                    <option value="{{ $parent->id }}">{{ $parent->name }} ({{ $parent->code }})</option>
                @endforeach
            </select>
            @if ($editingHasChildren)
                <span class="text-[11px] text-blue-600 dark:text-blue-400 mt-1 block">Metode ini sudah memiliki sub-metode sehingga dikunci sebagai Parent Group.</span>
            @else
                <span class="text-[11px] text-slate-400 mt-1 block">Pilih jika metode ini adalah sub-metode (misal: BCA di bawah Debit Card). Kosongkan jika ini adalah Metode Utama atau Standalone (misal: Cash, Shopee).</span>
            @endif
            @error('parent_id') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
        </div>

        <!-- Akun Hubungan (COA) -->
        @if ($editingHasChildren)
            <div class="p-3 rounded-xl border border-blue-200 dark:border-blue-800/60 bg-blue-50/70 dark:bg-blue-950/30 flex items-start gap-2.5">
                <i class="ph-bold ph-info text-blue-600 dark:text-blue-400 text-base mt-0.5 flex-shrink-0"></i>
                <div class="text-xs text-blue-800 dark:text-blue-300 leading-relaxed">
                    <span class="font-bold block">Akun Akuntansi (COA) Diatur di Sub-Metode</span>
                    Metode ini adalah <strong>Parent Group</strong> yang memiliki sub-metode. Untuk mencegah anomali jurnal, COA hanya diatur pada masing-masing sub-metode (child), bukan pada parent.
                </div>
            </div>
        @else
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                    Akun Akuntansi (COA)
                    @if ($parent_id)
                        <span class="text-rose-500">*</span>
                    @endif
                </label>
                <select
                    wire:model="account_id"
                    class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:border-primary dark:focus:border-blue-500 focus:ring-1 focus:ring-primary dark:focus:ring-blue-500 focus:outline-none transition-colors"
                >
                    <option value="">Pilih Akun Perkiraan...</option>
                    @foreach ($accounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                    @endforeach
                </select>
                @if ($parent_id)
                    <span class="text-[11px] text-slate-400 mt-1 block">Wajib dipilih untuk sub-metode. Jika parent sebelumnya memiliki COA, COA parent akan otomatis dikosongkan.</span>
                @endif
                @error('account_id') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>
        @endif

        <!-- Status Aktif -->
        <div class="flex items-center gap-2 pt-2">
            <input
                type="checkbox"
                wire:model="is_active"
                id="is_active_checkbox"
                class="rounded border-slate-300 dark:border-slate-700 text-primary focus:ring-primary focus:ring-opacity-50"
            >
            <label for="is_active_checkbox" class="text-xs font-semibold text-slate-600 dark:text-slate-400 cursor-pointer select-none">
                Metode Pembayaran Aktif
            </label>
        </div>

        @if ($parent_id)
            <!-- Default Sub-Metode Switch -->
            <div class="flex items-center justify-between p-3 border border-slate-200 dark:border-slate-700 rounded-xl bg-slate-50/50 dark:bg-slate-950/40">
                <div>
                    <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Jadikan Default Group</span>
                    <span class="block text-[10px] text-slate-400 dark:text-slate-500">Otomatis terpilih saat group metode pembayaran ini dipilih di POS</span>
                </div>
                <label class="relative inline-flex items-center cursor-pointer select-none">
                    <input type="checkbox" wire:model="is_default" class="sr-only peer">
                    <div class="w-9 h-5 bg-slate-200 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-slate-600 peer-checked:bg-primary"></div>
                </label>
            </div>
        @else
            <!-- Tombol Nominal Cepat POS (Opsional) -->
            <div class="p-3.5 border border-slate-200 dark:border-slate-700 rounded-xl bg-slate-50/50 dark:bg-slate-950/40 space-y-2.5">
                <div>
                    <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Tombol Nominal Cepat POS (Opsional)</span>
                    <span class="block text-[11px] text-slate-400 dark:text-slate-500">Daftar pecahan yang muncul di layar bayar POS dan langsung mengganti nilai nominal saat diklik.</span>
                </div>

                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">Rp</span>
                        <input
                            type="text"
                            inputmode="numeric"
                            wire:model="quickAmountInput"
                            @keydown.enter.prevent="$wire.addQuickAmount()"
                            placeholder="Contoh: 50000"
                            class="w-full pl-9 pr-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm font-semibold text-slate-900 dark:text-white focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none"
                        >
                    </div>
                    <x-pos.utility.button
                        type="button"
                        variant="secondary"
                        size="sm"
                        icon="ph-plus"
                        wire:click="addQuickAmount"
                    >
                        Tambah
                    </x-pos.utility.button>
                </div>
                @error('quickAmountInput') <span class="text-xs text-rose-500 block">{{ $message }}</span> @enderror

                @if (! empty($quick_amounts))
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        @foreach ($quick_amounts as $idx => $nominal)
                            <span
                                wire:key="quick-amount-chip-{{ $idx }}-{{ $nominal }}"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 shadow-sm"
                            >
                                <span>Rp {{ number_format((int) $nominal, 0, ',', '.') }}</span>
                                <button
                                    type="button"
                                    wire:click="removeQuickAmount({{ $idx }})"
                                    class="text-slate-400 hover:text-rose-500 transition-colors cursor-pointer"
                                    title="Hapus nominal"
                                >
                                    <i class="ph-bold ph-x text-[10px]"></i>
                                </button>
                            </span>
                        @endforeach
                    </div>
                @else
                    <div class="text-[11px] text-slate-400 italic">Belum ada tombol nominal cepat.</div>
                @endif
            </div>
        @endif

        <!-- Footer Buttons -->
        <div class="flex items-center justify-end gap-3 pt-5 border-t border-slate-200 dark:border-slate-800">
            <x-pos.utility.button
                type="button"
                variant="secondary"
                wire:click="$set('showModal', false)"
            >
                Batal
            </x-pos.utility.button>
            <x-pos.utility.button
                type="submit"
                variant="primary"
                icon="ph-check"
            >
                {{ $isEditing ? 'Simpan Perubahan' : 'Tambah Metode' }}
            </x-pos.utility.button>
        </div>
    </form>
</x-pos.modal>

<!-- Modal: Edit Transaksi Kas -->
@php
    $editTitle = match ($editType) {
        'in' => 'Edit Kas Masuk',
        'transfer' => 'Edit Setor / Transfer Kas',
        default => 'Edit Kas Keluar',
    };
    $editAccent = match ($editType) {
        'in' => 'emerald',
        'transfer' => 'blue',
        default => 'rose',
    };
    $editFocusBorder = match ($editType) {
        'in' => 'focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500',
        'transfer' => 'focus:border-blue-500 focus:ring-1 focus:ring-blue-500',
        default => 'focus:border-rose-500 focus:ring-1 focus:ring-rose-500',
    };
    $editOptions = collect($editType === 'in' ? $inflowSources : $outflowDestinations)->map(fn ($acc) => [
        'value' => (string) $acc->id,
        'label' => (string) $acc->name,
        'sublabel' => (string) $acc->code,
    ])->values()->all();
@endphp

<x-pos.modal
    wire:model="showEditModal"
    :title="$editTitle"
    :subtitle="$editTransactionNo ? 'No. Transaksi: ' . $editTransactionNo : 'Perbarui detail transaksi kas harian'"
    icon="ph-pencil-simple"
    maxWidth="md"
>
    <form wire:submit.prevent="updateTransaction" class="space-y-4">
        <!-- Nominal -->
        <div wire:key="edit-amount-{{ $editingTransactionId }}">
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                Nominal Uang (Rp) <span class="text-rose-500">*</span>
            </label>
            <x-money-input
                wire:model.live="editAmount"
                class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white {{ $editFocusBorder }} focus:outline-none transition-colors font-bold"
                placeholder="0"
            />
            @error('editAmount') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
        </div>

        @if(in_array($editType, ['in', 'out'], true))
            <!-- Akun Kontra (Searchable Dropdown Teleported) -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                    {{ $editType === 'in' ? 'Sumber Pemasukan Kas (Pendapatan / Modal)' : 'Kategori Pengeluaran (Beban)' }}
                </label>
                <div wire:key="edit-account-select-{{ $editingTransactionId }}-{{ $editType }}-{{ $selectedBranchId }}-{{ count($editOptions) }}">
                    <x-pos.form.searchable-select
                        model="editAccountId"
                        :options="$editOptions"
                        :placeholder="$editType === 'in' ? '-- Pilih Akun Pemasukan --' : '-- Pilih Akun Beban --'"
                        :searchPlaceholder="$editType === 'in' ? 'Cari nama atau kode akun...' : 'Cari nama atau kode beban...'"
                        :accent="$editAccent"
                    />
                </div>
                @error('editAccountId') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
            </div>
        @else
            <!-- Akun Transfer (Read-only) -->
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Dari Akun Kas</label>
                    <div class="w-full px-3 py-2 bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-lg text-sm text-slate-700 dark:text-slate-200 flex items-center justify-between gap-2 select-none">
                        <span class="font-semibold truncate">{{ $editSourceAccountLabel }}</span>
                        <i class="ph-bold ph-lock text-slate-400 text-sm flex-shrink-0"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Tujuan Setor</label>
                    <div class="w-full px-3 py-2 bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-lg text-sm text-slate-700 dark:text-slate-200 flex items-center justify-between gap-2 select-none">
                        <span class="font-semibold truncate">{{ $editDestinationAccountLabel }}</span>
                        <i class="ph-bold ph-lock text-slate-400 text-sm flex-shrink-0"></i>
                    </div>
                </div>
            </div>
        @endif

        <!-- Catatan -->
        <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                {{ $editType === 'transfer' ? 'Catatan / Keterangan (Opsional)' : 'Catatan / Keterangan' }}
            </label>
            <textarea
                wire:model="editNotes"
                rows="3"
                placeholder="Masukkan catatan transaksi kas..."
                class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white {{ $editFocusBorder }} focus:outline-none transition-colors resize-none"
            ></textarea>
            @error('editNotes') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
        </div>

        <!-- Form Footer Actions -->
        <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-200 dark:border-slate-800">
            <x-pos.utility.button
                type="button"
                size="sm"
                variant="secondary"
                wire:click="$set('showEditModal', false)"
            >
                Batal
            </x-pos.utility.button>
            <x-pos.utility.button
                type="submit"
                size="sm"
                variant="primary"
                icon="ph-check"
            >
                Simpan Perubahan
            </x-pos.utility.button>
        </div>
    </form>
</x-pos.modal>


<!-- Modal: Konfirmasi Hapus Transaksi Kas -->
<x-pos.modal
    wire:model="showDeleteModal"
    title="Hapus Transaksi Kas?"
    :subtitle="$deletingTransactionNo ? 'No. Transaksi: ' . $deletingTransactionNo : ''"
    icon="ph-trash"
    maxWidth="sm"
>
    <div class="space-y-4">
        <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200/70 dark:border-rose-900/50 text-xs text-rose-800 dark:text-rose-200 space-y-1.5">
            <p class="font-bold">
                Transaksi <span class="underline">{{ $deletingTransactionNo }}</span> senilai
                <span class="font-black">Rp {{ number_format($deletingTransactionAmount, 0, ',', '.') }}</span> akan dihapus permanen.
            </p>
            @if($deletingTransactionStatus === 'posted')
                <p class="text-rose-700/90 dark:text-rose-300/90">
                    Jurnal akuntansi terkait akan ikut dihapus otomatis dan saldo kas sesi kasir akan dihitung ulang.
                </p>
            @endif
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200 dark:border-slate-800">
            <x-pos.utility.button
                type="button"
                size="sm"
                variant="secondary"
                wire:click="$set('showDeleteModal', false)"
            >
                Batal
            </x-pos.utility.button>
            <x-pos.utility.button
                type="button"
                size="sm"
                variant="danger"
                icon="ph-trash"
                wire:click="deleteTransaction"
            >
                Ya, Hapus
            </x-pos.utility.button>
        </div>
    </div>
</x-pos.modal>


<div class="p-3.5 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 text-xs text-blue-900 dark:text-blue-100 space-y-1.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="font-bold text-sm">
            {{ $transfer->transfer_number }} &bull; {{ $transfer->fromBranch?->name }} &rarr; {{ $transfer->toBranch?->name }}
        </div>
        <span class="px-2.5 py-0.5 rounded-full bg-blue-100 dark:bg-blue-900/60 text-blue-700 dark:text-blue-300 font-bold">
            IN TRANSIT
        </span>
    </div>
    <p class="text-blue-700 dark:text-blue-300">
        Isi <strong>Qty Diterima</strong> secara manual sesuai fisik barang yang tiba. Selisih (kurang/lebih) akan otomatis dicatat sebagai temuan. Jika terdapat bentrok atau perbedaan nama SKU, pilih aksi <strong>Sinkronisasi</strong> atau <strong>Pisahkan</strong> sebelum konfirmasi terima.
    </p>
</div>


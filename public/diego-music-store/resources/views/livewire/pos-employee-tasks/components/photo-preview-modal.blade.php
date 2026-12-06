<!-- Modal Preview Foto Bukti Penyelesaian Tugas -->
<x-pos.modal
    wire:model="showPhotoPreviewModal"
    title="Bukti Foto Penyelesaian Tugas"
    :subtitle="$previewTask?->title ?? ''"
    icon="ph-image"
    maxWidth="2xl"
>
    @if ($previewTask)
        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs">
                <div>
                    <span class="block text-slate-400">Karyawan</span>
                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ $previewTask->employee?->name ?? '-' }}</span>
                </div>
                <div>
                    <span class="block text-slate-400">Cabang</span>
                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ $previewTask->branch?->name ?? ($previewTask->employee?->branch?->name ?? '-') }}</span>
                </div>
                <div>
                    <span class="block text-slate-400">Waktu Selesai (Server)</span>
                    <span class="font-bold text-emerald-700 dark:text-emerald-300">
                        {{ $previewTask->completed_at ? $previewTask->completed_at->format('d/m/Y H:i:s') . ' WIB' : '-' }}
                    </span>
                </div>
            </div>

            @if ($previewTask->completion_photo_url)
                <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-950 flex items-center justify-center max-h-[60vh]">
                    <img
                        src="{{ $previewTask->completion_photo_url }}"
                        alt="Bukti Penyelesaian {{ $previewTask->title }}"
                        class="max-h-[60vh] w-auto object-contain"
                    >
                </div>
            @else
                <div class="p-8 text-center text-xs text-slate-400">
                    Tugas ini diselesaikan sebelum fitur bukti kamera diaktifkan (Tanpa foto bukti).
                </div>
            @endif

            <div class="flex justify-end pt-2">
                <x-pos.utility.button type="button" variant="secondary" size="sm" wire:click="closePhotoPreviewModal">
                    Tutup
                </x-pos.utility.button>
            </div>
        </div>
    @endif
</x-pos.modal>


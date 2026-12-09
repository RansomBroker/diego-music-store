<!-- Modal Review Hasil Kerja & Bukti Foto Penyelesaian Tugas -->
<x-pos.modal
    wire:model="showPhotoPreviewModal"
    :title="$previewTask?->status === 'completed' ? 'Review Hasil Kerja Karyawan' : 'Bukti Foto Penyelesaian Tugas'"
    :subtitle="$previewTask?->title ?? ''"
    icon="ph-clipboard-text"
    maxWidth="2xl"
    zIndex="z-[120]"
>
    @if ($previewTask)
        @php
            $canApproveTask = \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.employee_tasks.edit');
        @endphp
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

            @if ($previewTask->description)
                <div class="p-3 rounded-xl bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Instruksi / Detail Tugas</span>
                    <p class="leading-relaxed">{{ $previewTask->description }}</p>
                </div>
            @endif

            @if ($previewTask->completion_photo_url)
                <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-950 flex items-center justify-center max-h-[55vh]">
                    <img
                        src="{{ $previewTask->completion_photo_url }}"
                        alt="Bukti Penyelesaian {{ $previewTask->title }}"
                        class="max-h-[55vh] w-auto object-contain"
                    >
                </div>
            @else
                <div class="p-8 text-center text-xs text-slate-400 rounded-xl border border-dashed border-slate-200 dark:border-slate-700">
                    Tugas ini diselesaikan sebelum fitur bukti kamera diaktifkan (Tanpa foto bukti).
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-700">
                <x-pos.utility.button type="button" variant="secondary" size="sm" wire:click="closePhotoPreviewModal">
                    Tutup
                </x-pos.utility.button>
                @if ($canApproveTask && $previewTask->status === 'completed')
                    <x-pos.utility.button
                        type="button"
                        variant="danger"
                        size="sm"
                        icon="ph-x"
                        wire:click="rejectTask({{ $previewTask->id }})"
                    >
                        Tolak (Minta Ulang)
                    </x-pos.utility.button>
                    <x-pos.utility.button
                        type="button"
                        variant="success"
                        size="sm"
                        icon="ph-check"
                        wire:click="approveTask({{ $previewTask->id }})"
                    >
                        Setujui Tugas
                    </x-pos.utility.button>
                @endif
            </div>
        </div>
    @endif
</x-pos.modal>


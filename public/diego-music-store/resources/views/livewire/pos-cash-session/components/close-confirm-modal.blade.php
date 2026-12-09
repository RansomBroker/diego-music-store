<!-- ================= DOUBLE KONFIRMASI TUTUP SESI KASIR (REMINDER SETOR KAS) ================= -->
<x-pos.modal
    wire:model="showCloseConfirmModal"
    title="Konfirmasi Tutup Sesi Kasir"
    subtitle="Pastikan setoran kas sudah dicatat sebelum menutup shift"
    icon="ph-warning-circle"
    maxWidth="md"
>
    @php
        $confirmDiff = (int) $actualCash - (int) $expectedCash;
    @endphp
    <div class="space-y-4">
        <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 text-xs text-amber-900 dark:text-amber-200 space-y-1.5">
            <div class="font-extrabold flex items-center gap-1.5">
                <i class="ph-fill ph-warning-octagon text-base text-amber-600 dark:text-amber-400"></i>
                <span>Apakah Anda sudah melakukan Setor Kas?</span>
            </div>
            <p class="leading-relaxed opacity-90">
                @if (($cashTransferCount ?? 0) > 0)
                    Tercatat <strong>{{ $cashTransferCount }}x setoran</strong> senilai <strong>Rp {{ number_format((int) ($cashTransferOut ?? 0), 0, ',', '.') }}</strong> di sesi ini. Jika masih ada uang yang perlu disetor ke Kas Besar, lakukan Setor Kas dulu.
                @else
                    <strong>Belum ada Setoran Kas</strong> yang tercatat pada sesi ini. Jika ada uang tunai yang harus disetor ke Kas Besar/Owner, catat Setor Kas terlebih dahulu sebelum menutup sesi.
                @endif
            </p>
        </div>

        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 text-xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-slate-500 dark:text-slate-400">Saldo Teoritis Laci</span>
                <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format((int) $expectedCash, 0, ',', '.') }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-500 dark:text-slate-400">Total Setor Kas Sesi Ini</span>
                <span class="font-bold text-blue-600 dark:text-blue-400">Rp {{ number_format((int) ($cashTransferOut ?? 0), 0, ',', '.') }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-500 dark:text-slate-400">Kas Fisik Diinput</span>
                <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format((int) $actualCash, 0, ',', '.') }}</span>
            </div>
            <div class="flex items-center justify-between pt-2 border-t border-slate-200 dark:border-slate-700">
                <span class="font-bold text-slate-600 dark:text-slate-300">Selisih</span>
                <span class="font-black {{ $confirmDiff === 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                    {{ $confirmDiff > 0 ? '+' : ($confirmDiff < 0 ? '-' : '') }}Rp {{ number_format(abs($confirmDiff), 0, ',', '.') }}
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-700">
            <x-pos.utility.button
                type="button"
                variant="secondary"
                size="sm"
                wire:click="$set('showCloseConfirmModal', false)"
            >
                Batal
            </x-pos.utility.button>

            @if (\App\Helpers\PermissionHelper::can(Auth::user(), ['fo.daily_cash.create', 'fo.cash_session.close']))
                <x-pos.utility.button
                    type="button"
                    variant="info"
                    size="sm"
                    icon="ph-arrows-left-right"
                    wire:click="openTransferFromCloseConfirm"
                >
                    Setor Kas Dulu
                </x-pos.utility.button>
            @endif

            <x-pos.utility.button
                type="button"
                variant="danger"
                size="sm"
                icon="ph-lock-key"
                wire:click="proceedCloseSession"
            >
                Sudah Setor, Lanjut Tutup
            </x-pos.utility.button>
        </div>
    </div>
</x-pos.modal>


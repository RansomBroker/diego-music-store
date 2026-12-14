<!-- SEND WHATSAPP TRACKING MODAL -->
<x-pos.modal
    wire:model="showWhatsAppModal"
    title="Kirim Pesan WhatsApp"
    :subtitle="$waTicketCode !== '' ? ('Tiket #' . $waTicketCode . ' — ' . $waCustomerName) : ''"
    icon="ph-whatsapp-logo"
    maxWidth="lg"
>
    <form wire:submit.prevent="sendWhatsAppMessage" class="space-y-4 text-xs">
        @if (! empty($waErrorMessage))
            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 flex items-start gap-2.5">
                <i class="ph-bold ph-warning-circle text-base shrink-0 mt-0.5"></i>
                <div class="font-semibold leading-relaxed">{{ $waErrorMessage }}</div>
            </div>
        @endif

        <div>
            <x-pos.form.input
                label="Nomor WhatsApp Tujuan"
                model="waPhone"
                placeholder="Contoh: 081234567890"
                icon="ph-phone"
                required
            />
        </div>

        <div>
            <x-pos.form.textarea
                label="Isi Pesan WhatsApp"
                model="waMessage"
                rows="10"
                placeholder="Tulis pesan tracking service untuk pelanggan..."
                required
            />
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                Pesan sudah terisi otomatis dengan link tracking tiket service. Anda dapat mengubah teks sebelum mengirim.
            </p>
        </div>

        <div class="pt-3 border-t border-slate-200 dark:border-slate-700 flex items-center justify-end gap-2">
            <x-pos.utility.button
                type="button"
                variant="secondary"
                size="sm"
                wire:click="closeWhatsAppModal"
            >
                Batal
            </x-pos.utility.button>
            <x-pos.utility.button
                type="submit"
                variant="success"
                size="sm"
                icon="ph-whatsapp-logo"
                loading="sendWhatsAppMessage"
            >
                Kirim Pesan WA
            </x-pos.utility.button>
        </div>
    </form>
</x-pos.modal>


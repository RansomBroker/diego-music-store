{{-- ===================== REUSABLE MODAL: FORM TAMBAH / EDIT ===================== --}}
<x-pos.modal
    wire:model="showModal"
    :title="$isEditing ? 'Ubah Kategori Penjualan' : 'Tambah Kategori Penjualan'"
    :subtitle="$isEditing ? 'Perbarui detail kategori penjualan terpilih' : 'Tambahkan kategori penjualan baru ke sistem'"
    :icon="$isEditing ? 'ph-pencil-simple' : 'ph-storefront'"
    maxWidth="lg"
>
    <form wire:submit.prevent="save" class="space-y-4">
        <!-- Nama Kategori -->
        <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5 font-medium">Nama Kategori <span class="text-rose-500">*</span></label>
            <input
                type="text"
                wire:model="name"
                class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:border-primary dark:focus:border-blue-500 focus:ring-1 focus:ring-primary dark:focus:ring-blue-500 focus:outline-none transition-colors"
                placeholder="e.g. Store, Online, WhatsApp"
            >
            @error('name') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <!-- Prefix Invoice -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5 font-medium">Prefix Invoice</label>
                <input
                    type="text"
                    wire:model="prefix"
                    class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:border-primary dark:focus:border-blue-500 focus:ring-1 focus:ring-primary dark:focus:ring-blue-500 focus:outline-none transition-colors"
                    placeholder="e.g. STR, INV-O"
                >
                <p class="text-[10px] text-slate-400 mt-1.5 leading-tight">Huruf besar/kecil mengikuti ketikan; tanda hubung (-) pemisah ditambahkan otomatis.</p>
                @error('prefix') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <!-- Panjang Digit -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5 font-medium">Panjang Digit <span class="text-rose-500">*</span></label>
                <input
                    type="number"
                    wire:model="digit_length"
                    min="3" max="10"
                    class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:border-primary dark:focus:border-blue-500 focus:ring-1 focus:ring-primary dark:focus:ring-blue-500 focus:outline-none transition-colors"
                >
                <p class="text-[10px] text-slate-400 mt-1.5 leading-tight">Mendukung format auto-alfanumerik dinamis jika melampaui limit 9999.</p>
                @error('digit_length') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <!-- Start Alphabet -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5 font-medium">Abjad Awal (Mulai)</label>
                <input
                    type="text"
                    wire:model="start_alphabet"
                    maxlength="5"
                    class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:border-primary dark:focus:border-blue-500 focus:ring-1 focus:ring-primary dark:focus:ring-blue-500 focus:outline-none transition-colors uppercase"
                    placeholder="e.g. A"
                >
                @error('start_alphabet') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <!-- End Alphabet -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5 font-medium">Abjad Akhir (Batas)</label>
                <input
                    type="text"
                    wire:model="end_alphabet"
                    maxlength="5"
                    class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white focus:border-primary dark:focus:border-blue-500 focus:ring-1 focus:ring-primary dark:focus:ring-blue-500 focus:outline-none transition-colors uppercase"
                    placeholder="e.g. Z"
                >
                <p class="text-[10px] text-slate-400 mt-1.5 leading-tight">Transaksi otomatis ditolak jika sudah melewati batas abjad ini.</p>
                @error('end_alphabet') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>
        </div>

        <!-- Default Switch -->
        <div class="flex items-center justify-between p-3 border border-slate-200 dark:border-slate-700 rounded-xl bg-slate-50/50 dark:bg-slate-950/40">
            <div>
                <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Jadikan Default Transaksi POS</span>
                <span class="block text-[10px] text-slate-400 dark:text-slate-500">Otomatis terpilih pertama saat membuka transaksi POS Kasir (maksimal 1 per cabang)</span>
            </div>
            <label class="relative inline-flex items-center cursor-pointer select-none">
                <input type="checkbox" wire:model="is_default" class="sr-only peer">
                <div class="w-9 h-5 bg-slate-200 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-slate-600 peer-checked:bg-primary"></div>
            </label>
        </div>

        <!-- Default Laporan Penjualan Switch -->
        <div class="flex items-center justify-between p-3 border border-slate-200 dark:border-slate-700 rounded-xl bg-emerald-50/30 dark:bg-emerald-950/20">
            <div>
                <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Tampilkan sebagai Default di Laporan Penjualan</span>
                <span class="block text-[10px] text-slate-400 dark:text-slate-500">Otomatis terpilih di filter dropdown Laporan Penjualan cabang ini (boleh aktif lebih dari 1)</span>
            </div>
            <label class="relative inline-flex items-center cursor-pointer select-none">
                <input type="checkbox" wire:model="show_in_sales_report_default" class="sr-only peer">
                <div class="w-9 h-5 bg-slate-200 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-slate-600 peer-checked:bg-emerald-600"></div>
            </label>
        </div>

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
                {{ $isEditing ? 'Simpan Perubahan' : 'Tambah Kategori' }}
            </x-pos.utility.button>
        </div>
    </form>
</x-pos.modal>

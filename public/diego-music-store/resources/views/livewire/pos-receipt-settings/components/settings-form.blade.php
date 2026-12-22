<!-- Left 2 Cols: Setting Form -->
<div class="lg:col-span-2 space-y-6">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm rounded-xl p-6 transition-colors duration-200">
        
        <form wire:submit.prevent="save" class="space-y-6">
            
            <div class="space-y-4">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pilih Kategori Dokumen</h3>

                <!-- Category Switcher Pills -->
                <div class="flex flex-wrap gap-2 p-1.5 bg-slate-100 dark:bg-slate-800/80 rounded-xl border border-slate-200 dark:border-slate-700">
                    @foreach (\App\Models\ReceiptSetting::CATEGORIES as $catKey => $catLabel)
                        @php
                            if ($catKey === 'barcode') {
                                $bCfg = $category_settings['barcode'] ?? \App\Models\ReceiptSetting::defaultBarcodeSettings();
                                $pillBadge = ($bCfg['label_width'] ?? 33) . 'x' . ($bCfg['label_height'] ?? 15) . 'mm • ' . ($bCfg['columns'] ?? 3) . ' Col';
                            } else {
                                $catPaper = $category_settings[$catKey]['paper_width'] ?? '80mm';
                                $catLogo  = $category_settings[$catKey]['logo_size'] ?? 44;
                                $pillBadge = "{$catPaper} • {$catLogo}px";
                            }
                        @endphp
                        <button
                            type="button"
                            wire:click="selectCategory('{{ $catKey }}')"
                            class="px-3 py-2 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 {{ $selectedCategory === $catKey ? 'bg-primary text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700' }}"
                        >
                            <span>{{ $catLabel }}</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded {{ $selectedCategory === $catKey ? 'bg-white/20 text-white' : 'bg-slate-200/80 dark:bg-slate-700 text-slate-500 dark:text-slate-300' }}">
                                {{ $pillBadge }}
                            </span>
                        </button>
                    @endforeach
                </div>

                <!-- Dynamic Per-Category Form Panel (fields tailored per selected category) -->
                @if ($selectedCategory === 'barcode')
                    @php
                        $barcodeLayout = $category_settings['barcode']['layout'] ?? '3col';
                    @endphp
                    <div wire:key="category-config-barcode" class="space-y-5">
                        <div class="p-4 rounded-xl bg-blue-50/70 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/60 text-xs text-blue-800 dark:text-blue-200 flex items-start gap-2.5">
                            <i class="ph ph-info text-base shrink-0 mt-0.5"></i>
                            <div class="leading-relaxed">
                                Pengaturan <strong>Format Kertas &amp; Label</strong> ini tersinkronisasi otomatis dengan halaman <strong>Cetak Barcode Produk</strong> untuk cabang aktif.
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Format Kertas &amp; Label — Barcode Produk</h3>
                                @if ($barcodeLayout === 'custom')
                                    <span class="text-[10px] font-bold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 px-2 py-0.5 rounded border border-amber-200 dark:border-amber-800">Mode Custom</span>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Preset Tata Letak Stiker</label>
                                <select
                                    wire:model.live="category_settings.barcode.layout"
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
                                >
                                    @foreach (\App\Models\ReceiptSetting::BARCODE_LAYOUT_OPTIONS as $blKey => $blLabel)
                                        <option value="{{ $blKey }}">{{ $blLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Lebar Stiker (mm)</label>
                                    <input
                                        type="number"
                                        min="10"
                                        max="200"
                                        wire:model.live="category_settings.barcode.label_width"
                                        class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm font-bold text-slate-900 dark:text-white"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tinggi Stiker (mm)</label>
                                    <input
                                        type="number"
                                        min="10"
                                        max="200"
                                        wire:model.live="category_settings.barcode.label_height"
                                        class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm font-bold text-slate-900 dark:text-white"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kolom (1-5)</label>
                                    <input
                                        type="number"
                                        min="1"
                                        max="5"
                                        wire:model.live="category_settings.barcode.columns"
                                        class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm font-bold text-slate-900 dark:text-white text-center"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Ukuran Font (px)</label>
                                    <input
                                        type="number"
                                        min="7"
                                        max="16"
                                        wire:model.live="category_settings.barcode.font_size"
                                        class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm font-bold text-slate-900 dark:text-white text-center"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jarak X (mm)</label>
                                    <input
                                        type="number"
                                        min="0"
                                        max="50"
                                        wire:model.live="category_settings.barcode.gap_x"
                                        class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm font-bold text-slate-900 dark:text-white text-center"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jarak Y (mm)</label>
                                    <input
                                        type="number"
                                        min="0"
                                        max="50"
                                        wire:model.live="category_settings.barcode.gap_y"
                                        class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm font-bold text-slate-900 dark:text-white text-center"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tinggi Barcode (px)</label>
                                    <input
                                        type="number"
                                        min="20"
                                        max="70"
                                        wire:model.live="category_settings.barcode.barcode_height"
                                        class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm font-bold text-slate-900 dark:text-white text-center"
                                    >
                                </div>
                            </div>

                            <div class="pt-3 border-t border-slate-200 dark:border-slate-700 space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Kalibrasi Geser Posisi (mm)</label>
                                    <span class="text-[11px] text-slate-400">- geser kiri/atas • + geser kanan/bawah</span>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Offset X (mm)</label>
                                        <input
                                            type="number"
                                            step="0.5"
                                            min="-15"
                                            max="15"
                                            wire:model.live="category_settings.barcode.offset_x"
                                            class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm font-bold text-slate-900 dark:text-white text-center"
                                        >
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Offset Y (mm)</label>
                                        <input
                                            type="number"
                                            step="0.5"
                                            min="-15"
                                            max="15"
                                            wire:model.live="category_settings.barcode.offset_y"
                                            class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm font-bold text-slate-900 dark:text-white text-center"
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Informasi Ditampilkan — Stiker Barcode</h3>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                    <input type="checkbox" wire:model.live="category_settings.barcode.show_store" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Toko</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                    <input type="checkbox" wire:model.live="category_settings.barcode.show_name" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Produk</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                    <input type="checkbox" wire:model.live="category_settings.barcode.show_price" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Harga Jual</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                    <input type="checkbox" wire:model.live="category_settings.barcode.show_code" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Kode Barcode</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                    <input type="checkbox" wire:model.live="category_settings.barcode.show_sku" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Tampilkan SKU</span>
                                </label>
                            </div>
                        </div>
                    </div>
                @else
                <div wire:key="category-config-{{ $selectedCategory }}" class="space-y-6">
                    @php
                        $activeCatLabel = \App\Models\ReceiptSetting::CATEGORIES[$selectedCategory] ?? 'Struk';
                        $isStruk = $selectedCategory === 'struk';
                        $isPenawaran = $selectedCategory === 'penawaran';

                        $cashierToggleLabel = $isPenawaran ? 'Disiapkan Oleh (Kasir/Sales)' : 'Nama Kasir';
                        $customerToggleLabel = $isPenawaran ? 'Ditujukan Kepada (Pelanggan)' : 'Nama Pelanggan';

                        $notesSectionTitle = match ($selectedCategory) {
                            'struk' => 'Catatan Kaki Struk',
                            'bill' => 'Catatan Kaki & Info Pembayaran Tagihan',
                            'invoice' => 'Catatan Kaki & Info Rekening Invoice',
                            'penawaran' => 'Catatan Kaki & Ketentuan Penawaran',
                            default => 'Catatan Kaki — ' . $activeCatLabel,
                        };

                        $extraNotesLabel = match ($selectedCategory) {
                            'bill' => 'Info Rekening / Catatan Pembayaran Tagihan',
                            'invoice' => 'Catatan Pembayaran / Info Rekening Invoice',
                            'penawaran' => 'Catatan Pembayaran / Syarat Penawaran',
                            default => 'Catatan Tambahan',
                        };

                        $extraNotesPlaceholder = match ($selectedCategory) {
                            'bill' => 'e.g. Transfer pembayaran ke BCA 123-456-7890 a.n Diego Music Store.',
                            'invoice' => 'e.g. Rekening Pembayaran BCA 123-456-7890 a.n Diego Music Store.',
                            'penawaran' => 'e.g. Penawaran berlaku 14 hari. Pembayaran via BCA 123-456-7890.',
                            default => '',
                        };
                    @endphp

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                Ukuran Kertas — {{ $activeCatLabel }}
                            </label>
                            <select
                                wire:model.live="category_settings.{{ $selectedCategory }}.paper_width"
                                class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
                            >
                                @foreach (\App\Models\ReceiptSetting::PAPER_WIDTH_OPTIONS as $pwKey => $pwLabel)
                                    <option value="{{ $pwKey }}">{{ $pwLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    Ukuran Logo — {{ $activeCatLabel }}
                                </label>
                                <span class="text-xs font-black text-primary dark:text-blue-400">
                                    {{ $category_settings[$selectedCategory]['logo_size'] ?? 44 }} px
                                </span>
                            </div>
                            <div class="flex items-center gap-3">
                                <input
                                    type="range"
                                    min="20"
                                    max="140"
                                    step="2"
                                    wire:model.live="category_settings.{{ $selectedCategory }}.logo_size"
                                    class="flex-1 accent-primary cursor-pointer"
                                >
                                <input
                                    type="number"
                                    min="20"
                                    max="140"
                                    wire:model.live="category_settings.{{ $selectedCategory }}.logo_size"
                                    class="w-20 px-2.5 py-1.5 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-xs font-bold text-slate-900 dark:text-white text-center"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 pt-4 border-t border-slate-200 dark:border-slate-800">
                        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Identitas & Header — {{ $activeCatLabel }}</h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Judul Utama {{ $activeCatLabel }}</label>
                                <input
                                    type="text"
                                    wire:model.live="category_settings.{{ $selectedCategory }}.store_display_name"
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
                                    placeholder="e.g. Diego Music Store"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Pesan Header / Sambutan {{ $activeCatLabel }}</label>
                                <input
                                    type="text"
                                    wire:model.live="category_settings.{{ $selectedCategory }}.header_text"
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
                                    placeholder="e.g. Terima Kasih Atas Kunjungan Anda"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Checklist Tampilan Detail per Kategori -->
                    <div class="space-y-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Komponen Yang Ditampilkan — {{ $activeCatLabel }}</h3>
                        
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="category_settings.{{ $selectedCategory }}.show_logo" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Logo Toko</span>
                            </label>

                            <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="category_settings.{{ $selectedCategory }}.show_customer" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $customerToggleLabel }}</span>
                            </label>

                            <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="category_settings.{{ $selectedCategory }}.show_cashier" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $cashierToggleLabel }}</span>
                            </label>

                            <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="category_settings.{{ $selectedCategory }}.show_tax_details" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Detail PPN / Tax</span>
                            </label>
                        </div>
                    </div>

                    <!-- Pesan Footer & Catatan Tambahan (sesuai struktur tiap kategori) -->
                    <div class="space-y-4 pt-4 border-t border-slate-200 dark:border-slate-800">
                        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">{{ $notesSectionTitle }}</h3>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Kaki {{ $activeCatLabel }} (Footer)</label>
                            <textarea
                                wire:model.live="category_settings.{{ $selectedCategory }}.footer_text"
                                rows="2"
                                class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
                                placeholder="e.g. Barang yang sudah dibeli tidak dapat ditukar/dikembalikan."
                            ></textarea>
                        </div>

                        @if (! $isStruk)
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ $extraNotesLabel }}</label>
                                <textarea
                                    wire:model.live="category_settings.{{ $selectedCategory }}.invoice_footer_notes"
                                    rows="2"
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
                                    placeholder="{{ $extraNotesPlaceholder }}"
                                ></textarea>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            @if (\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.receipt_settings.edit'))
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex justify-end">
                    <x-pos.utility.button
                        type="submit"
                        variant="primary"
                        size="base"
                        icon="ph-floppy-disk"
                    >
                        Simpan Setting Struk
                    </x-pos.utility.button>
                </div>
            @endif
        </form>
    </div>
</div>

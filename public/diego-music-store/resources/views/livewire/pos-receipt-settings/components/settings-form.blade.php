<!-- Left 2 Cols: Setting Form -->
<div class="lg:col-span-2 space-y-6">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm rounded-xl p-6 transition-colors duration-200">
        
        <form wire:submit.prevent="save" class="space-y-6">
            
            <div class="space-y-4">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pengaturan Ukuran Kertas & Logo per Kategori</h3>

                <!-- Category Switcher Pills -->
                <div class="flex flex-wrap gap-2 p-1.5 bg-slate-100 dark:bg-slate-800/80 rounded-xl border border-slate-200 dark:border-slate-700">
                    @foreach (\App\Models\ReceiptSetting::CATEGORIES as $catKey => $catLabel)
                        @php
                            $catPaper = $category_settings[$catKey]['paper_width'] ?? '80mm';
                            $catLogo  = $category_settings[$catKey]['logo_size'] ?? 44;
                        @endphp
                        <button
                            type="button"
                            wire:click="selectCategory('{{ $catKey }}')"
                            class="px-3 py-2 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 {{ $selectedCategory === $catKey ? 'bg-primary text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700' }}"
                        >
                            <span>{{ $catLabel }}</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded {{ $selectedCategory === $catKey ? 'bg-white/20 text-white' : 'bg-slate-200/80 dark:bg-slate-700 text-slate-500 dark:text-slate-300' }}">
                                {{ $catPaper }} • {{ $catLogo }}px
                            </span>
                        </button>
                    @endforeach
                </div>

                <!-- Dynamic Per-Category Form Panel (all fields independent per selected category) -->
                <div wire:key="category-config-{{ $selectedCategory }}" class="space-y-6">
                    @php
                        $activeCatLabel = \App\Models\ReceiptSetting::CATEGORIES[$selectedCategory] ?? 'Struk';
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
                                    placeholder="e.g. Selamat Datang! Layanan Musik Terbaik"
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
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Pelanggan</span>
                            </label>

                            <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="category_settings.{{ $selectedCategory }}.show_cashier" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Kasir</span>
                            </label>

                            <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 cursor-pointer">
                                <input type="checkbox" wire:model.live="category_settings.{{ $selectedCategory }}.show_tax_details" class="w-4 h-4 rounded text-primary border-slate-300 dark:border-slate-700">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Detail PPN / Tax</span>
                            </label>
                        </div>
                    </div>

                    <!-- Pesan Footer & Catatan Tambahan per Kategori -->
                    <div class="space-y-4 pt-4 border-t border-slate-200 dark:border-slate-800">
                        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Catatan Kaki & Rekening — {{ $activeCatLabel }}</h3>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Kaki {{ $activeCatLabel }} (Footer)</label>
                            <textarea
                                wire:model.live="category_settings.{{ $selectedCategory }}.footer_text"
                                rows="2"
                                class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
                                placeholder="e.g. Terima Kasih atas Kunjungan Anda. Barang yang sudah dibeli tidak dapat ditukar/dikembalikan."
                            ></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Tambahan / Info Rekening ({{ $activeCatLabel }})</label>
                            <textarea
                                wire:model.live="category_settings.{{ $selectedCategory }}.invoice_footer_notes"
                                rows="2"
                                class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
                                placeholder="e.g. Rekening Pembayaran BCA 123-456-7890 a.n Diego Music Store."
                            ></textarea>
                        </div>
                    </div>
                </div>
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

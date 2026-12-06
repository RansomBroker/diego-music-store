<!-- MODAL FORM BUAT / EDIT SALES QUOTATION -->
<x-pos.modal
    wire:model="showFormModal"
    :title="$isEditMode ? 'Edit Penawaran Harga (SQ)' : 'Buat Penawaran Harga Baru'"
    subtitle="Pilih pelanggan member atau isi nama prospek tanpa membuat akun member baru"
    icon="ph-file-text"
    maxWidth="3xl"
>
    <form wire:submit="saveQuotation" class="space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-pos.form.input
                label="No. Penawaran"
                model="quotation_number"
                required
            />

            <x-pos.form.dropdown
                label="Status Penawaran"
                model="status"
                required
            >
                <option value="draft">Draft</option>
                <option value="sent">Sent (Terkirim)</option>
                <option value="approved">Approved (Disetujui)</option>
                <option value="rejected">Rejected (Ditolak)</option>
            </x-pos.form.dropdown>

            <x-pos.form.input
                label="Tanggal Penawaran"
                type="date"
                model="quotation_date"
                required
            />

            <x-pos.form.input
                label="Berlaku Sampai"
                type="date"
                model="valid_until"
            />
        </div>

        <!-- Pelanggan / Prospek Bebas -->
        <x-pos.form.dropdown-searchable
            label="Pelanggan Member / Prospek Bebas"
            required
            searchModel="customer_search"
            openModel="showCustomerDropdown"
            placeholder="Ketik nama member, no HP, atau nama prospek baru..."
            :items="$searchedCustomers"
            :selectedId="$customer_id"
            :selectedName="$customer_name"
            selectAction="selectCustomer"
            clearAction="clearSelectedCustomer"
            errorField="customer_id"
            selectedLabel="Terpilih"
            changeLabel="Ganti"
            icon="ph-user"
            :minChars="0"
            :allowCustomText="true"
            customAction="useCustomCustomerName"
            customLabel="Gunakan nama ini"
            :isCustomSelected="! $customer_id && filled($customer_name)"
        />

        <!-- Tambah Produk ke Penawaran -->
        <div class="space-y-3">
            <div class="relative" x-data="{ open: @entangle('showProductDropdown').live }" @click.outside="open = false">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Tambah Produk dari Katalog Cabang
                </label>
                <div class="relative">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="product_search"
                        @focus="open = true"
                        placeholder="Ketik nama produk atau SKU untuk menambahkan..."
                        class="w-full pl-9 pr-3 py-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none"
                    >
                </div>

                <div
                    x-show="open"
                    x-cloak
                    class="absolute z-40 mt-1 w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl max-h-52 overflow-y-auto"
                >
                    @forelse ($searchedVariants as $variant)
                        <button
                            type="button"
                            wire:click="selectVariant({{ $variant->id }})"
                            class="w-full text-left px-3.5 py-2.5 hover:bg-primary/5 dark:hover:bg-blue-900/20 border-b border-slate-100 dark:border-slate-700/60 last:border-0 flex items-center justify-between gap-2 text-xs"
                        >
                            <span class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $variant->name }}</span>
                            <span class="font-bold text-primary dark:text-blue-400 whitespace-nowrap">{{ $variant->price_formatted }}</span>
                        </button>
                    @empty
                        <div class="p-3 text-center text-xs text-slate-400">Produk tidak ditemukan di cabang ini.</div>
                    @endforelse
                </div>
            </div>

            @error('items')
                <p class="text-xs font-semibold text-rose-500">{{ $message }}</p>
            @enderror

            @if (count($items) > 0)
                <div class="border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-[11px] font-bold text-slate-500 uppercase">
                            <tr>
                                <th class="px-3 py-2">Produk</th>
                                <th class="px-2 py-2 w-20 text-center">Qty</th>
                                <th class="px-2 py-2 w-32 text-right">Harga Jual @</th>
                                <th class="px-2 py-2 w-10"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($items as $idx => $item)
                                <tr wire:key="sq-item-{{ $idx }}">
                                    <td class="px-3 py-2 font-semibold text-slate-800 dark:text-slate-100">
                                        {{ $item['label'] }}
                                    </td>
                                    <td class="px-2 py-2">
                                        <input
                                            type="number"
                                            min="1"
                                            wire:model.live="items.{{ $idx }}.quantity"
                                            class="w-full text-center px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold"
                                        >
                                    </td>
                                    <td class="px-2 py-2">
                                        <input
                                            type="number"
                                            min="0"
                                            wire:model.live="items.{{ $idx }}.price"
                                            class="w-full text-right px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold"
                                        >
                                    </td>
                                    <td class="px-2 py-2 text-center">
                                        <button type="button" wire:click="removeItem({{ $idx }})" class="text-rose-500 hover:text-rose-700 p-1">
                                            <i class="ph-bold ph-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Global Discount, Tax & Notes -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-pos.form.dropdown label="Tipe Diskon" model="discount_type" :live="true">
                <option value="fixed">Nominal (Rp)</option>
                <option value="percent">Persentase (%)</option>
            </x-pos.form.dropdown>

            <x-pos.form.input
                label="Nilai Diskon Global"
                type="number"
                model="discount_value"
                :live="true"
            />

            <x-pos.form.input
                label="PPN Global (%)"
                type="number"
                model="tax_rate"
                :live="true"
            />
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Catatan / Syarat Penawaran</label>
            <textarea
                wire:model="notes"
                rows="2"
                placeholder="Syarat pembayaran, masa berlaku, catatan pengiriman..."
                class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
            ></textarea>
        </div>

        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="text-slate-500">
                Subtotal: <span class="font-bold text-slate-800 dark:text-slate-100">Rp {{ number_format((int) ($previewTotals['subtotal'] ?? 0), 0, ',', '.') }}</span>
                &bull; Diskon: <span class="font-bold text-rose-600">-Rp {{ number_format((int) ($previewTotals['discount_amount'] ?? 0), 0, ',', '.') }}</span>
                &bull; PPN: <span class="font-bold text-slate-800 dark:text-slate-100">Rp {{ number_format((int) ($previewTotals['tax_amount'] ?? 0), 0, ',', '.') }}</span>
            </div>
            <div class="text-sm font-black text-primary dark:text-blue-400">
                Grand Total: Rp {{ number_format((int) ($previewTotals['grand_total'] ?? 0), 0, ',', '.') }}
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" wire:click="closeFormModal" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300">
                Batal
            </button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-primary hover:bg-primary/90 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
                <i class="ph-bold ph-floppy-disk"></i>
                <span>{{ $isEditMode ? 'Simpan Perubahan' : 'Simpan Penawaran' }}</span>
            </button>
        </div>
    </form>
</x-pos.modal>


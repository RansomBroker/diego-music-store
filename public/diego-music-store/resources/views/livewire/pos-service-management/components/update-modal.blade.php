<!-- UPDATE SERVICE ORDER MODAL -->
@if ($showEditModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl w-full max-w-3xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-slate-50 dark:bg-slate-800/50">
                <div>
                    <h3 class="font-bold text-slate-900 dark:text-white text-base">
                        Update Tiket Service
                    </h3>
                    <p class="text-xs text-slate-500">Kode Tiket: {{ \App\Models\ServiceOrder::find($editingOrderId)?->ticket_code }}</p>
                </div>
                <button wire:click="closeEditModal" type="button" class="p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-lg cursor-pointer">
                    <i class="ph ph-x text-xl"></i>
                </button>
            </div>

            <form wire:submit.prevent="saveServiceOrder" class="p-6 space-y-4 text-xs max-h-[82vh] overflow-y-auto no-scrollbar">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Status Progress Service</label>
                        <x-pos.form.select model="editStatus">
                            <option value="received">Diterima</option>
                            <option value="diagnosing">Proses Diagnosa</option>
                            <option value="in_progress">Dikerjakan</option>
                            <option value="waiting_parts">Menunggu Sparepart</option>
                            <option value="completed">Selesai Service</option>
                            <option value="picked_up">Siap / Sudah Diambil</option>
                            <option value="cancelled">Dibatalkan</option>
                        </x-pos.form.select>
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Biaya Estimasi (Rp)</label>
                        <x-pos.form.input type="number" model="editEstimatedCost" placeholder="0" icon="ph-money" />
                    </div>
                </div>

                <x-pos.form.dropdown-searchable
                    label="Teknisi Penanggung Jawab (Opsional)"
                    searchModel="editTechnicianSearch"
                    openModel="showEditTechnicianDropdown"
                    placeholder="Cari karyawan cabang atau ketik nama teknisi manual..."
                    :items="$editTechnicians ?? $technicians"
                    :selectedId="$editTechnicianId"
                    :selectedName="$editTechnicianName"
                    selectAction="selectEditTechnician"
                    clearAction="clearEditTechnician"
                    errorField="editTechnicianName"
                    selectedLabel="Teknisi terpilih"
                    changeLabel="Ganti Teknisi"
                    icon="ph-wrench"
                    :minChars="0"
                    :allowCustomText="true"
                    customAction="useCustomEditTechnicianName"
                    customLabel="Gunakan teknisi manual"
                    customBadgeLabel="Teknisi Manual"
                    :isCustomSelected="! $editTechnicianId && filled($editTechnicianName)"
                />

                <div>
                    <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Unit</label>
                    <x-pos.form.input model="editDeviceName" placeholder="Contoh: Gitar Akustik Yamaha F310 / Mixer Behringer" icon="ph-guitar" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Keluhan / Gejala Kerusakan</label>
                        <textarea wire:model="editComplaint" rows="2" class="w-full text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white p-2.5" placeholder="Deskripsi keluhan dari pelanggan..."></textarea>
                    </div>

                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Catatan Pengerjaan Teknisi</label>
                        <textarea wire:model="editNotes" rows="2" class="w-full text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white p-2.5" placeholder="Catatan hasil diagnosa, tindakan perbaikan, dll..."></textarea>
                    </div>
                </div>

                <!-- Katalog Produk & Jasa Cabang -->
                <div class="border-t border-slate-200 dark:border-slate-800 pt-3 space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider text-[11px]">
                            Item Jasa & Sparepart (Katalog Cabang)
                        </label>
                        <span class="text-xs font-extrabold text-emerald-600 dark:text-emerald-400">
                            Total Item: Rp {{ number_format(collect($editItems)->sum('subtotal'), 0, ',', '.') }}
                        </span>
                    </div>

                    <!-- Search Katalog Cabang -->
                    <div class="relative">
                        <x-pos.form.input
                            model="productSearch"
                            live
                            debounce="300ms"
                            placeholder="Cari sparepart / produk / jasa dari katalog cabang (nama, SKU, barcode)..."
                            icon="ph-magnifying-glass"
                        />

                        @if (trim($productSearch) !== '')
                            <div class="mt-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-lg max-h-48 overflow-y-auto no-scrollbar">
                                @forelse ($catalogProducts as $pv)
                                    @php
                                        $branchSku = $pv->branchStocks->first()?->branch_sku ?: $pv->sku;
                                        $branchPrice = $pv->priceForBranch($selectedBranchId);
                                        $isPhysical = (bool) ($pv->product?->isPhysical() || $pv->product?->isBundle());
                                        $branchStockQty = $isPhysical ? $pv->stockForBranch($selectedBranchId) : null;
                                    @endphp
                                    <button
                                        type="button"
                                        wire:click="addProductToServiceOrder({{ $pv->id }})"
                                        class="w-full px-3.5 py-2.5 text-left hover:bg-slate-50 dark:hover:bg-slate-700 border-b border-slate-100 dark:border-slate-700 last:border-0 flex items-center justify-between gap-2 cursor-pointer"
                                    >
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-800 dark:text-slate-100 truncate">
                                                {{ $pv->product?->name }} {{ $pv->name ? "({$pv->name})" : '' }}
                                            </div>
                                            <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                                SKU: {{ $branchSku }}
                                                @if ($isPhysical)
                                                    • Stok: {{ $branchStockQty }}
                                                @else
                                                    • Jasa/Service
                                                @endif
                                            </div>
                                        </div>
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                                            Rp {{ number_format($branchPrice, 0, ',', '.') }}
                                        </span>
                                    </button>
                                @empty
                                    <div class="px-3.5 py-2.5 text-slate-500 dark:text-slate-400">
                                        Tidak ada produk/jasa yang cocok pada cabang ini.
                                    </div>
                                @endforelse
                            </div>
                        @endif
                    </div>

                    <!-- Daftar Item Terpilih -->
                    @if (!empty($editItems))
                        <div class="space-y-2">
                            @foreach ($editItems as $idx => $itemRow)
                                <div wire:key="service-edit-item-{{ $idx }}" class="grid grid-cols-12 gap-2 items-center bg-slate-50 dark:bg-slate-800/60 p-2 rounded-xl border border-slate-200 dark:border-slate-700">
                                    <div class="col-span-12 sm:col-span-5">
                                        <div class="font-bold text-slate-800 dark:text-slate-100 truncate">{{ $itemRow['item_name'] }}</div>
                                    </div>
                                    <div class="col-span-4 sm:col-span-2">
                                        <input
                                            type="number"
                                            min="1"
                                            wire:model.live.debounce.300ms="editItems.{{ $idx }}.quantity"
                                            class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-2 py-1 text-center font-bold text-slate-900 dark:text-white"
                                            title="Qty"
                                        >
                                    </div>
                                    <div class="col-span-5 sm:col-span-2">
                                        <input
                                            type="number"
                                            min="0"
                                            wire:model.live.debounce.300ms="editItems.{{ $idx }}.unit_price"
                                            class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-2 py-1 text-right font-bold text-slate-900 dark:text-white"
                                            title="Harga Satuan"
                                        >
                                    </div>
                                    <div class="col-span-2 sm:col-span-2 text-right font-black text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                                        Rp {{ number_format($itemRow['subtotal'] ?? 0, 0, ',', '.') }}
                                    </div>
                                    <div class="col-span-1 text-right">
                                        <x-pos.utility.button
                                            type="button"
                                            variant="danger"
                                            size="xs"
                                            icon="ph-trash"
                                            wire:click="removeServiceItemRow({{ $idx }})"
                                            title="Hapus Item"
                                        />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2">
                    <x-pos.utility.button type="button" variant="secondary" size="sm" wire:click="closeEditModal">
                        Batal
                    </x-pos.utility.button>
                    <x-pos.utility.button type="submit" variant="primary" size="sm" icon="ph-check">
                        Simpan Perubahan
                    </x-pos.utility.button>
                </div>
            </form>
        </div>
    </div>
@endif

<div class="flex h-screen w-full overflow-hidden bg-slate-50 dark:bg-slate-900 transition-colors duration-200">
    <x-pos.toast />

    <x-pos-page::sidebar :selectedLogoUrl="$selectedLogoUrl" />

    <main class="flex-1 flex flex-col h-full overflow-hidden">
        <x-pos.navbar
            pageTitle="Program Loyalti"
            backLabel="Dashboard"
        />

        <div class="flex-1 overflow-y-auto no-scrollbar p-6">
            <div class="w-full space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Program Loyalti Poin</h1>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Cabang aktif: <span class="font-bold text-slate-700 dark:text-slate-200">{{ $branch?->name ?? '-' }}</span> (data &amp; aturan terisolasi per cabang)
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-pos.utility.button
                            type="button"
                            :variant="$activeTab === 'members' ? 'primary' : 'secondary'"
                            size="sm"
                            wire:click="$set('activeTab', 'members')"
                        >
                            Member &amp; Poin
                        </x-pos.utility.button>
                        <x-pos.utility.button
                            type="button"
                            :variant="$activeTab === 'settings' ? 'primary' : 'secondary'"
                            size="sm"
                            wire:click="$set('activeTab', 'settings')"
                        >
                            Pengaturan Program
                        </x-pos.utility.button>
                    </div>
                </div>

                @if ($activeTab === 'settings')
                    <form wire:submit.prevent="saveSettings" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-6 space-y-5">
                        <x-pos.form.toggle
                            label="Aktifkan Program Loyalti di Cabang Ini"
                            sublabel="Jika nonaktif, transaksi POS tidak memberi atau menukar poin di cabang ini."
                            model="is_enabled"
                        />

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Kelipatan Belanja Dapat Poin (Rp)</label>
                                <input type="number" min="1" wire:model="earn_spend_amount" class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Jumlah Poin per Kelipatan</label>
                                <input type="number" min="0" wire:model="earn_points" class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Nilai Rupiah per 1 Poin (Rp)</label>
                                <input type="number" min="1" wire:model="point_value_rupiah" class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Minimal Belanja Tukar Poin (Rp)</label>
                                <input type="number" min="0" wire:model="min_spend_to_redeem" class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Masa Aktif Member Default (Hari)</label>
                                <input type="number" min="0" wire:model="default_membership_days" placeholder="Kosong = tanpa batas" class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white">
                            </div>
                        </div>

                        @if ($canEditSettings)
                            <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-slate-800">
                                <x-pos.utility.button type="submit" variant="primary" size="md" icon="ph-floppy-disk">
                                    Simpan Pengaturan
                                </x-pos.utility.button>
                            </div>
                        @endif
                    </form>
                @else
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[240px]">
                                <input
                                    type="text"
                                    wire:model.live.debounce.300ms="search"
                                    placeholder="Cari nama atau no. HP..."
                                    class="w-full sm:w-72 px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
                                >
                                <select
                                    wire:model.live="statusFilter"
                                    class="px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
                                >
                                    <option value="all">Semua Status</option>
                                    <option value="active">Aktif</option>
                                    <option value="expired">Kadaluarsa</option>
                                    <option value="inactive">Nonaktif</option>
                                </select>
                            </div>
                            @if ($canManageMembers)
                                <x-pos.utility.button type="button" variant="primary" size="sm" icon="ph-plus" wire:click="openAddMemberModal">
                                    Tambah / Beri Poin
                                </x-pos.utility.button>
                            @endif
                        </div>

                        <x-pos.table.container>
                            <x-pos.table>
                                <thead class="bg-slate-50 dark:bg-slate-800/40 border-b border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 font-medium">
                                    <tr>
                                        <x-pos.table.th>Pelanggan</x-pos.table.th>
                                        <x-pos.table.th>No. HP</x-pos.table.th>
                                        <x-pos.table.th>Status</x-pos.table.th>
                                        <x-pos.table.th>Masa Aktif</x-pos.table.th>
                                        <x-pos.table.th class="text-right">Saldo Poin</x-pos.table.th>
                                        <x-pos.table.th class="text-right">Aksi</x-pos.table.th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    @forelse ($members as $member)
                                        @php
                                            $status = $member->statusLabel();
                                            $badgeClass = match ($status) {
                                                'Aktif' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
                                                'Kadaluarsa' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
                                                default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                            };
                                        @endphp
                                        <x-pos.table.tr>
                                            <x-pos.table.td class="font-semibold text-slate-900 dark:text-white">{{ $member->customer?->name ?? '-' }}</x-pos.table.td>
                                            <x-pos.table.td>{{ $member->customer?->phone ?? '-' }}</x-pos.table.td>
                                            <x-pos.table.td>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border {{ $badgeClass }}">{{ $status }}</span>
                                            </x-pos.table.td>
                                            <x-pos.table.td>{{ $member->expires_at?->format('d/m/Y') ?? 'Tanpa Batas' }}</x-pos.table.td>
                                            <x-pos.table.td class="text-right font-bold text-amber-600 dark:text-amber-400">{{ number_format((int) $member->points_balance, 0, ',', '.') }}</x-pos.table.td>
                                            <x-pos.table.td class="text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <x-pos.utility.button type="button" variant="secondary" size="sm" icon="ph-clock-counter-clockwise" wire:click="openHistoryModal({{ $member->customer_id }})">
                                                        Riwayat
                                                    </x-pos.utility.button>
                                                    @if ($canManageMembers)
                                                        <x-pos.utility.button type="button" variant="primary" size="sm" icon="ph-pencil-simple" wire:click="openAdjustModal({{ $member->customer_id }})">
                                                            Atur
                                                        </x-pos.utility.button>
                                                    @endif
                                                </div>
                                            </x-pos.table.td>
                                        </x-pos.table.tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                                Belum ada member loyalti terdaftar di cabang ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </x-pos.table>
                        </x-pos.table.container>

                        <x-pos.table.footer :paginator="$members" :perPage="$perPage" :total="$members->total()" />
                    </div>
                @endif
            </div>
        </div>
    </main>

    {{-- Modal: Tambah / Sesuaikan Poin & Masa Aktif --}}
    <x-pos.modal
        wire:model="showAdjustModal"
        :title="$isCreatingNewMember ? 'Tambah / Beri Poin Member' : 'Sesuaikan Poin & Masa Aktif'"
        subtitle="Perubahan berlaku khusus untuk cabang aktif saat ini"
        icon="ph-star"
        maxWidth="lg"
    >
        <form wire:submit.prevent="submitAdjustment" class="space-y-4">
            @if ($isCreatingNewMember)
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Cari Pelanggan</label>
                    <input type="text" wire:model.live.debounce.300ms="adjustCustomerSearch" placeholder="Ketik nama atau no. HP..." class="w-full px-3 py-2 mb-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm">
                    <select wire:model="adjustCustomerId" required class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm">
                        <option value="">-- Pilih Pelanggan --</option>
                        @foreach ($customerOptions as $cust)
                            <option value="{{ $cust->id }}">{{ $cust->name }}{{ $cust->phone ? ' (' . $cust->phone . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="rounded-lg bg-slate-100 dark:bg-slate-800 px-3 py-2 text-sm font-bold text-slate-900 dark:text-white">
                    Pelanggan: {{ $adjustCustomerSearch }}
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Mode Penyesuaian</label>
                        <select wire:model="adjustMode" class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm">
                            <option value="add">Tambah Poin (+)</option>
                            <option value="deduct">Kurangi Poin (-)</option>
                            <option value="set">Set Saldo Baru (=)</option>
                            <option value="meta_only">Ubah Masa Aktif/Status Saja</option>
                        </select>
                    </div>
                    <div class="flex items-end pb-1">
                        <x-pos.form.toggle label="Member Aktif" model="adjustIsActive" />
                    </div>
                </div>
            @endif

            @if ($isCreatingNewMember || $adjustMode !== 'meta_only')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">{{ $isCreatingNewMember ? 'Poin Awal (Opsional)' : 'Jumlah Poin' }}</label>
                    <input type="number" min="0" wire:model="adjustPoints" class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm">
                </div>
            @endif

            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Tanggal Kadaluarsa Member (Opsional)</label>
                <input type="date" wire:model="adjustExpiresAt" class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Catatan / Keterangan</label>
                <textarea rows="2" wire:model="adjustNotes" placeholder="Alasan penambahan / penyesuaian..." class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                <x-pos.utility.button type="button" variant="secondary" wire:click="$set('showAdjustModal', false)">Batal</x-pos.utility.button>
                <x-pos.utility.button type="submit" variant="primary" icon="ph-floppy-disk">Simpan</x-pos.utility.button>
            </div>
        </form>
    </x-pos.modal>

    {{-- Modal: Riwayat Transaksi Poin Customer --}}
    <x-pos.modal
        wire:model="showHistoryModal"
        :title="'Riwayat Poin: ' . $historyCustomerName"
        :subtitle="'Cabang ' . ($branch?->name ?? '-') . ' (maks 100 mutasi terbaru)'"
        icon="ph-clock-counter-clockwise"
        maxWidth="4xl"
    >
        <div class="max-h-[60vh] overflow-y-auto">
            <x-pos.table.container>
                <x-pos.table>
                    <thead class="bg-slate-50 dark:bg-slate-800/40 text-xs text-slate-600 dark:text-slate-300">
                        <tr>
                            <x-pos.table.th>Tanggal</x-pos.table.th>
                            <x-pos.table.th>Jenis</x-pos.table.th>
                            <x-pos.table.th>Ref</x-pos.table.th>
                            <x-pos.table.th class="text-right">Poin</x-pos.table.th>
                            <x-pos.table.th class="text-right">Saldo</x-pos.table.th>
                            <x-pos.table.th>Keterangan</x-pos.table.th>
                            <x-pos.table.th>Operator</x-pos.table.th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        @forelse ($historyTransactions as $tx)
                            <x-pos.table.tr>
                                <x-pos.table.td class="whitespace-nowrap">{{ $tx->created_at?->format('d/m/Y H:i') }}</x-pos.table.td>
                                <x-pos.table.td class="whitespace-nowrap font-semibold">{{ $tx->typeLabel() }}</x-pos.table.td>
                                <x-pos.table.td class="whitespace-nowrap">{{ $tx->sale?->invoice_number ?? $tx->salesReturn?->return_number ?? '-' }}</x-pos.table.td>
                                <x-pos.table.td class="whitespace-nowrap text-right font-bold {{ $tx->points >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ $tx->points >= 0 ? '+' : '' }}{{ number_format($tx->points, 0, ',', '.') }}
                                </x-pos.table.td>
                                <x-pos.table.td class="whitespace-nowrap text-right">{{ number_format($tx->balance_before, 0, ',', '.') }} &rarr; <strong>{{ number_format($tx->balance_after, 0, ',', '.') }}</strong></x-pos.table.td>
                                <x-pos.table.td>{{ $tx->description ?? '-' }}</x-pos.table.td>
                                <x-pos.table.td class="whitespace-nowrap">{{ $tx->creator?->name ?? 'Sistem' }}</x-pos.table.td>
                            </x-pos.table.tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat transaksi poin untuk pelanggan ini di cabang ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-pos.table>
            </x-pos.table.container>
        </div>
        <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-slate-800 mt-4">
            <x-pos.utility.button type="button" variant="secondary" wire:click="closeHistoryModal">Tutup</x-pos.utility.button>
        </div>
    </x-pos.modal>
</div>


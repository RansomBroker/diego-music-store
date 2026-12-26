<div class="flex h-screen w-full overflow-hidden bg-slate-50 dark:bg-slate-900 transition-colors duration-200">
    <!-- Toast Notification Listener -->
    <x-pos.toast />

    <!-- Sidebar -->
    <x-pos-page::sidebar :selectedLogoUrl="$selectedLogoUrl" />

    <!-- Main Content -->
    <main class="flex-1 min-w-0 flex flex-col h-full overflow-hidden">
        <!-- Navbar -->
        <x-pos.navbar
            pageTitle="Data Jenis Operasional"
            backLabel="Dashboard"
        />

        <!-- Main Scrollable Area -->
        <div class="flex-1 overflow-y-auto no-scrollbar p-6">
            <div class="w-full space-y-6">

                <!-- Page Header (Title & Breadcrumbs) -->
                <div>
                    <nav class="text-xs font-semibold text-slate-400 dark:text-slate-500 mb-1.5" aria-label="Breadcrumb">
                        <ol class="inline-flex items-center space-x-1 md:space-x-2">
                            <li class="inline-flex items-center">
                                <a href="/pos/front-office" class="hover:text-primary dark:hover:text-blue-400 transition-colors">POS</a>
                            </li>
                            <li>
                                <div class="flex items-center">
                                    <i class="ph ph-caret-right text-[10px] text-slate-350 dark:text-slate-650 mx-1"></i>
                                    <span class="text-slate-400 dark:text-slate-500">Input Data</span>
                                </div>
                            </li>
                            <li>
                                <div class="flex items-center">
                                    <i class="ph ph-caret-right text-[10px] text-slate-350 dark:text-slate-650 mx-1"></i>
                                    <span class="text-slate-650 dark:text-slate-300 font-bold">Jenis Operasional</span>
                                </div>
                            </li>
                        </ol>
                    </nav>
                    <h1 class="text-2xl font-black text-slate-900 dark:text-white leading-tight">
                        Jenis Operasional {{ $currentBranch?->name ?? '' }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                        Kelola jenis pengeluaran stok operasional dan pemetaan akun COA Beban per cabang.
                    </p>
                </div>

                <!-- Table Card Wrapper -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm rounded-xl overflow-hidden transition-colors duration-200">
                    <!-- Toolbar -->
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/50 dark:bg-slate-800/20">
                        <div class="w-full sm:w-80">
                            <x-pos.form.input
                                model="search"
                                live
                                debounce="350ms"
                                size="sm"
                                icon="ph-magnifying-glass"
                                placeholder="Cari nama, kode, atau akun COA..."
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <x-pos.utility.button variant="secondary" size="sm" icon="ph-chart-bar" href="{{ route('pos.reports.operational') }}">
                                Laporan Operasional
                            </x-pos.utility.button>
                            @if ($canCreate)
                                <x-pos.utility.button variant="primary" size="sm" icon="ph-plus-circle" wire:click="openCreate">
                                    Tambah Jenis
                                </x-pos.utility.button>
                            @endif
                        </div>
                    </div>

                    <!-- Table -->
                    <x-pos.table.container>
                        <x-pos.table>
                            <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-black text-slate-500 uppercase tracking-wider">
                                <tr>
                                    <x-pos.table.th sortable field="name" :sortField="$sortField" :sortDirection="$sortDirection">Nama Jenis</x-pos.table.th>
                                    <x-pos.table.th sortable field="code" :sortField="$sortField" :sortDirection="$sortDirection">Kode</x-pos.table.th>
                                    <x-pos.table.th>Judul Dokumen</x-pos.table.th>
                                    <x-pos.table.th>Akun COA Beban</x-pos.table.th>
                                    <x-pos.table.th sortable field="is_active" :sortField="$sortField" :sortDirection="$sortDirection" class="text-center">Status</x-pos.table.th>
                                    <x-pos.table.th class="text-center">Aksi</x-pos.table.th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-sm font-semibold text-slate-700 dark:text-slate-300">
                                @forelse ($items as $item)
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                        <x-pos.table.td class="font-bold text-slate-900 dark:text-white">
                                            {{ $item->name }}
                                        </x-pos.table.td>
                                        <x-pos.table.td class="font-mono text-xs text-slate-500 dark:text-slate-400">
                                            {{ $item->code }}
                                        </x-pos.table.td>
                                        <x-pos.table.td class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                            {{ $item->document_title ?: \App\Models\OperationalType::DEFAULT_DOCUMENT_TITLE }}
                                        </x-pos.table.td>
                                        <x-pos.table.td>
                                            @if ($item->account)
                                                <div class="flex items-center gap-2">
                                                    <x-pos.utility.pill variant="info" size="xs">{{ $item->account->code }}</x-pos.utility.pill>
                                                    <span class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ $item->account->name }}</span>
                                                </div>
                                            @else
                                                <x-pos.utility.pill variant="danger" size="xs">Belum Diatur</x-pos.utility.pill>
                                            @endif
                                        </x-pos.table.td>
                                        <x-pos.table.td class="text-center">
                                            @if ($item->is_active)
                                                <x-pos.utility.pill variant="success" size="xs">Aktif</x-pos.utility.pill>
                                            @else
                                                <x-pos.utility.pill variant="secondary" size="xs">Nonaktif</x-pos.utility.pill>
                                            @endif
                                        </x-pos.table.td>
                                        <x-pos.table.td class="text-center whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                @if ($canEdit)
                                                    <x-pos.utility.button variant="soft-warning" size="xs" icon="ph-pencil-simple" wire:click="openEdit({{ $item->id }})">
                                                        Ubah
                                                    </x-pos.utility.button>
                                                @endif
                                                @if ($canDelete)
                                                    <x-pos.utility.button variant="soft-danger" size="xs" icon="ph-trash" wire:click="confirmDelete({{ $item->id }})">
                                                        Hapus
                                                    </x-pos.utility.button>
                                                @endif
                                            </div>
                                        </x-pos.table.td>
                                    </tr>
                                @empty
                                    <tr>
                                        <x-pos.table.td colspan="6" class="py-10 text-center text-slate-400 dark:text-slate-500">
                                            Belum ada data jenis operasional.
                                        </x-pos.table.td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </x-pos.table>
                    </x-pos.table.container>

                    <x-pos.table.footer
                        :paginator="$items"
                        perPageModel="perPage"
                        :perPage="$perPage"
                    />
                </div>

            </div>
        </div>
    </main>

    <!-- Modal Tambah / Edit Jenis Operasional -->
    <x-pos.modal
        wire:model="showModal"
        :title="$isEditing ? 'Ubah Jenis Operasional' : 'Tambah Jenis Operasional'"
        subtitle="Pilih akun COA Beban cabang atau ketik nama baru untuk dibuat otomatis."
        icon="ph-briefcase"
        maxWidth="md"
    >
        <div class="space-y-4">
            <div>
                <x-pos.form.input
                    label="Nama Jenis Operasional"
                    model="name"
                    placeholder="Contoh: Endorsement Artis, Sponsor Event..."
                    icon="ph-tag"
                    required
                />
                @error('name')
                    <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <x-pos.form.input
                    label="Judul Dokumen (Cetak/PDF)"
                    model="document_title"
                    placeholder="Contoh: Bukti Pemakaian Barang Internal / Berita Acara Serah Terima (BAST)"
                    icon="ph-file-text"
                    required
                />
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    <button
                        type="button"
                        @click="$wire.set('document_title', 'Bukti Pemakaian Barang Internal', false)"
                        class="px-2 py-0.5 text-[10px] font-bold rounded-md bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-600 cursor-pointer"
                    >
                        Bukti Pemakaian Barang Internal
                    </button>
                    <button
                        type="button"
                        @click="$wire.set('document_title', 'Berita Acara Serah Terima (BAST)', false)"
                        class="px-2 py-0.5 text-[10px] font-bold rounded-md bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-600 cursor-pointer"
                    >
                        Berita Acara Serah Terima (BAST)
                    </button>
                </div>
                @error('document_title')
                    <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Searchable COA Beban Selector (100% client-side Alpine, zero flicker) -->
            <div
                class="relative"
                x-data="{
                    open: false,
                    query: $wire.entangle('coaSearch'),
                    selectedId: $wire.entangle('accountId'),
                    newName: $wire.entangle('newAccountName'),
                    accounts: @js($expenseAccounts->map(fn ($a) => ['id' => (int) $a->id, 'code' => (string) $a->code, 'name' => (string) $a->name])->values()),
                    get filteredAccounts() {
                        const q = (this.query || '').trim().toLowerCase();
                        if (!q || this.selectedId) {
                            return this.accounts.slice(0, 30);
                        }
                        return this.accounts.filter(a =>
                            a.name.toLowerCase().includes(q) || a.code.toLowerCase().includes(q)
                        ).slice(0, 30);
                    },
                    get hasExactMatch() {
                        const q = (this.query || '').trim().toLowerCase();
                        if (!q) return false;
                        return this.accounts.some(a => a.name.toLowerCase() === q);
                    },
                    onInput() {
                        this.selectedId = null;
                        this.newName = '';
                        this.open = true;
                    },
                    pickExisting(acc) {
                        this.selectedId = acc.id;
                        this.newName = '';
                        this.query = acc.code + ' - ' + acc.name;
                        this.open = false;
                    },
                    pickNew() {
                        const clean = (this.query || '').trim();
                        if (!clean) return;
                        this.selectedId = null;
                        this.newName = clean;
                        this.open = false;
                    },
                    clearSelection() {
                        this.selectedId = null;
                        this.newName = '';
                        this.query = '';
                        this.open = true;
                    }
                }"
                @click.away="open = false"
            >
                <label class="block text-xs font-black text-slate-700 dark:text-slate-200 uppercase tracking-wider mb-1.5">
                    Akun COA Beban <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <i class="ph ph-book-open-text text-slate-400 dark:text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 text-sm pointer-events-none"></i>
                    <input
                        type="text"
                        x-model="query"
                        @focus="open = true"
                        @input="onInput()"
                        placeholder="Cari akun beban atau ketik nama akun baru..."
                        class="w-full pl-9 pr-9 py-2.5 text-sm font-semibold rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-2 focus:ring-primary/30 focus:border-primary outline-none transition-colors"
                    />
                    <button
                        type="button"
                        x-show="selectedId || newName || (query || '').length > 0"
                        x-cloak
                        @click="clearSelection()"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 cursor-pointer"
                        title="Kosongkan pilihan akun"
                    >
                        <i class="ph-bold ph-x text-sm"></i>
                    </button>
                </div>

                <div
                    x-show="newName && newName.trim() !== ''"
                    x-cloak
                    class="mt-1.5 p-2 rounded-lg bg-purple-50 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800 text-xs font-semibold text-purple-800 dark:text-purple-200 flex items-center gap-1.5"
                >
                    <i class="ph-bold ph-sparkle"></i>
                    <span>Akan dibuat otomatis akun COA baru (Beban Operasional, kode 611901xxx): <strong x-text="newName"></strong></span>
                </div>

                <div
                    x-show="selectedId"
                    x-cloak
                    class="mt-1.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 flex items-center gap-1"
                >
                    <i class="ph-bold ph-check-circle"></i>
                    <span>Terhubung ke akun COA cabang terpilih.</span>
                </div>

                @error('accountId')
                    <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror

                <div
                    x-show="open"
                    x-cloak
                    class="mt-1 max-h-56 overflow-y-auto bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl divide-y divide-slate-100 dark:divide-slate-700 z-50"
                >
                    <button
                        type="button"
                        x-show="(query || '').trim() !== '' && !hasExactMatch && !selectedId"
                        @click="pickNew()"
                        class="w-full px-3.5 py-2.5 text-left text-xs font-bold text-purple-700 dark:text-purple-300 bg-purple-50/70 dark:bg-purple-950/40 hover:bg-purple-100 dark:hover:bg-purple-900/50 flex items-center gap-2 cursor-pointer"
                    >
                        <i class="ph-bold ph-plus-circle text-sm"></i>
                        <span>Buat akun COA baru: "<span x-text="(query || '').trim()"></span>"</span>
                    </button>

                    <template x-for="acc in filteredAccounts" :key="acc.id">
                        <button
                            type="button"
                            @click="pickExisting(acc)"
                            class="w-full px-3.5 py-2 text-left text-xs hover:bg-slate-50 dark:hover:bg-slate-700 flex items-center justify-between gap-2 cursor-pointer"
                        >
                            <span class="font-bold text-slate-800 dark:text-slate-100 truncate" x-text="acc.name"></span>
                            <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 flex-shrink-0" x-text="acc.code"></span>
                        </button>
                    </template>

                    <div
                        x-show="filteredAccounts.length === 0"
                        class="px-3.5 py-2.5 text-xs text-slate-500 dark:text-slate-400"
                    >
                        Tidak ditemukan akun Beban yang cocok. Ketik nama akun baru untuk membuatnya otomatis.
                    </div>
                </div>
            </div>

            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-primary focus:ring-primary">
                <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Aktif (tampil di layar POS)</span>
            </label>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-700">
                <x-pos.utility.button variant="secondary" size="sm" wire:click="closeModal">
                    Batal
                </x-pos.utility.button>
                <x-pos.utility.button variant="primary" size="sm" icon="ph-check" wire:click="save">
                    {{ $isEditing ? 'Simpan Perubahan' : 'Simpan' }}
                </x-pos.utility.button>
            </div>
        </div>
    </x-pos.modal>

    <!-- Modal Konfirmasi Hapus -->
    <x-pos.modal
        wire:model="showDeleteModal"
        title="Hapus Jenis Operasional?"
        subtitle="Jenis operasional yang sudah dipakai transaksi tidak dapat dihapus."
        icon="ph-trash"
        maxWidth="sm"
    >
        <div class="space-y-4">
            <p class="text-sm text-slate-600 dark:text-slate-300">
                Yakin ingin menghapus jenis operasional <strong class="text-slate-900 dark:text-white">{{ $deletingName }}</strong>?
            </p>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-700">
                <x-pos.utility.button variant="secondary" size="sm" wire:click="closeDeleteModal">
                    Batal
                </x-pos.utility.button>
                <x-pos.utility.button variant="danger" size="sm" icon="ph-trash" wire:click="delete">
                    Ya, Hapus
                </x-pos.utility.button>
            </div>
        </div>
    </x-pos.modal>
</div>


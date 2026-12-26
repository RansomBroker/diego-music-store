<div class="flex-1 flex h-full w-full overflow-hidden">
    <!-- Toast Notification Listener -->
    <x-pos.toast />

    <!-- WEB DISPLAY (Hidden on Print) -->
    <div class="print:hidden flex-1 flex h-full w-full overflow-hidden bg-slate-50 dark:bg-slate-900 transition-colors duration-200">
        <!-- Sidebar -->
        <x-pos-page::sidebar :selectedLogoUrl="$selectedLogoUrl" />

        <!-- Main Content -->
        <main class="flex-1 min-w-0 flex flex-col h-full overflow-hidden">
            <!-- Navbar -->
            <x-pos.navbar
                pageTitle="Manajemen Operasional"
                backLabel="Dashboard"
            />

            <!-- Main Scrollable Content -->
            <div class="flex-1 overflow-y-auto no-scrollbar p-6">
                <div class="w-full space-y-6">

                    <!-- Header & Breadcrumb -->
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div>
                            <nav class="text-sm font-semibold text-slate-400 dark:text-slate-500 mb-1.5" aria-label="Breadcrumb">
                                <ol class="inline-flex items-center space-x-1 md:space-x-2">
                                    <li class="inline-flex items-center">
                                        <a href="/pos/front-office" class="hover:text-primary dark:hover:text-blue-400 transition-colors">POS</a>
                                    </li>
                                    <li>
                                        <div class="flex items-center">
                                            <i class="ph ph-caret-right text-[10px] text-slate-350 dark:text-slate-650 mx-1"></i>
                                            <span class="text-slate-400">Operasional &amp; Keuangan</span>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="flex items-center">
                                            <i class="ph ph-caret-right text-[10px] text-slate-350 dark:text-slate-650 mx-1"></i>
                                            <span class="text-slate-650 dark:text-slate-300 font-bold">Manajemen Operasional</span>
                                        </div>
                                    </li>
                                </ol>
                            </nav>
                            <h1 class="text-2xl font-black text-slate-900 dark:text-white leading-tight">
                                Laporan Manajemen Operasional {{ $currentBranch?->name ?? '' }}
                            </h1>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                                Rekap pengeluaran stok operasional (Operasional Toko, Complimentary, dan CSR) beserta nilai nominal harga jualnya.
                            </p>
                        </div>

                        <!-- Header Action Buttons -->
                        <div class="flex flex-wrap items-center gap-2">
                            @if (\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.pos.view') && \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.checkout'))
                                <x-pos.utility.button
                                    variant="primary"
                                    size="sm"
                                    icon="ph-plus-circle"
                                    href="{{ url('/pos?mode=operational') }}"
                                >
                                    Buat Operasional Baru
                                </x-pos.utility.button>
                            @endif
                            <x-pos.utility.button variant="secondary" size="sm" icon="ph-arrow-counter-clockwise" wire:click="resetFilters">
                                Reset Filter
                            </x-pos.utility.button>
                            <x-pos.utility.button variant="primary" size="sm" icon="ph-printer" onclick="window.print()">
                                Cetak Laporan
                            </x-pos.utility.button>
                        </div>
                    </div>

                    <!-- KPI Summary Cards (Dynamic Grid) -->
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                        <!-- Card 1: Total Transaksi -->
                        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                            <span class="text-xs font-semibold text-slate-400 uppercase">Total Transaksi</span>
                            <div class="text-xl font-black text-slate-900 dark:text-white mt-1">
                                {{ number_format($reportData['total_transactions'] ?? 0, 0, ',', '.') }}
                            </div>
                            <span class="text-[11px] text-slate-500 font-medium mt-1 block">
                                {{ number_format($reportData['total_qty'] ?? 0, 0, ',', '.') }} pcs keluar
                            </span>
                        </div>

                        <!-- Card 2: Total Nilai Nominal Jual -->
                        <div class="bg-white dark:bg-slate-900 border border-purple-200 dark:border-purple-800/70 rounded-2xl p-4 shadow-sm">
                            <span class="text-xs font-semibold text-purple-500 dark:text-purple-400 uppercase">Total Nilai Nominal</span>
                            <div class="text-xl font-black text-purple-700 dark:text-purple-300 mt-1">
                                Rp {{ number_format($reportData['total_nominal'] ?? 0, 0, ',', '.') }}
                            </div>
                            <span class="text-[11px] text-slate-500 font-medium mt-1 block">
                                Akumulasi harga jual normal
                            </span>
                        </div>

                        <!-- Cards 3–5: Operasional Toko, Complimentary, CSR -->
                        @foreach ($reportData['by_type'] ?? [] as $typeKey => $typeSummary)
                            @php
                                $accentClass = match ($typeKey) {
                                    'operasional_toko' => 'text-primary dark:text-blue-400',
                                    'complimentary' => 'text-amber-600 dark:text-amber-400',
                                    'csr' => 'text-emerald-600 dark:text-emerald-400',
                                    default => 'text-slate-900 dark:text-white',
                                };
                            @endphp
                            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                                <span class="text-xs font-semibold text-slate-400 uppercase">{{ $typeSummary['label'] }}</span>
                                <div class="text-xl font-black {{ $accentClass }} mt-1">
                                    Rp {{ number_format($typeSummary['nominal'], 0, ',', '.') }}
                                </div>
                                <span class="text-[11px] text-slate-500 font-medium mt-1 block">
                                    {{ number_format($typeSummary['qty'], 0, ',', '.') }} pcs
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <!-- Table Card (with integrated Filter Toolbar) -->
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 font-bold text-sm text-slate-900 dark:text-white flex justify-between items-center">
                            <span>Rincian Pengeluaran Stok Operasional</span>
                            <span class="text-sm text-slate-400 font-normal uppercase">
                                {{ $reportData['total_transactions'] ?? 0 }} transaksi &bull; {{ $reportData['total_qty'] ?? 0 }} pcs
                            </span>
                        </div>

                        <!-- Integrated Filter Toolbar -->
                        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                                <div>
                                    <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-1 block">Dari Tanggal</label>
                                    <x-pos.form.input type="date" model="dateFrom" :live="true" size="sm" />
                                </div>
                                <div>
                                    <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-1 block">Sampai Tanggal</label>
                                    <x-pos.form.input type="date" model="dateTo" :live="true" size="sm" />
                                </div>
                                <div>
                                    <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-1 block">Cabang</label>
                                    <x-pos.form.select model="selectedBranchId" :live="true" size="sm" icon="ph-storefront">
                                        @if (\App\Helpers\BranchHelper::canAccessAllBranches() && count($branches) > 1)
                                            <option value="">Semua Cabang</option>
                                        @endif
                                        @foreach ($branches as $branch)
                                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                        @endforeach
                                    </x-pos.form.select>
                                </div>
                                <div>
                                    <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-1 block">Tujuan Operasional</label>
                                    <x-pos.form.select model="selectedOperationalType" :live="true" size="sm" icon="ph-briefcase">
                                        <option value="">Semua Tujuan</option>
                                        @foreach ($operationalTypeOptions ?? [] as $opKey => $opLabel)
                                            <option value="{{ $opKey }}">{{ $opLabel }}</option>
                                        @endforeach
                                    </x-pos.form.select>
                                </div>
                                <div>
                                    <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-1 block">Pencarian</label>
                                    <x-pos.form.input type="text" model="search" :live="true" debounce="350ms" size="sm" icon="ph-magnifying-glass" placeholder="No. ref, produk, SKU..." />
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-200/70 dark:border-slate-700/70">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mr-1">Cepat:</span>
                                <x-pos.utility.button variant="secondary" size="xs" wire:click="setQuickDateRange('today')">Hari Ini</x-pos.utility.button>
                                <x-pos.utility.button variant="secondary" size="xs" wire:click="setQuickDateRange('this_week')">Minggu Ini</x-pos.utility.button>
                                <x-pos.utility.button variant="secondary" size="xs" wire:click="setQuickDateRange('this_month')">Bulan Ini</x-pos.utility.button>
                                <x-pos.utility.button variant="secondary" size="xs" wire:click="setQuickDateRange('this_year')">Tahun Ini</x-pos.utility.button>
                            </div>
                        </div>

                        <x-pos.table.container>
                            <x-pos.table>
                                <thead class="bg-slate-50 dark:bg-slate-800/40 border-b border-slate-400 dark:border-slate-600 text-slate-700 dark:text-slate-200 font-medium">
                                    <tr class="divide-x divide-slate-400 dark:divide-slate-600">
                                        <x-pos.table.th>Tanggal &amp; Jam</x-pos.table.th>
                                        <x-pos.table.th>No. Ref / Invoice</x-pos.table.th>
                                        <x-pos.table.th>Jenis Transaksi</x-pos.table.th>
                                        <x-pos.table.th>Petugas / Kasir</x-pos.table.th>
                                        <x-pos.table.th>Kode</x-pos.table.th>
                                        <x-pos.table.th>Nama Barang</x-pos.table.th>
                                        <x-pos.table.th>Tujuan</x-pos.table.th>
                                        <x-pos.table.th class="text-center">Qty</x-pos.table.th>
                                        <x-pos.table.th class="text-right">Harga Jual Satuan</x-pos.table.th>
                                        <x-pos.table.th class="text-right">Nilai Nominal</x-pos.table.th>
                                        <x-pos.table.th>Catatan</x-pos.table.th>
                                        <x-pos.table.th class="text-center">Aksi</x-pos.table.th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-400 dark:divide-slate-600">
                                    @forelse ($paginatedItems as $row)
                                        <x-pos.table.tr class="align-top">
                                            @if (!empty($row['is_first_item']))
                                                <x-pos.table.td rowspan="{{ $row['rowspan'] }}" class="whitespace-nowrap font-bold text-slate-900 dark:text-white border-r border-slate-400 dark:border-slate-600">
                                                    {{ $row['invoice_date'] }}
                                                    @if (!empty($row['invoice_time']))
                                                        <span class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ $row['invoice_time'] }}</span>
                                                    @endif
                                                </x-pos.table.td>
                                                <x-pos.table.td rowspan="{{ $row['rowspan'] }}" class="whitespace-nowrap font-bold text-primary dark:text-blue-400 border-r border-slate-400 dark:border-slate-600">
                                                    {{ $row['invoice_number'] }}
                                                </x-pos.table.td>
                                                <x-pos.table.td rowspan="{{ $row['rowspan'] }}" class="whitespace-nowrap border-r border-slate-400 dark:border-slate-600">
                                                    @if ($row['is_operational_only'])
                                                        <x-pos.utility.pill variant="info" size="xs">100% Operasional</x-pos.utility.pill>
                                                    @else
                                                        <x-pos.utility.pill variant="warning" size="xs">Mix Penjualan</x-pos.utility.pill>
                                                    @endif
                                                </x-pos.table.td>
                                                <x-pos.table.td rowspan="{{ $row['rowspan'] }}" class="whitespace-nowrap font-semibold text-slate-800 dark:text-slate-200 border-r border-slate-400 dark:border-slate-600">
                                                    {{ $row['cashier_name'] }}
                                                </x-pos.table.td>
                                            @endif
                                            <x-pos.table.td class="whitespace-nowrap font-mono text-xs text-slate-600 dark:text-slate-300 border-r border-slate-400 dark:border-slate-600">{{ $row['sku'] }}</x-pos.table.td>
                                            <x-pos.table.td class="font-bold text-slate-900 dark:text-white whitespace-normal border-r border-slate-400 dark:border-slate-600" style="min-width: 200px; max-width: 320px; overflow-wrap: anywhere;">{{ $row['product_name'] }}</x-pos.table.td>
                                            <x-pos.table.td class="whitespace-nowrap border-r border-slate-400 dark:border-slate-600">
                                                <x-pos.utility.pill variant="info" size="xs">{{ $row['operational_type_label'] }}</x-pos.utility.pill>
                                            </x-pos.table.td>
                                            <x-pos.table.td class="text-center font-bold border-r border-slate-400 dark:border-slate-600">{{ $row['quantity'] }}</x-pos.table.td>
                                            <x-pos.table.td class="text-right whitespace-nowrap font-semibold border-r border-slate-400 dark:border-slate-600">Rp {{ number_format($row['unit_price'], 0, ',', '.') }}</x-pos.table.td>
                                            <x-pos.table.td class="text-right whitespace-nowrap font-black text-purple-700 dark:text-purple-300 border-r border-slate-400 dark:border-slate-600">Rp {{ number_format($row['nominal_total'], 0, ',', '.') }}</x-pos.table.td>
                                            <x-pos.table.td data-keep-border-r="true" class="text-xs text-slate-600 dark:text-slate-300 whitespace-normal border-r border-slate-400 dark:border-slate-600" style="min-width: 180px; max-width: 260px; overflow-wrap: anywhere;">
                                                @if (!empty($row['operational_purpose']))
                                                    <div><span class="font-bold not-italic text-slate-700 dark:text-slate-200">Tujuan:</span> {{ $row['operational_purpose'] }}</div>
                                                @endif
                                                @if (!empty($row['operational_recipient']))
                                                    <div><span class="font-bold not-italic text-slate-700 dark:text-slate-200">Penerima:</span> {{ $row['operational_recipient'] }}</div>
                                                @endif
                                                <div class="italic">{{ $row['notes'] }}</div>
                                            </x-pos.table.td>
                                            @if (!empty($row['is_first_item']))
                                                <x-pos.table.td rowspan="{{ $row['rowspan'] }}" class="text-center whitespace-nowrap border-l border-slate-400 dark:border-slate-600">
                                                    <div class="inline-flex items-center gap-1.5">
                                                        <x-pos.utility.button
                                                            :href="route('pos.receipt.operational', ['sale' => $row['sale_id']])"
                                                            target="_blank"
                                                            variant="primary"
                                                            size="xs"
                                                            icon="ph-printer"
                                                            title="Cetak Rincian / Invoice Operasional"
                                                        >
                                                            Cetak
                                                        </x-pos.utility.button>
                                                        <x-pos.utility.button
                                                            :href="route('pos.receipt.operational.pdf', ['sale' => $row['sale_id']])"
                                                            target="_blank"
                                                            variant="secondary"
                                                            size="xs"
                                                            icon="ph-file-pdf"
                                                            title="Download PDF Rincian Operasional"
                                                        >
                                                            PDF
                                                        </x-pos.utility.button>
                                                        @if ($canEditSale ?? false)
                                                            <x-pos.utility.button
                                                                variant="soft-warning"
                                                                size="xs"
                                                                icon="ph-pencil-simple"
                                                                wire:click="requestEditSale({{ $row['sale_id'] }})"
                                                                title="Edit Transaksi Operasional"
                                                            >
                                                                Edit
                                                            </x-pos.utility.button>
                                                        @endif
                                                        @if ($canDeleteSale ?? false)
                                                            <x-pos.utility.button
                                                                variant="soft-danger"
                                                                size="xs"
                                                                icon="ph-trash"
                                                                wire:click="confirmDeleteSale({{ $row['sale_id'] }})"
                                                                title="Hapus Transaksi Operasional"
                                                            >
                                                                Hapus
                                                            </x-pos.utility.button>
                                                        @endif
                                                    </div>
                                                </x-pos.table.td>
                                            @endif
                                        </x-pos.table.tr>
                                    @empty
                                        <x-pos.table.empty colspan="12" icon="ph-briefcase" message="Belum ada pengeluaran stok operasional pada periode ini." />
                                    @endforelse
                                </tbody>
                            </x-pos.table>
                        </x-pos.table.container>

                        <x-pos.table.footer :paginator="$paginatedItems" perPageModel="perPage" :perPage="$perPage" />
                    </div>
                </div>
            </div>
        </main>

        <!-- Modal Otorisasi OTP Edit & Hapus Transaksi Operasional -->
        @include('livewire.pos-transactions.components.otp-action-modal')
    </div>

    <!-- Print Template -->
    <div class="hidden print:block text-black bg-white p-4 w-full">
        <div style="border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 12px;">
            <h1 style="font-size: 16pt; font-weight: bold; margin: 0;">{{ $currentBranch?->store_name ?: 'DIEGO MUSIC STORE' }}</h1>
            <div style="font-size: 9pt;">Cabang: {{ $currentBranch?->name ?: 'Semua Cabang' }} | Dicetak: {{ now()->format('d/m/Y H:i') }}</div>
        </div>
        <h2 style="text-align: center; font-size: 13pt; font-weight: bold; text-decoration: underline; margin-bottom: 8px;">
            LAPORAN MANAJEMEN OPERASIONAL
        </h2>
        <div style="text-align: center; font-size: 9pt; margin-bottom: 12px;">
            Periode: {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') : '-' }} s/d {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('d/m/Y') : '-' }}
        </div>
        <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt;">
            <thead>
                <tr>
                    <th style="border: 1px solid #000; padding: 4px; background: #eee;">Tanggal</th>
                    <th style="border: 1px solid #000; padding: 4px; background: #eee;">No. Ref</th>
                    <th style="border: 1px solid #000; padding: 4px; background: #eee;">Kode</th>
                    <th style="border: 1px solid #000; padding: 4px; background: #eee;">Barang</th>
                    <th style="border: 1px solid #000; padding: 4px; background: #eee;">Tujuan</th>
                    <th style="border: 1px solid #000; padding: 4px; background: #eee; text-align: center;">Qty</th>
                    <th style="border: 1px solid #000; padding: 4px; background: #eee; text-align: right;">Harga Jual</th>
                    <th style="border: 1px solid #000; padding: 4px; background: #eee; text-align: right;">Nilai Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reportData['items'] ?? [] as $row)
                    <tr>
                        <td style="border: 1px solid #000; padding: 4px;">{{ $row['invoice_date'] }}</td>
                        <td style="border: 1px solid #000; padding: 4px;">{{ $row['invoice_number'] }}</td>
                        <td style="border: 1px solid #000; padding: 4px;">{{ $row['sku'] }}</td>
                        <td style="border: 1px solid #000; padding: 4px;">{{ $row['product_name'] }}</td>
                        <td style="border: 1px solid #000; padding: 4px;">{{ $row['operational_type_label'] }}</td>
                        <td style="border: 1px solid #000; padding: 4px; text-align: center;">{{ $row['quantity'] }}</td>
                        <td style="border: 1px solid #000; padding: 4px; text-align: right;">Rp {{ number_format($row['unit_price'], 0, ',', '.') }}</td>
                        <td style="border: 1px solid #000; padding: 4px; text-align: right;">Rp {{ number_format($row['nominal_total'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="border: 1px solid #000; padding: 10px; text-align: center;">Tidak ada data operasional pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" style="border: 1px solid #000; padding: 5px; font-weight: bold; text-align: right;">TOTAL</td>
                    <td style="border: 1px solid #000; padding: 5px; font-weight: bold; text-align: center;">{{ number_format($reportData['total_qty'] ?? 0, 0, ',', '.') }}</td>
                    <td style="border: 1px solid #000; padding: 5px;"></td>
                    <td style="border: 1px solid #000; padding: 5px; font-weight: bold; text-align: right;">Rp {{ number_format($reportData['total_nominal'] ?? 0, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

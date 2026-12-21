<div class="flex h-screen w-full overflow-hidden bg-slate-50 dark:bg-slate-900 transition-colors duration-200">
    <!-- Toast Notification Listener -->
    <x-pos.toast />

    {{-- POS Sidebar --}}
    <x-pos-page::sidebar :selectedLogoUrl="$selectedLogoUrl" />

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-full overflow-hidden">
        <x-pos.navbar
            pageTitle="Penawaran Harga (SQ)"
            backLabel="Dashboard"
        />

        <div class="flex-1 overflow-y-auto no-scrollbar p-6">
            <div class="w-full space-y-6">

                <!-- Page Header -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <nav class="text-xs font-semibold text-slate-400 dark:text-slate-500 mb-1.5" aria-label="Breadcrumb">
                            <ol class="inline-flex items-center space-x-1 md:space-x-2">
                                <li class="inline-flex items-center">
                                    <a href="/pos/front-office" class="hover:text-primary dark:hover:text-blue-400 transition-colors">POS</a>
                                </li>
                                <li>
                                    <div class="flex items-center">
                                        <i class="ph ph-caret-right text-[10px] text-slate-400 dark:text-slate-600 mx-1"></i>
                                        <span class="text-slate-600 dark:text-slate-300 font-bold">Penawaran Harga (SQ)</span>
                                    </div>
                                </li>
                            </ol>
                        </nav>
                        <h1 class="text-2xl font-black text-slate-900 dark:text-white leading-tight">
                            Penawaran Harga (Sales Quotation)
                        </h1>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Buat penawaran harga resmi ke member atau prospek, cetak PDF, kirim WhatsApp, dan terbitkan faktur langsung ke POS Kasir.
                        </p>
                    </div>

                    @if (\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.sales_quotations.create'))
                        <x-pos.utility.button
                            variant="primary"
                            icon="ph-plus"
                            wire:click="openCreateModal"
                        >
                            Buat Penawaran Baru
                        </x-pos.utility.button>
                    @endif
                </div>

                <!-- Filters & Table Card -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm rounded-2xl overflow-hidden">
                    <!-- Filter Bar -->
                    <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex flex-col lg:flex-row gap-3 items-stretch lg:items-center justify-between bg-slate-50/70 dark:bg-slate-800/30">
                        <div class="flex-1 flex flex-col sm:flex-row gap-3">
                            <div class="relative flex-1 max-w-sm">
                                <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <input
                                    type="text"
                                    wire:model.live.debounce.300ms="search"
                                    placeholder="Cari No. SQ, nama pelanggan/prospek..."
                                    class="w-full pl-9 pr-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none"
                                >
                            </div>

                            <select
                                wire:model.live="statusFilter"
                                class="px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 outline-none"
                            >
                                <option value="">Semua Status</option>
                                <option value="draft">Draft</option>
                                <option value="sent">Sent (Terkirim)</option>
                                <option value="approved">Approved (Disetujui)</option>
                                <option value="rejected">Rejected (Ditolak)</option>
                                <option value="closed">Closed (Sudah Jadi Faktur)</option>
                            </select>

                            <div class="flex items-center gap-2">
                                <input type="date" wire:model.live="dateFrom" class="px-2.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                                <span class="text-xs text-slate-400">s/d</span>
                                <input type="date" wire:model.live="dateTo" class="px-2.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                            </div>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="pos-fo-table w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="px-4 py-3">No. Penawaran</th>
                                    <th class="px-4 py-3">Pelanggan</th>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3 text-right">Total</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                                @forelse ($quotations as $sq)
                                    @php
                                        $badgeClass = match($sq->status) {
                                            'draft' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                                            'sent' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                                            'approved' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
                                            'rejected' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300',
                                            'closed' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
                                            default => 'bg-slate-100 text-slate-700',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/30 transition-colors">
                                        <td class="px-4 py-3.5 font-extrabold text-slate-900 dark:text-white whitespace-nowrap">
                                            <button type="button" wire:click="openDetailModal({{ $sq->id }})" class="hover:text-primary hover:underline text-left">
                                                {{ $sq->quotation_number }}
                                            </button>
                                            <div class="text-[11px] font-normal text-slate-400">
                                                {{ $sq->items->count() }} item &bull; {{ $sq->createdBy?->name ?? 'System' }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="font-bold text-slate-800 dark:text-slate-100">
                                                {{ $sq->display_customer_name }}
                                            </div>
                                            @if (! $sq->customer_id)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800">
                                                    Prospek / Non-Member
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap text-slate-600 dark:text-slate-300">
                                            <div>{{ $sq->quotation_date?->format('d M Y') ?? '-' }}</div>
                                            @if ($sq->valid_until)
                                                <div class="text-[11px] text-slate-400">s/d {{ $sq->valid_until->format('d M Y') }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 text-right font-extrabold text-slate-900 dark:text-white whitespace-nowrap">
                                            Rp {{ number_format((int) $sq->grand_total, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                                    {{ ucfirst($sq->status) }}
                                                </span>
                                                @if ($sq->status !== 'closed' && \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.sales_quotations.edit'))
                                                    <select
                                                        wire:change="updateStatus({{ $sq->id }}, $event.target.value)"
                                                        class="text-[11px] px-1.5 py-0.5 rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300"
                                                        title="Ubah Status Cepat"
                                                    >
                                                        <option value="draft" @selected($sq->status === 'draft')>Draft</option>
                                                        <option value="sent" @selected($sq->status === 'sent')>Sent</option>
                                                        <option value="approved" @selected($sq->status === 'approved')>Approved</option>
                                                        <option value="rejected" @selected($sq->status === 'rejected')>Rejected</option>
                                                    </select>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5 justify-end">
                                                <x-pos.utility.button
                                                    :href="route('pos.sales-quotations.pdf', $sq->id)"
                                                    target="_blank"
                                                    variant="secondary"
                                                    size="xs"
                                                    icon="ph-printer"
                                                    title="Cetak / Lihat PDF"
                                                >
                                                    PDF
                                                </x-pos.utility.button>

                                                <x-pos.utility.button
                                                    type="button"
                                                    wire:click="openWaModal({{ $sq->id }})"
                                                    variant="soft-success"
                                                    size="xs"
                                                    icon="ph-whatsapp-logo"
                                                    title="Kirim PDF via WhatsApp"
                                                >
                                                    WA
                                                </x-pos.utility.button>

                                                @if ($sq->status === 'approved' && \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.sales_quotations.convert'))
                                                    <x-pos.utility.button
                                                        type="button"
                                                        wire:click="issueInvoice({{ $sq->id }})"
                                                        variant="primary"
                                                        size="xs"
                                                        icon="ph-receipt"
                                                        title="Terbitkan Faktur ke POS"
                                                    >
                                                        Terbitkan Faktur
                                                    </x-pos.utility.button>
                                                @endif

                                                @if ($sq->status !== 'closed' && \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.sales_quotations.edit'))
                                                    <x-pos.utility.button
                                                        type="button"
                                                        wire:click="openEditModal({{ $sq->id }})"
                                                        variant="warning"
                                                        size="xs"
                                                        icon="ph-pencil-simple"
                                                        title="Edit Penawaran"
                                                    />
                                                @endif

                                                @if ($sq->status !== 'closed' && \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.sales_quotations.delete'))
                                                    <x-pos.utility.button
                                                        type="button"
                                                        wire:click="deleteQuotation({{ $sq->id }})"
                                                        wire:confirm="Yakin ingin menghapus penawaran {{ $sq->quotation_number }}?"
                                                        variant="danger"
                                                        size="xs"
                                                        icon="ph-trash"
                                                        title="Hapus Penawaran"
                                                    />
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-10 text-center text-slate-400 dark:text-slate-500">
                                            Belum ada penawaran harga pada cabang ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($quotations->hasPages())
                        <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                            {{ $quotations->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </main>

    @include('livewire.pos-sales-quotations.components.form-modal')

    <!-- Modal WhatsApp PDF -->
    <x-pos.modal
        wire:model="showWaModal"
        title="Kirim Penawaran via WhatsApp"
        :subtitle="'No. SQ: ' . $waQuotationNumber"
        icon="ph-whatsapp-logo"
        maxWidth="md"
    >
        <form wire:submit="sendWhatsApp" class="space-y-4">
            <x-pos.form.input
                label="Nomor WhatsApp Tujuan"
                model="waPhone"
                placeholder="Contoh: 081234567890"
                required
            />

            <div class="flex justify-end gap-2 pt-2">
                <x-pos.utility.button type="button" wire:click="closeWaModal" variant="secondary" size="sm">
                    Batal
                </x-pos.utility.button>
                <x-pos.utility.button type="submit" variant="success" size="sm" icon="ph-paper-plane-tilt">
                    Kirim PDF WhatsApp
                </x-pos.utility.button>
            </div>
        </form>
    </x-pos.modal>

    <!-- Modal Detail SQ -->
    <x-pos.modal
        wire:model="showDetailModal"
        title="Detail Penawaran Harga"
        :subtitle="$detailQuotation?->quotation_number ?? ''"
        icon="ph-file-text"
        maxWidth="2xl"
    >
        @if ($detailQuotation)
            <div class="space-y-4 text-xs">
                <div class="grid grid-cols-2 gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div>
                        <span class="text-slate-400 block">Pelanggan</span>
                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ $detailQuotation->display_customer_name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Status</span>
                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ ucfirst($detailQuotation->status) }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Tanggal</span>
                        <span class="font-semibold">{{ $detailQuotation->quotation_date?->format('d/m/Y') ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Berlaku Sampai</span>
                        <span class="font-semibold">{{ $detailQuotation->valid_until?->format('d/m/Y') ?? '-' }}</span>
                    </div>
                </div>

                <div class="border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
                    <table class="pos-fo-table w-full text-left text-xs">
                        <thead class="bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            <tr>
                                <th class="px-3 py-2">Produk</th>
                                <th class="px-3 py-2 text-center">Qty</th>
                                <th class="px-3 py-2 text-right">Harga</th>
                                <th class="px-3 py-2 text-right">Diskon</th>
                                <th class="px-3 py-2 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($detailQuotation->items as $dItem)
                                <tr>
                                    <td class="px-3 py-2 font-semibold">
                                        {{ $dItem->productVariant?->product?->name ?? '-' }}
                                        @if ($dItem->productVariant?->name)
                                            <span class="text-slate-400">- {{ $dItem->productVariant->name }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-center">{{ (int) $dItem->quantity }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format((int) $dItem->price, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right">
                                        @if ((int) $dItem->discount_amount > 0)
                                            <span class="text-rose-600 font-semibold">-Rp {{ number_format((int) $dItem->discount_amount, 0, ',', '.') }}</span>
                                            @if ($dItem->discount_type === 'percent' && (int) $dItem->discount_value > 0)
                                                <span class="text-[10px] text-slate-400 block">({{ $dItem->discount_value }}%)</span>
                                            @endif
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right font-bold">Rp {{ number_format((int) $dItem->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-slate-200 dark:border-slate-800">
                    <span class="font-bold text-slate-500">Grand Total</span>
                    <span class="text-base font-black text-slate-900 dark:text-white">Rp {{ number_format((int) $detailQuotation->grand_total, 0, ',', '.') }}</span>
                </div>
            </div>
        @endif
    </x-pos.modal>
</div>


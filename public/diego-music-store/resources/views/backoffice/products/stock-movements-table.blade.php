@php
    $canViewCost = \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost');
    $fifoLayers = $fifoLayers ?? collect();
@endphp

@if($fifoLayers->isNotEmpty())
<div class="mb-4 overflow-x-auto rounded-lg border border-emerald-200 dark:border-emerald-800/60">
    <div class="bg-emerald-50/70 dark:bg-emerald-950/30 px-4 py-2 text-xs font-bold uppercase tracking-wider text-emerald-900 dark:text-emerald-200 border-b border-emerald-200 dark:border-emerald-800/60">
        Batch FIFO Aktif (Urutan Keluar Terlama → Terbaru)
    </div>
    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-left text-xs text-gray-600 dark:text-gray-300">
        <thead class="bg-gray-50 dark:bg-gray-800 uppercase text-gray-700 dark:text-gray-300">
            <tr>
                <th class="px-4 py-2">Tgl Masuk</th>
                <th class="px-4 py-2">Cabang</th>
                <th class="px-4 py-2">Sumber</th>
                <th class="px-4 py-2 text-right">Qty Awal</th>
                <th class="px-4 py-2 text-right">Sisa Qty</th>
                @if($canViewCost)
                <th class="px-4 py-2 text-right">HPP / Unit</th>
                <th class="px-4 py-2 text-right">Nilai Sisa</th>
                @endif
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
            @foreach($fifoLayers as $layer)
                <tr>
                    <td class="px-4 py-2 whitespace-nowrap text-gray-900 dark:text-white">{{ optional($layer->received_at)->format('d M Y H:i') }}</td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $layer->branch?->name ?? '-' }}</td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $layer->notes ?: "{$layer->source_type} #{$layer->source_id}" }}</td>
                    <td class="px-4 py-2 text-right whitespace-nowrap">{{ number_format($layer->qty_initial) }}</td>
                    <td class="px-4 py-2 text-right font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">{{ number_format($layer->qty_remaining) }}</td>
                    @if($canViewCost)
                    <td class="px-4 py-2 text-right whitespace-nowrap">Rp {{ number_format($layer->unit_cost, 0, ',', '.') }}</td>
                    <td class="px-4 py-2 text-right font-semibold text-gray-900 dark:text-white whitespace-nowrap">Rp {{ number_format($layer->qty_remaining * $layer->unit_cost, 0, ',', '.') }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-left text-sm text-gray-500 dark:text-gray-400">
        <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-700 dark:text-gray-300">
            <tr>
                <th scope="col" class="px-6 py-3">Waktu</th>
                <th scope="col" class="px-6 py-3">Varian</th>
                <th scope="col" class="px-6 py-3">Cabang</th>
                <th scope="col" class="px-6 py-3">Tipe</th>
                <th scope="col" class="px-6 py-3 text-right">Qty</th>
                @if($canViewCost)
                <th scope="col" class="px-6 py-3 text-right">Harga Satuan</th>
                <th scope="col" class="px-6 py-3 text-right">HPP FIFO</th>
                <th scope="col" class="px-6 py-3 text-right">Total Nilai</th>
                @endif
                <th scope="col" class="px-6 py-3">Dokumen Referensi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
            @foreach($movements as $movement)
                @php
                    $allocs = $movement->relationLoaded('fifoAllocations') ? $movement->fifoAllocations : collect();
                    $totalVal = ($movement->type === 'out' && $allocs->isNotEmpty())
                        ? (int) $allocs->sum('total_cost')
                        : ((int) $movement->quantity * (int) $movement->unit_cost);
                @endphp
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                    <td class="px-6 py-4 whitespace-nowrap text-gray-900 dark:text-white">
                        {{ $movement->created_at->format('d M Y H:i') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        {{ $movement->productVariant->name ?: 'Default (No Variant)' }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        {{ $movement->branch->name }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($movement->type === 'in')
                            <span class="inline-flex items-center rounded-md bg-green-50 dark:bg-green-900/30 px-2 py-1 text-xs font-medium text-green-700 dark:text-green-400 ring-1 ring-inset ring-green-600/20 dark:ring-green-500/20">
                                Masuk (IN)
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-md bg-red-50 dark:bg-red-900/30 px-2 py-1 text-xs font-medium text-red-700 dark:text-red-400 ring-1 ring-inset ring-red-600/20 dark:ring-red-500/20">
                                Keluar (OUT)
                            </span>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right font-bold {{ $movement->type === 'in' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $movement->type === 'in' ? '+' : '-' }}{{ number_format($movement->quantity) }}
                    </td>
                    @if($canViewCost)
                    <td class="px-6 py-4 whitespace-nowrap text-right text-gray-900 dark:text-white">
                        Rp {{ number_format($movement->unit_cost, 0, ',', '.') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-gray-900 dark:text-white">
                        Rp {{ number_format($movement->hpp, 0, ',', '.') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-gray-900 dark:text-white">
                        Rp {{ number_format($totalVal, 0, ',', '.') }}
                    </td>
                    @endif
                    <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-700 dark:text-gray-300">
                        {{ $movement->reference_label }}
                        @if($canViewCost && $allocs->isNotEmpty())
                            <div class="text-[11px] font-normal text-gray-400">
                                {{ $allocs->map(fn($a) => "{$a->quantity}×Rp " . number_format($a->unit_cost, 0, ',', '.'))->implode(' + ') }}
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

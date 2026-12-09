@php
    $resolvedBranchId = isset($branchId) && (int) $branchId > 0
        ? (int) $branchId
        : (auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null);
    $variant = $variantId ? \App\Models\ProductVariant::with([
        'product',
        'branchPrices' => fn ($q) => $resolvedBranchId ? $q->where('branch_id', $resolvedBranchId) : $q,
    ])->find($variantId) : null;
    $newPrice = intval($newPrice ?? 0);
    $currentCostPrice = $variant ? $variant->costPriceForBranch($resolvedBranchId) : 0;
    $displaySellingPrice = isset($sellingPrice) && intval($sellingPrice) > 0
        ? intval($sellingPrice)
        : ($variant ? $variant->priceForBranch($resolvedBranchId) : 0);
@endphp

@if ($variant)
    <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200/70 dark:border-gray-700/70 mb-2">
        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Varian Produk</h4>
        <p class="text-base font-bold text-gray-800 dark:text-gray-100 mt-0.5">
            [{{ $variant->sku }}] {{ $variant->product->name }}{{ $variant->name ? ' - ' . $variant->name : '' }}
        </p>
        <div class="grid grid-cols-3 gap-4 mt-3 pt-3 border-t border-gray-200/60 dark:border-gray-700/60">
            <div>
                <span class="text-xs text-gray-500 dark:text-gray-400 block">Harga Beli Saat Ini (Cabang)</span>
                <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                    {{ \App\Helpers\FormatHelper::rupiah($currentCostPrice) }}
                </span>
            </div>
            <div>
                <span class="text-xs text-gray-500 dark:text-gray-400 block">Harga Beli Baru (Transaksi)</span>
                <span class="text-sm font-semibold text-primary-600 dark:text-primary-400">
                    {{ \App\Helpers\FormatHelper::rupiah($newPrice) }}
                </span>
            </div>
            <div>
                <span class="text-xs text-gray-500 dark:text-gray-400 block">Harga Jual Dasar (Cabang)</span>
                <span class="text-sm font-semibold text-emerald-600 dark:text-emerald-400">
                    {{ \App\Helpers\FormatHelper::rupiah($displaySellingPrice) }}
                </span>
            </div>
        </div>
    </div>
@else
    <div class="p-4 text-center text-sm text-gray-500 dark:text-gray-400">
        Silakan pilih produk/varian terlebih dahulu untuk melihat dan memperbarui harga Pricing Tiers.
    </div>
@endif

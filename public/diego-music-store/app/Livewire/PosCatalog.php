<?php

namespace App\Livewire;

use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Helpers\ProductHelper;
use App\Models\Branch;
use App\Models\DiscountEvent;
use App\Models\Product;
use App\Models\ProductBranchStock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class PosCatalog extends Component
{
    use WithPagination;

    public string $search = '';
    public string $category = '';
    public string $stockFilter = 'all';
    public int $perPage = 20;

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(auth()->user(), 'fo.catalog.view'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategory(): void
    {
        $this->resetPage();
    }

    public function updatingStockFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStockFilter($value): void
    {
        if (! in_array($value, ['all', 'out', 'available'], true)) {
            $this->stockFilter = 'all';
        }
    }

    public function updatedPerPage($value): void
    {
        $this->perPage = in_array((int) $value, [20, 50, 100], true) ? (int) $value : 20;
        $this->resetPage();
    }

    public function copyCatalogList(): void
    {
        $branchId = BranchHelper::getActiveBranchId();
        $branch = Branch::findOrFail($branchId);
        $query = Product::query()
            ->where('is_active', true)
            ->whereHas('variants', fn (Builder $variants) => $variants->where('is_active', true)
                ->whereHas('branchStocks', fn (Builder $stocks) => $stocks->where('branch_id', $branchId)))
            ->when($this->category !== '', fn (Builder $products) => $products->where('category', $this->category))
            ->when($this->search !== '', function (Builder $products) use ($branchId) {
                $term = '%' . trim($this->search) . '%';
                $products->where(function (Builder $search) use ($term, $branchId) {
                    $search->where('name', 'like', $term)
                        ->orWhere('category', 'like', $term)
                        ->orWhere('brand', 'like', $term)
                        ->orWhereHas('variants', fn (Builder $variants) => $variants->where('is_active', true)
                            ->where(fn (Builder $fields) => $fields->where('name', 'like', $term)
                                ->orWhere('sku', 'like', $term)
                                ->orWhere('barcode', 'like', $term)
                                ->orWhereHas('branchStocks', fn (Builder $stocks) => $stocks->where('branch_id', $branchId)
                                    ->where(fn (Builder $branchFields) => $branchFields->where('branch_sku', 'like', $term)
                                        ->orWhere('branch_product_name', 'like', $term)))));
                });
            })
            ->when($this->stockFilter === 'out', fn (Builder $products) => $products->where(function (Builder $products) use ($branchId) {
                $products->where('type', 'service')
                    ->orWhereDoesntHave('variants', fn (Builder $variants) => $variants->where('is_active', true)
                        ->whereHas('branchStocks', fn (Builder $stocks) => $stocks->where('branch_id', $branchId)->where('stock', '>', 0)));
            }))
            ->when($this->stockFilter === 'available', fn (Builder $products) => $products->where(function (Builder $products) use ($branchId) {
                $products->where('type', 'service')
                    ->orWhereHas('variants', fn (Builder $variants) => $variants->where('is_active', true)
                        ->whereHas('branchStocks', fn (Builder $stocks) => $stocks->where('branch_id', $branchId)->where('stock', '>', 0)));
            }))
            ->with(['variants' => fn ($variants) => $variants->where('is_active', true)
                ->whereHas('branchStocks', fn ($stocks) => $stocks->where('branch_id', $branchId))
                ->when($this->stockFilter === 'out', fn ($variants) => $variants->whereDoesntHave('branchStocks', fn ($stocks) => $stocks->where('branch_id', $branchId)->where('stock', '>', 0)))
                ->when($this->stockFilter === 'available', fn ($variants) => $variants->whereHas('branchStocks', fn ($stocks) => $stocks->where('branch_id', $branchId)->where('stock', '>', 0)))
                ->orderBy('name')]);

        $event = DiscountEvent::activeForBranch($branch->id);
        $lines = [];
        foreach ($query->orderBy('name')->get() as $product) {
            foreach ($product->variants as $variant) {
                $pricing = ProductHelper::calculateCatalogPricingSummary($product, $variant, $branch->id, $event);
                $lines[] = $pricing['copy_text'];
            }
        }

        $this->dispatch('copy-catalog-list', text: implode("\n\n", $lines));
    }

    public function render()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $branch = Branch::findOrFail($branchId);

        $products = Product::query()
            ->where('is_active', true)
            ->whereHas('variants', function (Builder $query) use ($branchId) {
                $query->where('is_active', true)
                    ->whereHas('branchStocks', fn (Builder $bs) => $bs->where('branch_id', $branchId));
            })
            ->when($this->search !== '', function (Builder $query) use ($branchId) {
                $term = '%' . trim($this->search) . '%';
                $query->where(function (Builder $searchQuery) use ($term, $branchId) {
                    $searchQuery->where('name', 'like', $term)
                        ->orWhere('category', 'like', $term)
                        ->orWhere('brand', 'like', $term)
                        ->orWhereHas('variants', function (Builder $variantQuery) use ($term, $branchId) {
                            $variantQuery->where('is_active', true)
                                ->where(function (Builder $fields) use ($term, $branchId) {
                                    $fields->where('name', 'like', $term)
                                        ->orWhere('sku', 'like', $term)
                                        ->orWhere('barcode', 'like', $term)
                                        ->orWhereHas('branchStocks', fn (Builder $bs) => $bs
                                            ->where('branch_id', $branchId)
                                            ->where(fn (Builder $bf) => $bf
                                                ->where('branch_sku', 'like', $term)
                                                ->orWhere('branch_product_name', 'like', $term)));
                                });
                        });
                });
            })
            ->when($this->category !== '', fn (Builder $query) => $query->where('category', $this->category))
            ->when($this->stockFilter === 'out', fn (Builder $query) => $query->where(function (Builder $products) use ($branchId) {
                $products->where('type', 'service')
                    ->orWhereDoesntHave('variants', function (Builder $variants) use ($branchId) {
                        $variants->where('is_active', true)
                            ->whereHas('branchStocks', fn (Builder $stocks) => $stocks->where('branch_id', $branchId)->where('stock', '>', 0));
                    });
            }))
            ->when($this->stockFilter === 'available', fn (Builder $query) => $query->where(function (Builder $products) use ($branchId) {
                $products->where('type', 'service')
                    ->orWhereHas('variants', function (Builder $variants) use ($branchId) {
                        $variants->where('is_active', true)
                            ->whereHas('branchStocks', fn (Builder $stocks) => $stocks->where('branch_id', $branchId)->where('stock', '>', 0));
                    });
            }))
            ->with([
                'variants' => fn ($query) => $query->where('is_active', true)
                    ->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $branchId))
                    ->when($this->stockFilter === 'out', fn ($variants) => $variants->whereDoesntHave('branchStocks', fn ($stocks) => $stocks->where('branch_id', $branchId)->where('stock', '>', 0)))
                    ->when($this->stockFilter === 'available', fn ($variants) => $variants->whereHas('branchStocks', fn ($stocks) => $stocks->where('branch_id', $branchId)->where('stock', '>', 0)))
                    ->orderBy('name'),
                'variants.branchStocks' => fn ($query) => $query->where('branch_id', $branchId),
                'variants.branchPrices' => fn ($query) => $query->where('branch_id', $branchId),
                'variants.bundleItems.childVariant.branchStocks' => fn ($query) => $query->where('branch_id', $branchId),
            ])
            ->orderBy('name')
            ->paginate($this->perPage);

        $categories = Product::query()
            ->where('is_active', true)
            ->whereHas('variants.branchStocks', fn (Builder $bs) => $bs->where('branch_id', $branchId))
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $activeDiscountEvent = DiscountEvent::activeForBranch($branch->id);

        $variantPricing = [];
        foreach ($products as $product) {
            foreach ($product->variants as $variant) {
                $variantPricing[$variant->id] = ProductHelper::calculateCatalogPricingSummary(
                    $product,
                    $variant,
                    $branch->id,
                    $activeDiscountEvent
                );
            }
        }

        $otherBranchStocks = $this->loadOtherBranchStocks($products, $branch->id);

        return view('livewire.pos-catalog', [
            'products' => $products,
            'variantPricing' => $variantPricing,
            'activeDiscountEvent' => $activeDiscountEvent,
            'otherBranchStocks' => $otherBranchStocks,
            'categories' => $categories,
            'branch' => $branch,
            'selectedLogoUrl' => $branch->logo_path ? Storage::url($branch->logo_path) : null,
        ])->layout('layouts.pos', ['title' => 'Katalog Produk']);
    }

    /**
     * Load stock counts from other active branches for the same product variant or SKU in one query.
     *
     * @return array<int, array<int, array{branch_id: int, branch_name: string, stock: int}>>
     */
    protected function loadOtherBranchStocks(iterable $products, int $activeBranchId): array
    {
        $variantIds = [];
        $skuToVariantIds = [];
        $activeSkus = [];

        foreach ($products as $product) {
            if ($product->isService()) {
                continue;
            }

            foreach ($product->variants as $variant) {
                $vId = (int) $variant->id;
                $variantIds[] = $vId;

                $candidates = [];
                if (filled($variant->sku)) {
                    $candidates[] = strtoupper(trim((string) $variant->sku));
                }

                $activeBranchStock = $variant->branchStocks->firstWhere('branch_id', $activeBranchId);
                if ($activeBranchStock && filled($activeBranchStock->branch_sku)) {
                    $candidates[] = strtoupper(trim((string) $activeBranchStock->branch_sku));
                }

                foreach (array_unique(array_filter($candidates)) as $skuKey) {
                    $activeSkus[$skuKey] = $skuKey;
                    $skuToVariantIds[$skuKey][$vId] = true;
                }
            }
        }

        if (empty($variantIds)) {
            return [];
        }

        $skuList = array_values($activeSkus);

        $rows = ProductBranchStock::query()
            ->select([
                'product_branch_stocks.id as stock_row_id',
                'product_branch_stocks.product_variant_id',
                'product_branch_stocks.branch_id',
                'product_branch_stocks.branch_sku',
                'product_branch_stocks.stock',
                'branches.name as branch_name',
                'product_variants.sku as variant_sku',
            ])
            ->join('branches', 'branches.id', '=', 'product_branch_stocks.branch_id')
            ->join('product_variants', 'product_variants.id', '=', 'product_branch_stocks.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('branches.is_active', true)
            ->where('product_branch_stocks.branch_id', '!=', $activeBranchId)
            ->where('product_variants.is_active', true)
            ->where('products.is_active', true)
            ->where(function (Builder $query) use ($variantIds, $skuList): void {
                $query->whereIn('product_branch_stocks.product_variant_id', $variantIds);

                if (! empty($skuList)) {
                    $query->orWhereIn(DB::raw('UPPER(TRIM(product_variants.sku))'), $skuList)
                        ->orWhereIn(DB::raw('UPPER(TRIM(product_branch_stocks.branch_sku))'), $skuList);
                }
            })
            ->get();

        $variantIdSet = array_flip($variantIds);
        $seenRowIds = [];
        $grouped = [];

        foreach ($rows as $row) {
            $matchedVariantIds = [];

            $rowVariantId = (int) $row->product_variant_id;
            if (isset($variantIdSet[$rowVariantId])) {
                $matchedVariantIds[$rowVariantId] = true;
            }

            foreach ([$row->variant_sku, $row->branch_sku] as $rawSku) {
                $skuKey = strtoupper(trim((string) $rawSku));
                if ($skuKey !== '' && isset($skuToVariantIds[$skuKey])) {
                    foreach (array_keys($skuToVariantIds[$skuKey]) as $targetVariantId) {
                        $matchedVariantIds[$targetVariantId] = true;
                    }
                }
            }

            $stockRowId = (int) $row->stock_row_id;
            $branchId = (int) $row->branch_id;
            $branchName = (string) $row->branch_name;
            $stock = (int) $row->stock;

            foreach (array_keys($matchedVariantIds) as $targetVariantId) {
                if (isset($seenRowIds[$targetVariantId][$stockRowId])) {
                    continue;
                }
                $seenRowIds[$targetVariantId][$stockRowId] = true;

                if (! isset($grouped[$targetVariantId][$branchId])) {
                    $grouped[$targetVariantId][$branchId] = [
                        'branch_id' => $branchId,
                        'branch_name' => $branchName,
                        'stock' => 0,
                    ];
                }

                $grouped[$targetVariantId][$branchId]['stock'] += $stock;
            }
        }

        foreach ($grouped as $targetVariantId => $branches) {
            $list = array_values($branches);
            usort($list, fn (array $a, array $b) => strcasecmp($a['branch_name'], $b['branch_name']));
            $grouped[$targetVariantId] = $list;
        }

        return $grouped;
    }
}

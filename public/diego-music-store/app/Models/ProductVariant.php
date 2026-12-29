<?php

namespace App\Models;

use App\Helpers\PricingTierHelper;
use App\Helpers\ProductHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'sku',
        'barcode',
        'name',
        'barcode_name',
        'price',
        'discount_value',
        'discount_type',
        'tax_value',
        'tax_type',
        'cost_price',
        'hpp',
        'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'discount_value' => 'float',
        'tax_value' => 'float',
        'cost_price' => 'integer',
        'hpp' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (ProductVariant $variant): void {
            if (trim((string) ($variant->sku ?? '')) === '') {
                $variant->sku = ProductHelper::generateUniqueSku();
            }
        });

        static::saved(function (ProductVariant $variant): void {
            if (! empty($variant->sku)) {
                ProductHelper::syncSequenceForSku((string) $variant->sku);
            }
        });
    }

    /**
     * Get the parent product.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Resolve display name printed on barcode labels, falling back to full product/variant name.
     */
    public function getBarcodeDisplayName(): string
    {
        $short = trim((string) ($this->barcode_name ?? ''));
        if ($short !== '') {
            return $short;
        }

        return $this->displayNameWithVariant();
    }

    /**
     * Resolve effective SKU for a specific branch (prioritizing branch_sku override over global sku).
     */
    public function skuForBranch(?int $branchId): string
    {
        $branchStock = $this->branchStockRecord($branchId);
        if ($branchStock && filled($branchStock->branch_sku)) {
            return (string) $branchStock->branch_sku;
        }

        return (string) ($this->sku ?? '');
    }

    /**
     * Format product name with variant suffix when distinct and non-generic.
     */
    public function displayNameWithVariant(?string $overrideProductName = null): string
    {
        $productName = trim((string) ($overrideProductName ?: ($this->product?->name ?? '')));
        $variantName = trim((string) ($this->name ?? ''));

        if ($variantName === '' || strcasecmp($variantName, 'Default') === 0) {
            return $productName;
        }

        $suffix = "({$variantName})";
        if (str_ends_with(mb_strtolower($productName), mb_strtolower($suffix))) {
            return $productName;
        }

        return $productName !== '' ? "{$productName} {$suffix}" : $variantName;
    }

    /**
     * Get the pricing tier overrides.
     */
    public function tierPrices(): HasMany
    {
        return $this->hasMany(ProductTierPrice::class);
    }

    /**
     * Get the branch price overrides.
     */
    public function branchPrices(): HasMany
    {
        return $this->hasMany(ProductBranchPrice::class);
    }

    /**
     * Get the branch stock entries.
     */
    public function branchStocks(): HasMany
    {
        return $this->hasMany(ProductBranchStock::class);
    }

    public function fifoLayers(): HasMany
    {
        return $this->hasMany(InventoryFifoLayer::class);
    }

    /**
     * If this variant is a bundle, get its component definitions.
     */
    public function bundleItems(): HasMany
    {
        return $this->hasMany(ProductBundle::class, 'parent_variant_id');
    }

    /**
     * Get the child variants directly if this is a bundle.
     */
    public function childVariants(): BelongsToMany
    {
        return $this->belongsToMany(ProductVariant::class, 'product_bundles', 'parent_variant_id', 'child_variant_id')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    /**
     * Get stock for a specific branch.
     */
    public function stockForBranch(int $branchId): int
    {
        if ($this->product->isService()) {
            return 999999; // Unlimited indicator
        }

        if ($this->product->isBundle()) {
            $components = $this->bundleItems;
            if ($components->isEmpty()) {
                return 0;
            }

            $minStock = null;
            foreach ($components as $component) {
                $childVariant = $component->childVariant;
                if (!$childVariant) {
                    continue;
                }
                $childStock = $childVariant->stockForBranch($branchId);
                $possibleBundles = intval($childStock / $component->quantity);
                if ($minStock === null || $possibleBundles < $minStock) {
                    $minStock = $possibleBundles;
                }
            }

            return $minStock ?? 0;
        }

        // Physical product stock
        if ($this->relationLoaded('branchStocks')) {
            $branchStock = $this->branchStocks->firstWhere('branch_id', $branchId);
        } else {
            $branchStock = $this->branchStocks()->where('branch_id', $branchId)->first();
        }
        return $branchStock ? $branchStock->stock : 0;
    }

    /**
     * Get total stock across all active branches.
     */
    public function totalStock(): int
    {
        if ($this->product && $this->product->isService()) {
            return 999999;
        }

        if ($this->product && $this->product->isBundle()) {
            $branches = Branch::where('is_active', true)->get();
            $total = 0;
            foreach ($branches as $branch) {
                $total += $this->stockForBranch($branch->id);
            }
            return $total;
        }

        if ($this->relationLoaded('branchStocks')) {
            return (int) $this->branchStocks->sum('stock');
        }

        return (int) $this->branchStocks()->sum('stock');
    }

    /**
     * Get the branch price record for a specific branch (without N+1 if relation is eager-loaded).
     */
    public function branchPriceRecord(?int $branchId): ?ProductBranchPrice
    {
        if (! $branchId) {
            return null;
        }

        if ($this->relationLoaded('branchPrices')) {
            return $this->branchPrices->firstWhere('branch_id', $branchId);
        }

        return $this->branchPrices()->where('branch_id', $branchId)->first();
    }

    /**
     * Get the branch stock record for a specific branch (without N+1 if relation is eager-loaded).
     */
    public function branchStockRecord(?int $branchId): ?ProductBranchStock
    {
        if (! $branchId) {
            return null;
        }

        if ($this->relationLoaded('branchStocks')) {
            return $this->branchStocks->firstWhere('branch_id', $branchId);
        }

        return $this->branchStocks()->where('branch_id', $branchId)->first();
    }

    /**
     * Get price for a specific branch, falling back to base price.
     */
    public function priceForBranch(?int $branchId): int
    {
        $branchPrice = $this->branchPriceRecord($branchId);

        return $branchPrice ? (int) $branchPrice->price : (int) $this->price;
    }

    /**
     * Get cost price (Harga Beli Dasar) for a specific branch, falling back to variant cost_price.
     */
    public function costPriceForBranch(?int $branchId): int
    {
        $branchPrice = $this->branchPriceRecord($branchId);

        return $branchPrice ? (int) $branchPrice->cost_price : (int) $this->cost_price;
    }

    /**
     * Get HPP for a specific branch (prioritizing product_branch_prices -> product_branch_stocks -> product_variants).
     */
    public function hppForBranch(?int $branchId): int
    {
        $branchPrice = $this->branchPriceRecord($branchId);
        if ($branchPrice && (int) $branchPrice->hpp > 0) {
            return (int) $branchPrice->hpp;
        }

        $branchStock = $this->branchStockRecord($branchId);
        if ($branchStock && (int) $branchStock->hpp > 0) {
            return (int) $branchStock->hpp;
        }

        return $branchPrice ? (int) $branchPrice->hpp : (int) $this->hpp;
    }

    /**
     * Get FIFO total valuation for a branch (or all branches when null) using active FIFO layers,
     * falling back to branch stock * display HPP if no FIFO layers exist yet.
     */
    public function fifoValuationForBranch(?int $branchId): int
    {
        $layersQuery = $this->fifoLayers()->where('qty_remaining', '>', 0);
        if ($branchId !== null) {
            $layersQuery->where('branch_id', $branchId);
        }

        if ($layersQuery->exists()) {
            return (int) $layersQuery->selectRaw('COALESCE(SUM(qty_remaining * unit_cost), 0) as total_val')->value('total_val');
        }

        $qty = $branchId !== null ? $this->stockForBranch($branchId) : $this->totalStock();
        $hpp = $branchId !== null ? $this->hppForBranch($branchId) : (int) $this->hpp;

        return max(0, $qty) * max(0, $hpp);
    }

    /**
     * Get complete branch-scoped pricing attributes (price, cost_price, hpp, discount, tax, allow_manual_discount).
     *
     * @return array{price: int, cost_price: int, hpp: int, discount_value: float, discount_type: string, tax_value: float, tax_type: string, allow_manual_discount: bool}
     */
    public function getBranchPricing(?int $branchId): array
    {
        $branchPrice = $this->branchPriceRecord($branchId);

        return [
            'price' => $branchPrice ? (int) $branchPrice->price : (int) $this->price,
            'cost_price' => $branchPrice ? (int) $branchPrice->cost_price : (int) $this->cost_price,
            'hpp' => $this->hppForBranch($branchId),
            'discount_value' => $branchPrice ? (float) $branchPrice->discount_value : (float) $this->discount_value,
            'discount_type' => $branchPrice ? ($branchPrice->discount_type ?: 'fixed') : ($this->discount_type ?: 'fixed'),
            'tax_value' => $branchPrice ? (float) $branchPrice->tax_value : (float) $this->tax_value,
            'tax_type' => $branchPrice ? ($branchPrice->tax_type ?: 'percent') : ($this->tax_type ?: 'percent'),
            'allow_manual_discount' => $branchPrice ? (bool) ($branchPrice->allow_manual_discount ?? true) : true,
        ];
    }

    /**
     * Determine whether manual POS discount is enabled for this variant in the given branch.
     */
    public function allowsManualDiscountForBranch(?int $branchId): bool
    {
        $branchPrice = $this->branchPriceRecord($branchId);

        return $branchPrice ? (bool) ($branchPrice->allow_manual_discount ?? true) : true;
    }

    /**
     * Get effective price for a specific tier (applying tier pricing mode + branch base/HPP + overrides).
     */
    public function priceForTier(?int $pricingTierId, ?int $branchId = null): int
    {
        $basePrice = $branchId ? $this->priceForBranch($branchId) : (int) $this->price;

        if (! $pricingTierId) {
            return $basePrice;
        }

        $tier = $branchId
            ? PricingTier::resolveForBranch($pricingTierId, $branchId)
            : PricingTier::find($pricingTierId);

        $lookupTierId = $tier?->id ?? $pricingTierId;

        if ($this->relationLoaded('tierPrices')) {
            $tierPrice = $this->tierPrices->firstWhere('pricing_tier_id', $lookupTierId)
                ?? $this->tierPrices->firstWhere('pricing_tier_id', $pricingTierId);
        } else {
            $tierPrice = $this->tierPrices()->where('pricing_tier_id', $lookupTierId)->first()
                ?? ($lookupTierId !== $pricingTierId ? $this->tierPrices()->where('pricing_tier_id', $pricingTierId)->first() : null);
        }

        if (! $tier) {
            return $tierPrice ? (int) $tierPrice->price : $basePrice;
        }

        $hpp = $branchId ? $this->hppForBranch($branchId) : (int) $this->hpp;

        return PricingTierHelper::resolveEffectivePrice($tier, $basePrice, $hpp, $tierPrice);
    }

    /**
     * Build effective tier price map [pricing_tier_id => price] for all tiers in the target branch.
     *
     * @return array<int, int>
     */
    public function effectiveTierPricesMap(?int $branchId = null): array
    {
        $tiers = PricingTier::getCachedForBranch($branchId);
        if ($tiers->isEmpty()) {
            $tiers = PricingTier::query()->when($branchId, fn ($q) => $q->forBranch($branchId))->orderBy('id')->get();
        }

        $basePrice = $branchId ? $this->priceForBranch($branchId) : (int) $this->price;
        $hpp = $branchId ? $this->hppForBranch($branchId) : (int) $this->hpp;
        $tierPrices = $this->relationLoaded('tierPrices')
            ? $this->tierPrices->keyBy('pricing_tier_id')
            : $this->tierPrices()->get()->keyBy('pricing_tier_id');

        $map = [];
        foreach ($tiers as $tier) {
            $map[$tier->id] = PricingTierHelper::resolveEffectivePrice(
                $tier,
                $basePrice,
                $hpp,
                $tierPrices->get($tier->id)
            );
        }

        return $map;
    }

    /**
     * Build hydrated form state (nominal + manual-override flags) for EditProduct modal.
     *
     * @return array{tier_prices: array<int, int|null>, tier_price_overrides: array<int, bool>}
     */
    public function hydrateBranchTierFormState(?int $branchId = null): array
    {
        $tiers = PricingTier::forBranch($branchId)->orderBy('id')->get();
        $basePrice = $branchId ? $this->priceForBranch($branchId) : (int) $this->price;
        $hpp = $branchId ? $this->hppForBranch($branchId) : (int) $this->hpp;
        $tierPrices = $this->relationLoaded('tierPrices')
            ? $this->tierPrices->keyBy('pricing_tier_id')
            : $this->tierPrices()->get()->keyBy('pricing_tier_id');

        $prices = [];
        $overrides = [];

        foreach ($tiers as $tier) {
            $tierPrice = $tierPrices->get($tier->id);
            $prices[$tier->id] = PricingTierHelper::resolveFormPrice($tier, $basePrice, $hpp, $tierPrice);
            $overrides[$tier->id] = $tier->isBasePricePercentageMode()
                && (bool) ($tierPrice?->is_manual_override ?? false);
        }

        return [
            'tier_prices' => $prices,
            'tier_price_overrides' => $overrides,
        ];
    }
}

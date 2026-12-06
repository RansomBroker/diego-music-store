<?php

namespace App\Filament\Resources\Products\Tables;

use App\Actions\Product\DuplicateProduct;
use App\Actions\Product\UpdateProduct as UpdateProductAction;
use App\Helpers\BranchHelper;
use App\Helpers\FormatHelper;
use App\Helpers\PermissionHelper;
use App\Helpers\ProductHelper;
use App\Filament\Resources\StockMovements\StockMovementResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('product.image_path')
                    ->label('Foto')
                    ->circular(),

                TextColumn::make('product.name')
                    ->searchable()
                    ->sortable()
                    ->getStateUsing(function ($record) {
                        $parentName = $record->product?->name ?? '-';
                        if ($record->name) {
                            return $parentName . ' (' . $record->name . ')';
                        }
                        return $parentName;
                    })
                    ->label('Nama Produk'),

                TextColumn::make('product.type')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'physical' => 'Barang Fisik',
                        'bundle' => 'Produk Bundling',
                        'service' => 'Jasa / Layanan',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'physical' => 'info',
                        'bundle' => 'warning',
                        'service' => 'success',
                        default => 'gray',
                    })
                    ->label('Tipe'),

                TextColumn::make('product.category')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-')
                    ->label('Kategori'),

                TextColumn::make('total_stock')
                    ->getStateUsing(function ($record) {
                        if (auth()->check()) {
                            return $record->stockForBranch(\App\Helpers\BranchHelper::getActiveBranchId());
                        }

                        return $record->totalStock();
                    })
                    ->alignCenter()
                    ->label('Stok'),

                TextColumn::make('barcode')
                    ->getStateUsing(function ($record) {
                        $barcode = $record->barcode;
                        if (!$barcode) {
                            return '<span class="text-xs text-gray-500">-</span>';
                        }
                        $svg = \App\Helpers\BarcodeHelper::generateCode128Svg($barcode, 120, 30);
                        $base64 = base64_encode($svg);
                        return '<div style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 4px 0;">
                            <img src="data:image/svg+xml;base64,' . $base64 . '" style="width: 120px; height: 30px; display: block;" />
                            <div style="font-family: monospace; font-size: 10px; margin-top: 4px; font-weight: 600; line-height: 1;" class="text-gray-700 dark:text-gray-300">' . $barcode . '</div>
                        </div>';
                    })
                    ->html()
                    ->alignCenter()
                    ->label('Barcode'),

                TextColumn::make('product.unit.name')
                    ->label('Satuan')
                    ->toggleable(),

                TextColumn::make('sku')
                    ->getStateUsing(fn ($record) => $record->sku ?? '-')
                    ->label('SKU'),

                TextColumn::make('price')
                    ->getStateUsing(function ($record) {
                        $branchId = auth()->check() ? BranchHelper::getActiveBranchId() : null;

                        return FormatHelper::rupiah($record->priceForBranch($branchId));
                    })
                    ->label('Harga Jual Dasar'),

                ToggleColumn::make('is_active')
                    ->label('Aktif'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Dibuat Pada'),
            ])
            ->filters([
                SelectFilter::make('variant_display')
                    ->label('Tampilan Varian')
                    ->options([
                        'hide_parent' => 'Varian Child & Produk Tunggal',
                        'all'         => 'Semua Row (Termasuk Parent)',
                        'only_parent' => 'Hanya Parent Product',
                        'only_child'  => 'Hanya Varian Child',
                    ])
                    ->default('hide_parent')
                    ->selectablePlaceholder(false)
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? 'hide_parent';

                        return match ($value) {
                            'hide_parent' => $query->where(function (Builder $q) {
                                $q->where(function (Builder $sub) {
                                    $sub->whereNotNull('name')
                                        ->where('name', '!=', '');
                                })->orWhereHas('product', function (Builder $pq) {
                                    $pq->has('variants', '=', 1);
                                });
                            }),
                            'only_parent' => $query->where(function (Builder $q) {
                                $q->where(function (Builder $sub) {
                                    $sub->whereNull('name')->orWhere('name', '');
                                })->whereHas('product', function (Builder $pq) {
                                    $pq->has('variants', '>', 1);
                                });
                            }),
                            'only_child' => $query->whereNotNull('name')->where('name', '!=', ''),
                            'all' => $query,
                            default => $query,
                        };
                    }),

                SelectFilter::make('product_id')
                    ->label('Pilih Produk')
                    ->placeholder('Semua Produk')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('type')
                    ->label('Tipe Produk')
                    ->placeholder('Semua Tipe')
                    ->options([
                        'physical' => 'Barang Fisik',
                        'bundle'   => 'Produk Bundling',
                        'service'  => 'Jasa / Layanan',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['value'] ?? null, function (Builder $q, string $value) {
                            $q->whereHas('product', fn (Builder $pq) => $pq->where('type', $value));
                        });
                    }),

                SelectFilter::make('category')
                    ->label('Kategori Produk')
                    ->placeholder('Semua Kategori')
                    ->options(fn () => \App\Models\Product::whereNotNull('category')
                        ->where('category', '!=', '')
                        ->distinct()
                        ->pluck('category', 'category')
                        ->toArray()
                    )
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['value'] ?? null, function (Builder $q, string $value) {
                            $q->whereHas('product', fn (Builder $pq) => $pq->where('category', $value));
                        });
                    }),

                SelectFilter::make('brand')
                    ->label('Merk / Brand')
                    ->placeholder('Semua Merk')
                    ->options(fn () => \App\Models\Product::whereNotNull('brand')
                        ->where('brand', '!=', '')
                        ->distinct()
                        ->pluck('brand', 'brand')
                        ->toArray()
                    )
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['value'] ?? null, function (Builder $q, string $value) {
                            $q->whereHas('product', fn (Builder $pq) => $pq->where('brand', $value));
                        });
                    }),

                SelectFilter::make('supplier_id')
                    ->label('Supplier')
                    ->placeholder('Semua Supplier')
                    ->options(fn () => \App\Models\Supplier::orderBy('name')->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->preload()
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['value'] ?? null, function (Builder $q, string $value) {
                            $q->whereHas('product', fn (Builder $pq) => $pq->where('supplier_id', $value));
                        });
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns([
                'default' => 1,
                'sm'      => 2,
                'md'      => 3,
                'lg'      => 6,
            ])
            ->deferFilters(false)
            ->hiddenFilterIndicators()
            ->actions([
                EditAction::make()
                    ->modalWidth('8xl')
                    ->mutateRecordDataUsing(function (Model $record, array $data): array {
                        // $record is the ProductVariant
                        $product = $record->product;
                        if (!$product) {
                            return $data;
                        }
                        
                        $variantsCount = $product->variants()->count();
                        $firstVariant = $product->variants()->first();

                        $data['name'] = $product->name;
                        $data['type'] = $product->type;
                        $data['unit_id'] = $product->unit_id;
                        $data['category'] = $product->category;
                        $data['brand'] = $product->brand;
                        $data['supplier_id'] = $product->supplier_id;
                        $data['description'] = $product->description;
                        $data['image_path'] = $product->image_path;
                        $data['is_active'] = $product->is_active;
                        $data['minimum_stock'] = $product->minimum_stock;

                        $activeBranchId = auth()->check() ? BranchHelper::getActiveBranchId() : null;
                        $branchTierIds = \App\Models\PricingTier::forBranch($activeBranchId)->pluck('id')->all();

                        if ($product->isPhysical() && $variantsCount > 1) {
                            $data['has_variants'] = true;
                            $data['variants'] = [];

                            foreach ($product->variants as $variant) {
                                $branchPricing = $variant->getBranchPricing($activeBranchId);
                                $data['variants'][] = [
                                    'id' => $variant->id,
                                    'name' => $variant->name,
                                    'sku' => $variant->sku,
                                    'barcode' => $variant->barcode,
                                    'price' => $branchPricing['price'],
                                    'discount_value' => $branchPricing['discount_value'],
                                    'discount_type' => $branchPricing['discount_type'],
                                    'tax_value' => $branchPricing['tax_value'],
                                    'tax_type' => $branchPricing['tax_type'],
                                    'cost_price' => $branchPricing['cost_price'],
                                    'hpp' => $branchPricing['hpp'],
                                    'tier_prices' => $variant->tierPrices()
                                        ->when($branchTierIds !== [], fn ($q) => $q->whereIn('pricing_tier_id', $branchTierIds))
                                        ->pluck('price', 'pricing_tier_id')
                                        ->toArray(),
                                ];
                            }
                        } else {
                            $data['has_variants'] = false;
                            if ($firstVariant) {
                                $branchPricing = $firstVariant->getBranchPricing($activeBranchId);
                                $data['sku'] = $firstVariant->sku;
                                $data['barcode'] = $firstVariant->barcode;
                                $data['price'] = $branchPricing['price'];
                                $data['discount_value'] = $branchPricing['discount_value'];
                                $data['discount_type'] = $branchPricing['discount_type'];
                                $data['tax_value'] = $branchPricing['tax_value'];
                                $data['tax_type'] = $branchPricing['tax_type'];
                                $data['cost_price'] = $branchPricing['cost_price'];
                                $data['hpp'] = $branchPricing['hpp'];

                                $data['tier_prices'] = $firstVariant->tierPrices()
                                    ->when($branchTierIds !== [], fn ($q) => $q->whereIn('pricing_tier_id', $branchTierIds))
                                    ->pluck('price', 'pricing_tier_id')
                                    ->toArray();

                                if ($product->isBundle()) {
                                    $data['bundle_items'] = [];
                                    foreach ($firstVariant->bundleItems as $item) {
                                        $data['bundle_items'][] = [
                                            'child_variant_id' => $item->child_variant_id,
                                            'quantity' => $item->quantity,
                                        ];
                                    }
                                }
                            }
                        }

                        return $data;
                    })
                    ->using(function (Model $record, array $data): Model {
                        // $record is the ProductVariant
                        if ($record->product) {
                            $activeBranchId = auth()->check() ? BranchHelper::getActiveBranchId() : null;
                            app(UpdateProductAction::class)->execute($record->product, $data, $activeBranchId);
                        }
                        return $record;
                    }),
                Action::make('copy_product')
                    ->label('Copy Produk')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('warning')
                    ->visible(fn () => PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.products.create'))
                    ->requiresConfirmation()
                    ->modalHeading('Copy Produk')
                    ->modalDescription('Apakah Anda yakin ingin menyalin produk ini? Semua varian dan harga tingkatan akan disalin dengan SKU dan Barcode baru.')
                    ->action(function ($record) {
                        abort_unless(PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.products.create'), 403);
                        if ($record->product) {
                            $duplicateAction = app(DuplicateProduct::class);
                            $newProduct = $duplicateAction->execute($record->product, BranchHelper::getActiveBranchId());

                            Notification::make()
                                ->title('Produk Berhasil Disalin')
                                ->body('Produk baru: ' . $newProduct->name)
                                ->success()
                                ->send();
                        }
                    }),
                Action::make('kartu_stok')
                    ->label('Kartu Stok')
                    ->icon('heroicon-o-queue-list')
                    ->color('info')
                    ->modalWidth('7xl')
                    ->modalHeading('Kartu Riwayat Pergerakan Stok')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn ($record) => view('backoffice.products.stock-card-modal', array_merge(
                        ['product' => $record->product],
                        ProductHelper::getStockCardData($record->product)
                    ))),
                DeleteAction::make()
                    ->using(function (Model $record) {
                        try {
                            $record->delete();
                        } catch (\Illuminate\Database\QueryException $e) {
                            if ($e->getCode() == '23000') {
                                $record->update(['is_active' => false]);
                                \Filament\Notifications\Notification::make()
                                    ->title('Variant Dinonaktifkan')
                                    ->body('Varian tidak dapat dihapus karena memiliki transaksi terkait. Status diubah menjadi tidak aktif.')
                                    ->warning()
                                    ->send();
                            } else {
                                throw $e;
                            }
                        }
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->recordClasses(function ($record) {
                /** @var \App\Models\ProductVariant $record */
                $product = $record->product;
                if (!$product) {
                    return null;
                }

                if ($product->isService()) {
                    return '[&>td]:!bg-emerald-500/10 dark:[&>td]:!bg-emerald-950/20'; // Jasa is always green
                }

                $stock = $record->totalStock();
                $min = $product->minimum_stock ?? 0;

                if ($stock <= 0) {
                    return '[&>td]:!bg-rose-500/15 dark:[&>td]:!bg-rose-950/30'; // Habis (Red)
                }

                if ($stock <= $min) {
                    return '[&>td]:!bg-amber-500/15 dark:[&>td]:!bg-amber-950/30'; // Menipis (Yellow)
                }

                return '[&>td]:!bg-emerald-500/5 dark:[&>td]:!bg-emerald-950/10'; // Banyak (Green)
            });
    }
}

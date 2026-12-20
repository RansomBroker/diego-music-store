<?php

namespace App\Filament\Resources\PurchaseTransactions\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Hidden;
use Filament\Schemas\Components\Group;
use App\Models\PurchaseOrder;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Helpers\AccountHelper;
use App\Helpers\FormatHelper;
use App\Helpers\BranchHelper;
use App\Helpers\PurchasePriceChangeHelper;
use Filament\Forms\Get;

class PurchaseTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Utama Transaksi')
                    ->compact()
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2, 'md' => 3, 'lg' => 6])
                            ->schema([
                                TextInput::make('transaction_no')
                                    ->label('No. Transaksi')
                                    ->placeholder('AUTO-GENERATED')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->visible(fn ($record) => $record !== null),

                                DatePicker::make('transaction_date')
                                    ->label('Tanggal Transaksi')
                                    ->default(now())
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, $set, $get) {
                                        $tempo = $get('tempo_days');
                                        if ($tempo !== null && $state) {
                                            $set('due_date', \Carbon\Carbon::parse($state)->addDays(intval($tempo))->format('Y-m-d'));
                                        }
                                    }),

                                Select::make('po_id')
                                    ->label('Rujukan Purchase Order (PO)')
                                    ->options(fn ($get) =>
                                        PurchaseOrder::where('branch_id', (int) ($get('branch_id') ?: BranchHelper::getActiveBranchId()))
                                            ->whereIn('status', ['approved', 'closed'])
                                            ->get()
                                            ->pluck('po_number', 'id')
                                    )
                                    ->searchable()
                                    ->placeholder('Pilih PO jika ada')
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, $set, $get) {
                                        if ($state) {
                                            $po = PurchaseOrder::with('items.productVariant.product')->find($state);
                                            if ($po) {
                                                $set('supplier_id', $po->supplier_id);
                                                $set('branch_id', $po->branch_id);
                                                $set('enable_tax', $po->enable_tax);
                                                $set('tax_rate', $po->tax_rate);
                                                $set('discount_type', $po->discount_type);
                                                $set('discount_value', $po->discount_value);
                                                $set('item_discount_type', $po->item_discount_type);
                                                $set('shipping_borne_by', $po->shipping_borne_by);
                                                $set('shipping_vendor_id', $po->shipping_vendor_id);
                                                $set('shipping_carrier_name', $po->shipping_carrier_name);
                                                $set('shipping_receipt_no', $po->shipping_receipt_no);
                                                $set('shipping_payment_account_id', $po->shipping_payment_account_id);
                                                $set('shipping_cost', $po->other_cost);
                                                
                                                // Auto-populate purchase type, tempo, and due date
                                                $poTerm = $po->payment_term;
                                                if ($poTerm && preg_match('/(\d+)\s*Hari/i', $poTerm, $matches)) {
                                                    $days = intval($matches[1]);
                                                    $set('purchase_type', 'Kredit');
                                                    $set('payment_account_id', null);
                                                    $set('tempo_days', $days);
                                                    $txDate = $get('transaction_date') ?? now()->format('Y-m-d');
                                                    $set('due_date', \Carbon\Carbon::parse($txDate)->addDays($days)->format('Y-m-d'));
                                                } else {
                                                    $set('purchase_type', 'Tunai');
                                                    $set('tempo_days', null);
                                                    $set('due_date', null);
                                                }

                                                $items = [];
                                                foreach ($po->items as $item) {
                                                    $unit = $item->unit ?? $item->productVariant?->product?->unit;
                                                    $factor = $unit?->conversion_factor ?? 1;
                                                    $masterCostPrice = (int) ($item->productVariant?->costPriceForBranch((int) $po->branch_id) ?? 0);
                                                    $poBuyPrice = (int) ($item->price ?? 0);
                                                    $priceChangedFromMaster = $poBuyPrice > 0 && $poBuyPrice !== $masterCostPrice;
                                                    $items[] = [
                                                        'product_variant_id' => $item->product_variant_id,
                                                        'qty_po' => $item->quantity,
                                                        'qty_received' => $item->quantity, // default to full PO qty
                                                        'qty_bonus' => 0,
                                                        'qty_base' => intval(round($item->quantity * $factor)),
                                                        'unit_id' => $item->unit_id ?? $item->productVariant?->product?->unit_id,
                                                        'price' => $item->price,
                                                        'selling_price' => $item->productVariant?->priceForBranch((int) $po->branch_id) ?? 0,
                                                        'update_cost_price' => $priceChangedFromMaster,
                                                        'pending_tier_prices' => [],
                                                        'discount_value' => $item->discount_value,
                                                        'tax_rate' => $item->tax_rate,
                                                    ];
                                                }
                                                $set('items', $items);
                                                $set('down_payment_amount', $po->getRemainingDpAmount());
                                            }
                                        } else {
                                            $set('down_payment_amount', 0);
                                        }
                                    }),

                                TextInput::make('down_payment_amount')
                                    ->label('Uang Muka (DP) Terbayar')
                                    ->rupiah()
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated()
                                    ->helperText(fn ($get) => FormatHelper::parseRupiah($get('down_payment_amount')) > 0 ? 'DP yang telah dibayar otomatis memotong sisa hutang faktur.' : null)
                                    ->visible(fn ($get) => FormatHelper::parseRupiah($get('down_payment_amount')) > 0 || !empty($get('po_id'))),

                                Select::make('supplier_id')
                                    ->label('Supplier')
                                    ->relationship('supplier', 'name')
                                    ->required()
                                    ->searchable()
                                    ->preload(),

                                Select::make('branch_id')
                                    ->label('Cabang Pembelian')
                                    ->options(fn () => BranchHelper::getAllowedBranchesQuery()->orderBy('name')->pluck('name', 'id'))
                                    ->default(fn () => BranchHelper::getActiveBranchId())
                                    ->live()
                                    ->afterStateUpdated(fn ($set) => $set('payment_account_id', null))
                                    ->required()
                                    ->searchable()
                                    ->preload(),

                                Select::make('warehouse_id')
                                    ->label('Gudang Penerima')
                                    ->options(fn () => BranchHelper::getAllowedBranchesQuery()->orderBy('name')->pluck('name', 'id'))
                                    ->default(fn () => BranchHelper::getActiveBranchId())
                                    ->required()
                                    ->searchable()
                                    ->preload(),

                                Select::make('purchase_type')
                                    ->label('Jenis Pembelian')
                                    ->options([
                                        'Tunai' => 'Tunai (Cash)',
                                        'Kredit' => 'Kredit (Tempo)',
                                        'Konsinyasi' => 'Konsinyasi (Tanpa Jatuh Tempo)',
                                    ])
                                    ->default('Tunai')
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, $set) {
                                        if ($state !== 'Kredit') {
                                            $set('tempo_days', null);
                                            $set('due_date', null);
                                        }
                                        if ($state !== \App\Models\PurchaseTransaction::TYPE_TUNAI) {
                                            $set('payment_account_id', null);
                                        }
                                    }),

                                Select::make('payment_account_id')
                                    ->label('Akun Pembayaran (Kas / Bank)')
                                    ->placeholder('Pilih Akun Kas / Bank')
                                    ->options(function ($get): array {
                                        $branchId = $get('branch_id') ? (int) $get('branch_id') : BranchHelper::getActiveBranchId();

                                        return AccountHelper::cashAndBankQuery($branchId)
                                            ->get()
                                            ->mapWithKeys(fn (\App\Models\Account $acc) => [
                                                $acc->id => "[{$acc->code}] {$acc->name}",
                                            ])
                                            ->toArray();
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->visible(fn ($get): bool => ($get('purchase_type') ?? \App\Models\PurchaseTransaction::TYPE_TUNAI) === \App\Models\PurchaseTransaction::TYPE_TUNAI)
                                    ->required(fn ($get): bool => ($get('purchase_type') ?? \App\Models\PurchaseTransaction::TYPE_TUNAI) === \App\Models\PurchaseTransaction::TYPE_TUNAI)
                                    ->rule(fn ($get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get): void {
                                        if (empty($value) || ($get('purchase_type') ?? \App\Models\PurchaseTransaction::TYPE_TUNAI) !== \App\Models\PurchaseTransaction::TYPE_TUNAI) {
                                            return;
                                        }
                                        $branchId = $get('branch_id') ? (int) $get('branch_id') : BranchHelper::getActiveBranchId();
                                        $valid = AccountHelper::cashAndBankQuery($branchId)->where('id', (int) $value)->exists();
                                        if (! $valid) {
                                            $fail('Akun Kas/Bank pembayaran tidak valid untuk cabang yang dipilih.');
                                        }
                                    }),

                                TextInput::make('invoice_number')
                                    ->label('No. Invoice Supplier'),

                                TextInput::make('delivery_note_number')
                                    ->label('No. Surat Jalan'),

                                TextInput::make('tax_invoice_no')
                                    ->label('No. Faktur Pajak'),

                                DatePicker::make('invoice_date')
                                    ->label('Tanggal Invoice'),

                                TextInput::make('tempo_days')
                                    ->label('Durasi Jatuh Tempo')
                                    ->numeric()
                                    ->suffix('Hari')
                                    ->visible(fn ($get) => $get('purchase_type') === 'Kredit')
                                    ->required(fn ($get) => $get('purchase_type') === 'Kredit')
                                    ->reactive()
                                    ->dehydrated(false)
                                    ->afterStateHydrated(function ($component, $state, $get, $set) {
                                        $due = $get('due_date');
                                        $tx = $get('transaction_date');
                                        if ($due && $tx) {
                                            $diff = \Carbon\Carbon::parse($tx)->diffInDays(\Carbon\Carbon::parse($due), false);
                                            $set('tempo_days', $diff > 0 ? $diff : 0);
                                        }
                                    })
                                    ->afterStateUpdated(function ($state, $set, $get) {
                                        $txDate = $get('transaction_date');
                                        if ($txDate && $state !== null) {
                                            $set('due_date', \Carbon\Carbon::parse($txDate)->addDays(intval($state))->format('Y-m-d'));
                                        }
                                    }),

                                DatePicker::make('due_date')
                                    ->label('Tanggal Jatuh Tempo')
                                    ->visible(fn ($get) => $get('purchase_type') === 'Kredit')
                                    ->required(fn ($get) => $get('purchase_type') === 'Kredit')
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, $set, $get) {
                                        $txDate = $get('transaction_date');
                                        if ($txDate && $state) {
                                            $diff = \Carbon\Carbon::parse($txDate)->diffInDays(\Carbon\Carbon::parse($state), false);
                                            $set('tempo_days', $diff > 0 ? $diff : 0);
                                        }
                                    }),

                                Select::make('status')
                                    ->label('Status')
                                    ->options([
                                        'draft' => 'Draft',
                                        'posted' => 'Posted',
                                        'cancelled' => 'Cancelled',
                                    ])
                                    ->default('draft')
                                    ->disabled()
                                    ->dehydrated(),

                                Toggle::make('enable_tax')
                                    ->label('Aktifkan Pajak')
                                    ->inline(false)
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $set, $get) {
                                        if (!$state) {
                                            $set('discount', 0);
                                            $set('other_cost', 0);
                                            $set('pph_amount', 0);
                                            
                                            // Reset tax_rate on all items in repeater
                                            $items = $get('items') ?? [];
                                            foreach ($items as $key => $item) {
                                                $set("items.{$key}.tax_rate", 0);
                                            }
                                        }
                                    }),

                                Select::make('item_discount_type')
                                    ->label('Tipe Diskon Item')
                                    ->options([
                                        'fixed' => 'Nominal (Rp)',
                                        'percent' => 'Persentase (%)',
                                    ])
                                    ->default('fixed')
                                    ->selectablePlaceholder(false)
                                    ->live(),
                            ]),
                    ]),

                Section::make('Daftar Barang Transaksi')
                    ->compact()
                    ->contained(false)
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'min-w-0'])
                    ->schema([
                        Group::make([
                            Placeholder::make('items_headers')
                                ->hiddenLabel()
                                ->content(fn () => view('backoffice.purchase-transactions.items-table-header'))
                                ->extraAttributes([
                                    'style' => 'min-width: 1145px;'
                                ]),

                            Repeater::make('items')
                                ->hiddenLabel()
                                ->reorderable(false)
                                ->schema([
                                    Group::make([
                                        Select::make('product_variant_id')
                                            ->hiddenLabel()
                                            ->placeholder('Pilih Produk / Varian')
                                            ->required()
                                            ->searchable()
                                            ->getSearchResultsUsing(function (string $search, $get): array {
                                                $branchId = (int) ($get('../../branch_id') ?: BranchHelper::getActiveBranchId());

                                                return ProductVariant::query()
                                                    ->join('products', 'products.id', '=', 'product_variants.product_id')
                                                    ->join('product_branch_stocks as pbs', function ($join) use ($branchId) {
                                                        $join->on('pbs.product_variant_id', '=', 'product_variants.id')
                                                            ->where('pbs.branch_id', '=', $branchId);
                                                    })
                                                    ->where(function ($q) use ($search) {
                                                        $q->where('products.name', 'like', "%{$search}%")
                                                            ->orWhere('pbs.branch_product_name', 'like', "%{$search}%")
                                                            ->orWhere('product_variants.name', 'like', "%{$search}%")
                                                            ->orWhere('product_variants.sku', 'like', "%{$search}%")
                                                            ->orWhere('pbs.branch_sku', 'like', "%{$search}%");
                                                    })
                                                    ->select(
                                                        'product_variants.id',
                                                        'products.name as product_name',
                                                        'product_variants.name as variant_name',
                                                        'product_variants.sku',
                                                        'pbs.branch_sku',
                                                        'pbs.branch_product_name'
                                                    )
                                                    ->limit(50)
                                                    ->get()
                                                    ->mapWithKeys(function ($v) {
                                                        $sku = filled($v->branch_sku) ? $v->branch_sku : $v->sku;
                                                        $pName = filled($v->branch_product_name) ? $v->branch_product_name : $v->product_name;

                                                        return [
                                                            $v->id => "[{$sku}] {$pName}" . ($v->variant_name ? " - {$v->variant_name}" : ''),
                                                        ];
                                                    })
                                                    ->toArray();
                                            })
                                            ->getOptionLabelUsing(function ($value, $get): ?string {
                                                $v = ProductVariant::with('product')->find($value);
                                                if (! $v) {
                                                    return null;
                                                }
                                                $branchId = (int) ($get('../../branch_id') ?: BranchHelper::getActiveBranchId());
                                                $bs = \App\Models\ProductBranchStock::where('product_variant_id', $v->id)
                                                    ->where('branch_id', $branchId)
                                                    ->first();
                                                $sku = filled($bs?->branch_sku) ? $bs->branch_sku : $v->sku;
                                                $pName = filled($bs?->branch_product_name) ? $bs->branch_product_name : ($v->product?->name ?? '');

                                                return "[{$sku}] {$pName}" . ($v->name ? " - {$v->name}" : '');
                                            })
                                            ->options(function ($get): array {
                                                $branchId = (int) ($get('../../branch_id') ?: BranchHelper::getActiveBranchId());

                                                return ProductVariant::query()
                                                    ->join('products', 'products.id', '=', 'product_variants.product_id')
                                                    ->join('product_branch_stocks as pbs', function ($join) use ($branchId) {
                                                        $join->on('pbs.product_variant_id', '=', 'product_variants.id')
                                                            ->where('pbs.branch_id', '=', $branchId);
                                                    })
                                                    ->select(
                                                        'product_variants.id',
                                                        'products.name as product_name',
                                                        'product_variants.name as variant_name',
                                                        'product_variants.sku',
                                                        'pbs.branch_sku',
                                                        'pbs.branch_product_name'
                                                    )
                                                    ->limit(50)
                                                    ->get()
                                                    ->mapWithKeys(function ($v) {
                                                        $sku = filled($v->branch_sku) ? $v->branch_sku : $v->sku;
                                                        $pName = filled($v->branch_product_name) ? $v->branch_product_name : $v->product_name;

                                                        return [
                                                            $v->id => "[{$sku}] {$pName}" . ($v->variant_name ? " - {$v->variant_name}" : ''),
                                                        ];
                                                    })
                                                    ->toArray();
                                            })
                                            ->live()
                                            ->afterStateUpdated(function ($state, callable $set, $get) {
                                                $set('pending_tier_prices', []);
                                                if ($state) {
                                                    $variant = ProductVariant::find($state);
                                                    if ($variant) {
                                                        $branchId = (int) ($get('../../branch_id') ?: BranchHelper::getActiveBranchId());
                                                        $set('price', $variant->costPriceForBranch($branchId));
                                                        $set('selling_price', $variant->priceForBranch($branchId));
                                                        $unitId = $variant->product?->unit_id;
                                                        $set('unit_id', $unitId);

                                                        $qty = floatval($get('qty_received') ?? 0) + floatval($get('qty_bonus') ?? 0);
                                                        if ($unitId) {
                                                            $unit = Unit::find($unitId);
                                                            if ($unit) {
                                                                $factor = $unit->conversion_factor ?? 1;
                                                                $set('qty_base', round($qty * $factor, 2));
                                                            }
                                                        }
                                                    }
                                                }
                                            }),

                                        Select::make('unit_id')
                                            ->hiddenLabel()
                                            ->placeholder('Satuan')
                                            ->required()
                                            ->options(fn ($get): array => \App\Helpers\UnitHelper::getOptionsForVariant(
                                                $get('product_variant_id') ? (int) $get('product_variant_id') : null,
                                                $get('unit_id') ? (int) $get('unit_id') : null,
                                            ))
                                            ->getOptionLabelUsing(fn ($value): ?string => $value ? \App\Helpers\UnitHelper::formatLabel(Unit::find($value)) : null)
                                            ->live()
                                            ->afterStateUpdated(function ($state, $get, $set) {
                                                $qty = floatval($get('qty_received') ?? 0) + floatval($get('qty_bonus') ?? 0);
                                                $set('qty_base', \App\Helpers\UnitHelper::calculateQtyBase($qty, $state ? (int) $state : null));
                                            })
                                            ->dehydrated(),

                                        TextInput::make('qty_po')
                                            ->hiddenLabel()
                                            ->placeholder('Qty PO')
                                            ->numeric()
                                            ->disabled()
                                            ->dehydrated(),

                                        TextInput::make('qty_received')
                                            ->hiddenLabel()
                                            ->placeholder('Qty Terima')
                                            ->numeric()
                                            ->required()
                                            ->default(1)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function ($state, $get, $set) {
                                                $unitId = $get('unit_id');
                                                if ($state && $unitId) {
                                                    $unit = Unit::find($unitId);
                                                    if ($unit) {
                                                        $factor = $unit->conversion_factor ?? 1;
                                                        $calculatedBase = intval(round((intval($state ?? 0) + intval($get('qty_bonus') ?? 0)) * $factor));
                                                        if (intval($get('qty_base')) !== $calculatedBase) {
                                                            $set('qty_base', $calculatedBase);
                                                        }
                                                    }
                                                }
                                            }),

                                         TextInput::make('qty_bonus')
                                             ->hiddenLabel()
                                             ->placeholder('Qty Bonus')
                                             ->numeric()
                                             ->default(0)
                                             ->live(onBlur: true)
                                             ->afterStateUpdated(function ($state, $get, $set) {
                                                 $unitId = $get('unit_id');
                                                 if ($unitId) {
                                                     $unit = Unit::find($unitId);
                                                     if ($unit) {
                                                         $factor = $unit->conversion_factor ?? 1;
                                                         $totalQty = intval($get('qty_received') ?? 0) + intval($state ?? 0);
                                                         $calculatedBase = intval(round($totalQty * $factor));
                                                         if (intval($get('qty_base')) !== $calculatedBase) {
                                                             $set('qty_base', $calculatedBase);
                                                         }
                                                     }
                                                 }
                                             }),

                                        TextInput::make('qty_base')
                                            ->hiddenLabel()
                                            ->placeholder('Qty Terkecil')
                                            ->numeric()
                                            ->live(onBlur: true)
                                            ->suffix(function ($get) {
                                                $unitId = $get('unit_id');
                                                if ($unitId) {
                                                    $unit = Unit::find($unitId);
                                                    return $unit?->baseUnit?->code ?: $unit?->code;
                                                }
                                                return null;
                                            })
                                            ->afterStateUpdated(function ($state, $get, $set) {
                                                $unitId = $get('unit_id');
                                                if ($state && $unitId) {
                                                    $unit = Unit::find($unitId);
                                                    if ($unit) {
                                                        $factor = $unit->conversion_factor ?? 1;
                                                        $calculatedQty = intval(ceil($state / $factor));
                                                        if (intval($get('qty_received')) !== $calculatedQty) {
                                                            $set('qty_received', $calculatedQty);
                                                        }
                                                    }
                                                }
                                            })
                                            ->afterStateHydrated(function ($set, $get) {
                                                $qty = floatval($get('qty_received') ?? 0) + floatval($get('qty_bonus') ?? 0);
                                                $unitId = $get('unit_id');
                                                if ($qty > 0 && $unitId) {
                                                    $unit = Unit::find($unitId);
                                                    if ($unit) {
                                                        $factor = $unit->conversion_factor ?? 1;
                                                        $set('qty_base', intval(round($qty * $factor)));
                                                    }
                                                }
                                            }),

                                        TextInput::make('price')
                                            ->hiddenLabel()
                                            ->placeholder('Harga Beli')
                                            ->rupiah()
                                            ->required()
                                            ->live(onBlur: true),

                                        TextInput::make('selling_price')
                                            ->hiddenLabel()
                                            ->placeholder('Harga Jual Dasar')
                                            ->rupiah()
                                            ->default(0)
                                            ->live(onBlur: true)
                                            ->suffixAction(
                                                \Filament\Actions\Action::make('view_pricing_tiers')
                                                    ->icon('heroicon-m-information-circle')
                                                    ->color('info')
                                                    ->tooltip('Lihat & Update Harga Pricing Tiers')
                                                    ->modalHeading('Detail Perbandingan & Update Pricing Tiers')
                                                    ->modalWidth('5xl')
                                                    ->overlayParentActions()
                                                    ->modalSubmitActionLabel('Simpan Harga Tier')
                                                    ->modalCancelActionLabel('Tutup')
                                                    ->modalSubmitAction(fn ($get) => empty($get('product_variant_id')) ? false : null)
                                                    ->modalContent(fn ($get) => view('backoffice.purchase-transactions.pricing-tiers-comparison', [
                                                        'variantId' => $get('product_variant_id'),
                                                        'newPrice' => (int) round(FormatHelper::parseRupiah($get('price'))),
                                                        'sellingPrice' => (int) round(FormatHelper::parseRupiah($get('selling_price'))),
                                                        'branchId' => (int) ($get('../../branch_id') ?: BranchHelper::getActiveBranchId()),
                                                    ]))
                                                    ->fillForm(function ($get): array {
                                                        $variantId = $get('product_variant_id');
                                                        if (empty($variantId)) {
                                                            return ['tier_prices' => []];
                                                        }

                                                        $variant = ProductVariant::find($variantId);
                                                        if (! $variant) {
                                                            return ['tier_prices' => []];
                                                        }

                                                        $branchId = (int) ($get('../../branch_id') ?: BranchHelper::getActiveBranchId());
                                                        $newBuyPrice = (int) round(FormatHelper::parseRupiah($get('price')));
                                                        $tiers = \App\Models\PricingTier::query()
                                                            ->forBranch($branchId)
                                                            ->where('censor_prices', false)
                                                            ->orderBy('id')
                                                            ->get();

                                                        $pendingByTierId = collect($get('pending_tier_prices') ?? [])
                                                            ->filter(fn ($row) => is_array($row) && isset($row['pricing_tier_id']))
                                                            ->keyBy(fn ($row) => (int) $row['pricing_tier_id']);

                                                        $rows = [];
                                                        foreach ($tiers as $tier) {
                                                            $currentTierPrice = (int) $variant->priceForTier($tier->id, $branchId);
                                                            $suggestedPrice = ($tier->isFollowHppMode() && $newBuyPrice > 0)
                                                                ? $newBuyPrice
                                                                : $currentTierPrice;

                                                            if ($pendingByTierId->has((int) $tier->id)) {
                                                                $suggestedPrice = max(0, (int) round(FormatHelper::parseRupiah($pendingByTierId->get((int) $tier->id)['new_price'] ?? $suggestedPrice)));
                                                            }

                                                            $modeHint = ! $tier->isFollowHppMode() && $tier->resolvedPricingMode() === \App\Models\PricingTier::MODE_MANUAL
                                                                ? ''
                                                                : ' (' . \App\Helpers\PricingTierHelper::modeLabel($tier) . ')';

                                                            $rows[] = [
                                                                'pricing_tier_id' => $tier->id,
                                                                'tier_name' => $tier->name . $modeHint,
                                                                'previous_price_formatted' => FormatHelper::rupiah($currentTierPrice),
                                                                'new_price' => $suggestedPrice,
                                                            ];
                                                        }

                                                        return ['tier_prices' => $rows];
                                                    })
                                                    ->form(function ($get): array {
                                                        if (empty($get('product_variant_id'))) {
                                                            return [];
                                                        }

                                                        return [
                                                            Repeater::make('tier_prices')
                                                                ->label('Daftar Harga Pricing Tiers')
                                                                ->helperText('Pricing tier dengan status sensor harga tidak ditampilkan. Perubahan disimpan sebagai draft pada baris item dan akan diterapkan ke master saat Transaksi Pembelian disimpan dengan toggle "Update Master?" aktif.')
                                                                ->addable(false)
                                                                ->deletable(false)
                                                                ->reorderable(false)
                                                                ->schema([
                                                                    Hidden::make('pricing_tier_id'),
                                                                    Grid::make(3)
                                                                        ->schema([
                                                                            TextInput::make('tier_name')
                                                                                ->label('Pricing Tier')
                                                                                ->disabled()
                                                                                ->dehydrated(false),
                                                                            TextInput::make('previous_price_formatted')
                                                                                ->label('Harga Sebelumnya')
                                                                                ->disabled()
                                                                                ->dehydrated(false),
                                                                            TextInput::make('new_price')
                                                                                ->label('Harga Baru')
                                                                                ->rupiah()
                                                                                ->minValue(0)
                                                                                ->required(),
                                                                        ]),
                                                                ]),
                                                        ];
                                                    })
                                                    ->action(function (array $data, $get, $set): void {
                                                        $variantId = $get('product_variant_id');
                                                        if (empty($variantId)) {
                                                            return;
                                                        }

                                                        $tierPrices = $data['tier_prices'] ?? [];
                                                        $set('pending_tier_prices', $tierPrices);

                                                        $branchId = (int) ($get('../../branch_id') ?: BranchHelper::getActiveBranchId());
                                                        $eval = PurchasePriceChangeHelper::evaluateItem([
                                                            'product_variant_id' => $variantId,
                                                            'price' => $get('price'),
                                                            'selling_price' => $get('selling_price'),
                                                            'pending_tier_prices' => $tierPrices,
                                                        ], $branchId);

                                                        if (! (bool) $get('update_cost_price') && $eval['tier_prices_changed']) {
                                                            \Filament\Notifications\Notification::make()
                                                                ->title('Harga Pricing Tiers diubah (Draft)')
                                                                ->body('Aktifkan toggle "Update Master?" pada baris item agar perubahan harga tier dapat disimpan ke master.')
                                                                ->warning()
                                                                ->send();

                                                            return;
                                                        }

                                                        \Filament\Notifications\Notification::make()
                                                            ->title('Draft Harga Pricing Tiers disimpan')
                                                            ->body('Harga tier akan diperbarui ke master saat Transaksi Pembelian disimpan.')
                                                            ->success()
                                                            ->send();
                                                    })
                                            ),

                                        Toggle::make('update_cost_price')
                                            ->hiddenLabel()
                                            ->default(false)
                                            ->live(),

                                        TextInput::make('discount_value')
                                            ->hiddenLabel()
                                            ->placeholder('0')
                                            ->rupiah(prefix: false, condition: fn ($get): bool => ($get('../../item_discount_type') ?? 'fixed') !== 'percent')
                                            ->default(0)
                                            ->prefix(fn ($get) => $get('../../item_discount_type') === 'percent' ? null : 'Rp')
                                            ->suffix(fn ($get) => $get('../../item_discount_type') === 'percent' ? '%' : null)
                                            ->live(onBlur: true),

                                        Placeholder::make('item_subtotal')
                                            ->hiddenLabel()
                                            ->content(function ($get) {
                                                $qty = intval($get('qty_received') ?? 0);
                                                $price = (int) round(FormatHelper::parseRupiah($get('price')));
                                                $discType = $get('../../item_discount_type') ?? 'fixed';
                                                $discVal = $discType === 'percent'
                                                    ? (float) ($get('discount_value') ?? 0)
                                                    : (int) round(FormatHelper::parseRupiah($get('discount_value')));
                                                $disc = $discType === 'percent' ? (int) round(($qty * $price) * ($discVal / 100)) : $discVal;
                                                
                                                $subtotal = ($qty * $price) - $disc;
                                                
                                                return FormatHelper::rupiah($subtotal);
                                            }),
                                    ])
                                    ->columns(1)
                                    ->extraAttributes([
                                        'class' => 'pt-items-grid'
                                    ]),

                                    Hidden::make('pending_tier_prices')
                                        ->default([]),

                                    Placeholder::make('master_price_change_warning')
                                        ->hiddenLabel()
                                        ->visible(function ($get): bool {
                                            if ((bool) $get('update_cost_price') || empty($get('product_variant_id'))) {
                                                return false;
                                            }

                                            $branchId = (int) ($get('../../branch_id') ?: BranchHelper::getActiveBranchId());

                                            return PurchasePriceChangeHelper::evaluateItem([
                                                'product_variant_id' => $get('product_variant_id'),
                                                'price' => $get('price'),
                                                'selling_price' => $get('selling_price'),
                                                'pending_tier_prices' => $get('pending_tier_prices') ?? [],
                                            ], $branchId)['has_changes'];
                                        })
                                        ->content(function ($get) {
                                            $branchId = (int) ($get('../../branch_id') ?: BranchHelper::getActiveBranchId());
                                            $eval = PurchasePriceChangeHelper::evaluateItem([
                                                'product_variant_id' => $get('product_variant_id'),
                                                'price' => $get('price'),
                                                'selling_price' => $get('selling_price'),
                                                'pending_tier_prices' => $get('pending_tier_prices') ?? [],
                                            ], $branchId);

                                            return view('backoffice.purchase-transactions.item-price-change-warning', [
                                                'message' => $eval['message'],
                                            ]);
                                        }),
                                ])
                                ->minItems(1)
                                ->rule(fn ($get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get): void {
                                    if (! is_array($value)) {
                                        return;
                                    }

                                    $branchId = (int) ($get('branch_id') ?: BranchHelper::getActiveBranchId());

                                    foreach ($value as $item) {
                                        if (! is_array($item) || (bool) ($item['update_cost_price'] ?? false)) {
                                            continue;
                                        }

                                        $eval = PurchasePriceChangeHelper::evaluateItem([
                                            'product_variant_id' => $item['product_variant_id'] ?? null,
                                            'price' => $item['price'] ?? 0,
                                            'selling_price' => $item['selling_price'] ?? 0,
                                            'pending_tier_prices' => $item['pending_tier_prices'] ?? [],
                                        ], $branchId);

                                        if ($eval['has_changes']) {
                                            $fail("Masih ada item dengan perubahan harga master yang belum mengaktifkan 'Update Master?'.");
                                            return;
                                        }
                                    }
                                })
                                ->extraAttributes([
                                    'style' => 'min-width: 1145px;'
                                ]),
                        ])
                        ->extraAttributes([
                            'class' => 'overflow-x-auto pb-4 pt-items-table-container',
                            'style' => 'width: 100%;',
                            'x-data' => "{
                                _obs: null,
                                _syncFn: null,
                                positionPanel(panel) {
                                    if (!panel || panel.style.display === 'none') return;
                                    const ctn = panel.closest('.fi-select-input-ctn');
                                    const btn = ctn ? ctn.querySelector('.fi-select-input-btn') : null;
                                    if (!btn) return;
                                    const rect = btn.getBoundingClientRect();
                                    const panelHeight = Math.min(panel.scrollHeight || 240, 260);
                                    const spaceBelow = window.innerHeight - rect.bottom;
                                    const openUp = spaceBelow < panelHeight + 16 && rect.top > panelHeight + 16;
                                    const topVal = (openUp ? Math.max(8, rect.top - panelHeight - 4) : (rect.bottom + 4)) + 'px';
                                    const leftVal = rect.left + 'px';
                                    const widthVal = Math.max(rect.width, 320) + 'px';
                                    if (panel.style.position === 'fixed' && panel.style.top === topVal && panel.style.left === leftVal && panel.style.width === widthVal && panel.style.zIndex === '9999') return;
                                    panel.style.position = 'fixed';
                                    panel.style.left = leftVal;
                                    panel.style.width = widthVal;
                                    panel.style.top = topVal;
                                    panel.style.right = 'auto';
                                    panel.style.bottom = 'auto';
                                    panel.style.zIndex = '9999';
                                },
                                syncPanels() {
                                    \$el.querySelectorAll('.fi-dropdown-panel').forEach((p) => {
                                        if (p.style.display && p.style.display !== 'none') this.positionPanel(p);
                                    });
                                },
                                init() {
                                    this._obs = new MutationObserver((mutations) => {
                                        for (const m of mutations) {
                                            const t = m.target;
                                            if (t instanceof HTMLElement && t.classList.contains('fi-dropdown-panel') && t.style.display && t.style.display !== 'none') {
                                                requestAnimationFrame(() => this.positionPanel(t));
                                            }
                                        }
                                    });
                                    this._obs.observe(\$el, { attributes: true, attributeFilter: ['style'], subtree: true });
                                    this._syncFn = () => this.syncPanels();
                                    window.addEventListener('scroll', this._syncFn, true);
                                    window.addEventListener('resize', this._syncFn);
                                },
                                destroy() {
                                    if (this._obs) this._obs.disconnect();
                                    if (this._syncFn) {
                                        window.removeEventListener('scroll', this._syncFn, true);
                                        window.removeEventListener('resize', this._syncFn);
                                    }
                                }
                            }",
                            'x-on:scroll' => "\$el.querySelectorAll('[data-frozen-header]').forEach(function(el){ el.style.transform = 'translateX(' + \$el.scrollLeft + 'px)'; }); syncPanels();",
                        ]),
                    ]),

                Grid::make(['default' => 1, 'lg' => 12])
                    ->columnSpanFull()
                    ->schema([
                        Group::make([
                            Section::make('Pajak & Diskon Global (Header)')
                                ->compact()
                                ->schema([
                                    Hidden::make('tax_mode')->default('GLOBAL'),
                                    Grid::make(['default' => 1, 'sm' => 2])
                                        ->schema([
                                            Select::make('discount_type')
                                                ->label('Tipe Diskon Global')
                                                ->options([
                                                    'fixed' => 'Nominal (Rp)',
                                                    'percent' => 'Persentase (%)',
                                                ])
                                                ->default('fixed')
                                                ->selectablePlaceholder(false)
                                                ->live(),

                                            TextInput::make('discount_value')
                                                ->label('Diskon Global')
                                                ->rupiah(prefix: false, condition: fn ($get): bool => $get('discount_type') !== 'percent')
                                                ->default(0)
                                                ->prefix(fn ($get) => $get('discount_type') === 'percent' ? null : 'Rp')
                                                ->suffix(fn ($get) => $get('discount_type') === 'percent' ? '%' : null)
                                                ->live(onBlur: true),

                                            TextInput::make('tax_rate')
                                                ->label('PPN Global (%)')
                                                ->numeric()
                                                ->default(0)
                                                ->suffix('%')
                                                ->visible(fn ($get) => $get('enable_tax'))
                                                ->live(onBlur: true),

                                            TextInput::make('other_cost')
                                                ->label('Biaya Lain-Lain')
                                                ->rupiah()
                                                ->default(0)
                                                ->visible(fn ($get) => $get('enable_tax'))
                                                ->live(onBlur: true),

                                            TextInput::make('pph_amount')
                                                ->label('Potongan PPh')
                                                ->rupiah()
                                                ->default(0)
                                                ->visible(fn ($get) => $get('enable_tax'))
                                                ->live(onBlur: true),
                                        ]),
                                ]),

                            Section::make('Informasi Pengiriman (Logistik)')
                                ->compact()
                                ->schema([
                                    Grid::make(['default' => 1, 'sm' => 2])
                                        ->schema([
                                            Select::make('shipping_borne_by')
                                                ->label('Pembebanan Ongkir')
                                                ->options([
                                                    'self_direct' => 'Langsung (Ditagih Supplier)',
                                                    'third_party' => 'Pihak Ke-3 (Ekspedisi / Vendor)',
                                                    'supplier' => 'Ditanggung Supplier (Free Ongkir)',
                                                ])
                                                ->default('self_direct')
                                                ->required()
                                                ->live()
                                                ->afterStateUpdated(function ($state, callable $set) {
                                                    if ($state !== 'third_party') {
                                                        $set('shipping_vendor_id', null);
                                                        $set('shipping_carrier_name', null);
                                                        $set('shipping_payment_account_id', null);
                                                    }
                                                    if ($state === 'supplier') {
                                                        $set('shipping_cost', 0);
                                                    }
                                                }),

                                            Select::make('shipping_vendor_id')
                                                ->label('Vendor Ekspedisi (Pihak Ke-3)')
                                                ->options(fn () => \App\Models\Supplier::query()
                                                    ->whereRaw('UPPER(status) = ?', [\App\Models\Supplier::STATUS_VENDOR])
                                                    ->orderBy('name')
                                                    ->get()
                                                    ->mapWithKeys(fn (\App\Models\Supplier $vendor) => [
                                                        $vendor->id => "{$vendor->name} ({$vendor->resolvePayableAccountCode()} - {$vendor->resolvePayableAccountName()})",
                                                    ]))
                                                ->searchable()
                                                ->preload()
                                                ->live()
                                                ->placeholder('Pilih Vendor dari Master')
                                                ->required(fn ($get) => $get('shipping_borne_by') === 'third_party')
                                                ->visible(fn ($get) => $get('shipping_borne_by') === 'third_party')
                                                ->afterStateUpdated(function ($state, callable $set, $get) {
                                                    if (empty($state)) {
                                                        $set('shipping_carrier_name', null);
                                                        $set('shipping_payment_account_id', null);
                                                        return;
                                                    }

                                                    $vendor = \App\Models\Supplier::find($state);
                                                    if ($vendor) {
                                                        $branchId = $get('branch_id') ? (int) $get('branch_id') : BranchHelper::getActiveBranchId();
                                                        $accId = AccountHelper::resolveAccountId(
                                                            $vendor->resolvePayableAccountCode(),
                                                            $vendor->resolvePayableAccountName(),
                                                            'liability',
                                                            $branchId
                                                        );
                                                        $set('shipping_carrier_name', $vendor->name);
                                                        $set('shipping_payment_account_id', $accId);
                                                    }
                                                }),

                                            Placeholder::make('shipping_vendor_coa_preview')
                                                ->label('Akun COA Ongkir (Otomatis dari Vendor)')
                                                ->content(function ($get): string {
                                                    $vendorId = $get('shipping_vendor_id');
                                                    if (empty($vendorId)) {
                                                        return 'Pilih vendor untuk menampilkan COA otomatis.';
                                                    }
                                                    $vendor = \App\Models\Supplier::find($vendorId);
                                                    if (! $vendor) {
                                                        return '-';
                                                    }

                                                    return "[{$vendor->resolvePayableAccountCode()}] {$vendor->resolvePayableAccountName()}";
                                                })
                                                ->visible(fn ($get) => $get('shipping_borne_by') === 'third_party'),

                                            \Filament\Forms\Components\Hidden::make('shipping_carrier_name')
                                                ->dehydrated(),

                                            \Filament\Forms\Components\Hidden::make('shipping_payment_account_id')
                                                ->dehydrated(),

                                            TextInput::make('shipping_receipt_no')
                                                ->label('No. Resi Ekspedisi')
                                                ->placeholder('Contoh: JNT-123456789 / Resi Kargo')
                                                ->maxLength(100)
                                                ->visible(fn ($get) => $get('shipping_borne_by') !== 'supplier'),

                                            TextInput::make('shipping_cost')
                                                ->label('Biaya Kirim (Ongkir)')
                                                ->rupiah()
                                                ->default(0)
                                                ->required(fn ($get) => $get('shipping_borne_by') !== 'supplier')
                                                ->visible(fn ($get) => $get('shipping_borne_by') !== 'supplier')
                                                ->live(onBlur: true),
                                        ]),
                                ]),
                        ])
                        ->columnSpan(['default' => 1, 'lg' => 6])
                        ->extraAttributes(['class' => 'min-w-0']),

                        Group::make([
                Section::make('Ringkasan Pembayaran & Akuntansi')
                    ->compact()
                    ->schema([
                        Placeholder::make('total_summary_header')
                            ->hiddenLabel()
                                        ->content(function ($get) {
                                            $items = $get('items') ?? [];
                                            $globalTaxRate = intval($get('tax_rate') ?? 0);
                                            $subtotal = 0;
                                            $taxAmount = 0;
                                            $uomTotals = [];
                                            $baseUnitTotals = [];
                                            
                                            foreach ($items as $item) {
                                                $qty = intval($item['qty_received'] ?? 0);
                                                $price = (int) round(FormatHelper::parseRupiah($item['price'] ?? 0));
                                                $itemDiscType = $get('item_discount_type') ?? 'fixed';
                                                $itemDiscVal = $itemDiscType === 'percent'
                                                    ? (float) ($item['discount_value'] ?? 0)
                                                    : (int) round(FormatHelper::parseRupiah($item['discount_value'] ?? 0));
                                                $disc = $itemDiscType === 'percent' ? (int) round(($qty * $price) * ($itemDiscVal / 100)) : $itemDiscVal;
                                                
                                                $subtotalBeforeTax = ($qty * $price) - $disc;
                                                $itemTaxAmount = (int) round($subtotalBeforeTax * ($globalTaxRate / 100));
                                                
                                                $subtotal += $subtotalBeforeTax;
                                                $taxAmount += $itemTaxAmount;

                                                $unitId = $item['unit_id'] ?? null;
                                                if ($qty > 0 && $unitId) {
                                                    $unit = Unit::find($unitId);
                                                    if ($unit) {
                                                        $uomTotals[$unit->name] = ($uomTotals[$unit->name] ?? 0) + $qty;
                                                        
                                                        $baseUnit = $unit->baseUnit ?: $unit;
                                                        $convertedQty = $qty * ($unit->conversion_factor ?? 1);
                                                        $baseUnitTotals[$baseUnit->code] = ($baseUnitTotals[$baseUnit->code] ?? 0) + $convertedQty;
                                                    }
                                                }
                                            }
                                            
                                            $physicalQtyString = collect($uomTotals)->map(fn($q, $u) => "{$q} {$u}")->implode(', ') ?: '-';
                                            $smallestQtyString = collect($baseUnitTotals)->map(fn($q, $c) => "{$q} {$c}")->implode(', ') ?: '-';
                                            
                                            $discHeaderType = $get('discount_type') ?? 'fixed';
                                            $discHeaderVal = $discHeaderType === 'percent'
                                                ? (float) ($get('discount_value') ?? 0)
                                                : (int) round(FormatHelper::parseRupiah($get('discount_value')));
                                            $discount = $discHeaderType === 'percent' ? (int) round($subtotal * ($discHeaderVal / 100)) : $discHeaderVal;
                                            $shippingCost = (int) round(FormatHelper::parseRupiah($get('shipping_cost')));
                                            $otherCost = (int) round(FormatHelper::parseRupiah($get('other_cost')));
                                            $pphAmount = (int) round(FormatHelper::parseRupiah($get('pph_amount')));
                                            $shippingBorneBy = $get('shipping_borne_by') ?? 'self_direct';
                                            
                                            $shippingCostInGrandTotal = ($shippingBorneBy === 'self_direct') ? $shippingCost : 0;
                                            $grandTotal = $subtotal - $discount + $taxAmount + $shippingCostInGrandTotal + $otherCost - $pphAmount;
                                            $downPaymentAmount = (int) round(FormatHelper::parseRupiah($get('down_payment_amount')));
                                            $netPayable = max(0, $grandTotal - $downPaymentAmount);
                                            
                                            return view('backoffice.purchase-transactions.summary-placeholder', [
                                                'subtotal' => $subtotal,
                                                'taxAmount' => $taxAmount,
                                                'discount' => $discount,
                                                'shippingCost' => $shippingCost,
                                                'otherCost' => $otherCost,
                                                'pphAmount' => $pphAmount,
                                                'shippingBorneBy' => $shippingBorneBy,
                                                'grandTotal' => $grandTotal,
                                                'downPaymentAmount' => $downPaymentAmount,
                                                'netPayable' => $netPayable,
                                                'physicalQtyString' => $physicalQtyString,
                                                'smallestQtyString' => $smallestQtyString,
                                            ]);
                                        })
                                        ->columnSpanFull(),
                                ]),
                        ])
                        ->columnSpan(['default' => 1, 'lg' => 6])
                        ->extraAttributes(['class' => 'min-w-0']),
                    ]),
            ]);
    }
}

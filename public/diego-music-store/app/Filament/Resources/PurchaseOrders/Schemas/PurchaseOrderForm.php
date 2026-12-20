<?php

namespace App\Filament\Resources\PurchaseOrders\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Hidden;
use Filament\Schemas\Components\Group;
use App\Models\Supplier;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Helpers\AccountHelper;
use App\Helpers\FormatHelper;
use App\Helpers\PoSmartAssistHelper;
use App\Helpers\BranchHelper;
use Filament\Forms\Get;

class PurchaseOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Utama PO')
                    ->compact()
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2, 'md' => 3, 'lg' => 6])
                            ->schema([
                                TextInput::make('po_number')
                                    ->label('Nomor PO')
                                    ->placeholder('AUTO-GENERATED')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->visible(fn ($record) => $record !== null),

                                Select::make('supplier_id')
                                    ->label('Supplier')
                                    ->relationship('supplier', 'name')
                                    ->required()
                                    ->searchable()
                                    ->preload(),

                                Select::make('branch_id')
                                    ->label('Cabang Pemesan')
                                    ->options(fn () => BranchHelper::getAllowedBranchesQuery()->orderBy('name')->pluck('name', 'id'))
                                    ->default(fn () => BranchHelper::getActiveBranchId())
                                    ->live()
                                    ->required()
                                    ->searchable()
                                    ->preload(),

                                DatePicker::make('order_date')
                                    ->label('Tanggal Order')
                                    ->default(now())
                                    ->required(),

                                DatePicker::make('eta_date')
                                    ->label('Estimasi Pengiriman (ETA)'),

                                TextInput::make('currency')
                                    ->label('Mata Uang')
                                    ->default('IDR')
                                    ->required(),

                                Select::make('payment_term')
                                    ->label('Termin Pembayaran')
                                    ->options([
                                        'COD' => 'Cash on Delivery (COD)',
                                        '14 Hari' => '14 Hari',
                                        '30 Hari' => '30 Hari',
                                        '60 Hari' => '60 Hari',
                                    ])
                                    ->default('COD'),

                                Select::make('status')
                                    ->label('Status')
                                    ->options([
                                        'draft' => 'Draft',
                                        'approved' => 'Approved',
                                        'closed' => 'Closed',
                                    ])
                                    ->default('draft')
                                    ->live()
                                    ->required(),

                                Toggle::make('enable_tax')
                                    ->label('Aktifkan Pajak')
                                    ->inline(false)
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $set, $get) {
                                        if (!$state) {
                                            $set('tax_mode', 'ITEM');
                                            $set('tax_rate', 0);
                                            $set('discount_amount', 0);
                                            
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

                        Textarea::make('notes')
                            ->label('Catatan PO')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Daftar Barang')
                    ->compact()
                    ->contained(false)
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'min-w-0'])
                    ->schema([
                        Group::make([
                            Placeholder::make('items_headers')
                                ->hiddenLabel()
                                ->content(fn () => view('backoffice.purchase-orders.items-table-header'))
                                ->extraAttributes([
                                    'style' => 'min-width: 940px;'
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
                                                if ($state) {
                                                    $variant = ProductVariant::find($state);
                                                    if ($variant) {
                                                        $branchId = (int) ($get('../../branch_id') ?: BranchHelper::getActiveBranchId());
                                                        $set('price', $variant->costPriceForBranch($branchId));
                                                        $unitId = $variant->product?->unit_id;
                                                        $set('unit_id', $unitId);

                                                        $qty = intval($get('quantity') ?? 1);
                                                        if ($unitId) {
                                                            $unit = Unit::find($unitId);
                                                            if ($unit) {
                                                                $factor = $unit->conversion_factor ?? 1;
                                                                $set('qty_base', intval(round($qty * $factor)));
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
                                                $qty = floatval($get('quantity') ?? 1);
                                                $set('qty_base', \App\Helpers\UnitHelper::calculateQtyBase($qty, $state ? (int) $state : null));
                                            }),

                                        TextInput::make('quantity')
                                            ->hiddenLabel()
                                            ->placeholder('Qty')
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
                                                        $calculatedBase = intval(round($state * $factor));
                                                        if (intval($get('qty_base')) !== $calculatedBase) {
                                                            $set('qty_base', $calculatedBase);
                                                        }
                                                    }
                                                }
                                            }),

                                        TextInput::make('qty_base')
                                            ->hiddenLabel()
                                            ->placeholder('Qty Dasar')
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
                                                        if (intval($get('quantity')) !== $calculatedQty) {
                                                            $set('quantity', $calculatedQty);
                                                        }
                                                    }
                                                }
                                            })
                                            ->afterStateHydrated(function ($set, $get) {
                                                $qty = floatval($get('quantity') ?? 0);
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
                                                $qty = intval($get('quantity') ?? 0);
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
                                        'class' => 'po-items-grid'
                                    ])
                                ])
                                ->minItems(1)
                                ->extraAttributes([
                                    'style' => 'min-width: 940px;'
                                ]),
                        ])
                        ->extraAttributes([
                            'class' => 'overflow-x-auto pb-4 po-items-table-container',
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
                                                        $set('other_cost', 0);
                                                    }
                                                }),

                                            Select::make('shipping_vendor_id')
                                                ->label('Vendor Ekspedisi (Pihak Ke-3)')
                                                ->options(fn () => Supplier::query()
                                                    ->whereRaw('UPPER(status) = ?', [Supplier::STATUS_VENDOR])
                                                    ->orderBy('name')
                                                    ->get()
                                                    ->mapWithKeys(fn (Supplier $vendor) => [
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

                                                    $vendor = Supplier::find($state);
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
                                                    $vendor = Supplier::find($vendorId);
                                                    if (! $vendor) {
                                                        return '-';
                                                    }

                                                    return "[{$vendor->resolvePayableAccountCode()}] {$vendor->resolvePayableAccountName()}";
                                                })
                                                ->visible(fn ($get) => $get('shipping_borne_by') === 'third_party'),

                                            Hidden::make('shipping_carrier_name')
                                                ->dehydrated(),

                                            Hidden::make('shipping_payment_account_id')
                                                ->dehydrated(),

                                            TextInput::make('shipping_receipt_no')
                                                ->label('No. Resi Ekspedisi')
                                                ->placeholder('Contoh: JNT-123456789 / Resi Kargo')
                                                ->maxLength(100)
                                                ->visible(fn ($get) => $get('shipping_borne_by') !== 'supplier'),

                                            TextInput::make('other_cost')
                                                ->label('Biaya Kirim (Ongkir)')
                                                ->rupiah()
                                                ->default(0)
                                                ->required(fn ($get) => $get('shipping_borne_by') !== 'supplier')
                                                ->visible(fn ($get) => $get('shipping_borne_by') !== 'supplier')
                                                ->live(onBlur: true),
                                        ]),
                                ]),

                            Section::make('Uang Muka (DP) ke Supplier')
                                ->compact()
                                ->description('Opsional. Jika diisi dan status PO Approved, sistem otomatis menerbitkan jurnal Debit Uang Muka Pembelian (112301001) & Kredit Kas/Bank.')
                                ->schema([
                                    Grid::make(['default' => 1, 'sm' => 2])
                                        ->schema([
                                            TextInput::make('dp_amount')
                                                ->label('Nominal Uang Muka (DP)')
                                                ->rupiah()
                                                ->default(0)
                                                ->minValue(0)
                                                ->live(onBlur: true)
                                                ->disabled(fn ($record) => $record?->hasPostedDp() ?? false)
                                                ->dehydrated()
                                                ->helperText(fn ($record, $get) => ($record?->hasPostedDp() ?? false)
                                                    ? "Sudah dijurnal ({$record->dp_journal_no})."
                                                    : (($get('status') === 'approved')
                                                        ? 'Akan langsung dijurnal ke akun 112301001 - UANG MUKA PEMBELIAN saat disimpan.'
                                                        : 'Tersimpan sebagai rencana DP (otomatis dijurnal saat status PO diubah ke Approved).')),

                                            Select::make('dp_account_id')
                                                ->label('Rekening Kas / Bank Sumber DP')
                                                ->options(fn ($get) => AccountHelper::cashAndBankQuery($get('branch_id') ? (int) $get('branch_id') : null)->pluck('name', 'id'))
                                                ->searchable()
                                                ->preload()
                                                ->required(fn ($get, $record) => !($record?->hasPostedDp() ?? false) && FormatHelper::parseRupiah($get('dp_amount')) > 0 && ($get('status') === 'approved'))
                                                ->visible(fn ($get, $record) => FormatHelper::parseRupiah($get('dp_amount')) > 0 || ($record?->hasPostedDp() ?? false))
                                                ->disabled(fn ($record) => $record?->hasPostedDp() ?? false)
                                                ->dehydrated()
                                                ->helperText('Rekening Kas/Bank yang digunakan untuk transfer DP ke supplier.'),

                                            DatePicker::make('dp_paid_at')
                                                ->label('Tanggal Transfer DP')
                                                ->default(now())
                                                ->required(fn ($get, $record) => !($record?->hasPostedDp() ?? false) && FormatHelper::parseRupiah($get('dp_amount')) > 0 && ($get('status') === 'approved'))
                                                ->visible(fn ($get, $record) => FormatHelper::parseRupiah($get('dp_amount')) > 0 || ($record?->hasPostedDp() ?? false))
                                                ->disabled(fn ($record) => $record?->hasPostedDp() ?? false)
                                                ->dehydrated(),

                                            TextInput::make('dp_reference_no')
                                                ->label('No. Bukti / Referensi Transfer DP')
                                                ->placeholder('Contoh: TRF-BCA-12345')
                                                ->visible(fn ($get, $record) => FormatHelper::parseRupiah($get('dp_amount')) > 0 || ($record?->hasPostedDp() ?? false))
                                                ->disabled(fn ($record) => $record?->hasPostedDp() ?? false)
                                                ->dehydrated(),

                                            Textarea::make('dp_notes')
                                                ->label('Catatan DP')
                                                ->placeholder('Catatan opsional pembayaran DP')
                                                ->rows(1)
                                                ->columnSpan(['default' => 1, 'sm' => 2])
                                                ->visible(fn ($get, $record) => FormatHelper::parseRupiah($get('dp_amount')) > 0 || ($record?->hasPostedDp() ?? false))
                                                ->disabled(fn ($record) => $record?->hasPostedDp() ?? false)
                                                ->dehydrated(),
                                        ]),
                                ]),
                        ])
                        ->columnSpan(['default' => 1, 'lg' => 6])
                        ->extraAttributes(['class' => 'min-w-0']),

                        Group::make([
                Section::make('Ringkasan Total Harga')
                    ->compact()
                    ->schema([
                        Placeholder::make('total_summary_header')
                            ->hiddenLabel()
                                        ->content(function ($get) {
                                            $items = $get('items') ?? [];
                                            $globalTaxRate = intval($get('tax_rate') ?? 0);
                                            
                                            $totalAmount = 0;
                                            $totalTax = 0;
                                            $uomTotals = [];
                                            $baseUnitTotals = [];
                                            
                                            foreach ($items as $item) {
                                                $qty = intval($item['quantity'] ?? 0);
                                                $price = (int) round(FormatHelper::parseRupiah($item['price'] ?? 0));
                                                $itemDiscType = $get('item_discount_type') ?? 'fixed';
                                                $itemDiscVal = $itemDiscType === 'percent'
                                                    ? (float) ($item['discount_value'] ?? 0)
                                                    : (int) round(FormatHelper::parseRupiah($item['discount_value'] ?? 0));
                                                $disc = $itemDiscType === 'percent' ? (int) round(($qty * $price) * ($itemDiscVal / 100)) : $itemDiscVal;
                                                
                                                $subtotalBeforeTax = ($qty * $price) - $disc;
                                                $itemTaxAmount = (int) round($subtotalBeforeTax * ($globalTaxRate / 100));
                                                
                                                $totalAmount += $subtotalBeforeTax;
                                                $totalTax += $itemTaxAmount;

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
                                            $discHeader = $discHeaderType === 'percent' ? (int) round($totalAmount * ($discHeaderVal / 100)) : $discHeaderVal;
                                            $otherCost = (int) round(FormatHelper::parseRupiah($get('other_cost')));
                                            $shippingBorneBy = $get('shipping_borne_by') ?? 'self_direct';
                                            
                                            $shippingCostInGrandTotal = ($shippingBorneBy === 'self_direct') ? $otherCost : 0;
                                            $grandTotal = $totalAmount - $discHeader + $totalTax + $shippingCostInGrandTotal;
                                            
                                            $dpAmount = max(0, (int) round(FormatHelper::parseRupiah($get('dp_amount'))));

                                            return view('backoffice.purchase-orders.summary-placeholder', [
                                                'totalAmount' => $totalAmount,
                                                'taxAmount' => $totalTax,
                                                'discountAmount' => $discHeader,
                                                'otherCost' => $otherCost,
                                                'shippingBorneBy' => $shippingBorneBy,
                                                'grandTotal' => $grandTotal,
                                                'dpAmount' => $dpAmount,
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

                Section::make('Smart Assist - Analisis Keuangan Toko')
                    ->compact()
                    ->columnSpanFull()
                    ->schema([
                                    Placeholder::make('smart_assist_analysis_card')
                                        ->hiddenLabel()
                                        ->content(function ($get) {
                                            $items = $get('items') ?? [];
                                            $globalTaxRate = intval($get('tax_rate') ?? 0);

                                            $totalAmount = 0;
                                            foreach ($items as $item) {
                                                $qty = intval($item['quantity'] ?? 0);
                                                $price = (int) round(FormatHelper::parseRupiah($item['price'] ?? 0));
                                                $itemDiscType = $get('item_discount_type') ?? 'fixed';
                                                $itemDiscVal = $itemDiscType === 'percent'
                                                    ? (float) ($item['discount_value'] ?? 0)
                                                    : (int) round(FormatHelper::parseRupiah($item['discount_value'] ?? 0));
                                                $disc = $itemDiscType === 'percent' ? (int) round(($qty * $price) * ($itemDiscVal / 100)) : $itemDiscVal;

                                                $subtotalBeforeTax = ($qty * $price) - $disc;
                                                $totalAmount += $subtotalBeforeTax;
                                            }

                                            $discHeaderType = $get('discount_type') ?? 'fixed';
                                            $discHeaderVal = $discHeaderType === 'percent'
                                                ? (float) ($get('discount_value') ?? 0)
                                                : (int) round(FormatHelper::parseRupiah($get('discount_value')));
                                            $discHeader = $discHeaderType === 'percent' ? (int) round($totalAmount * ($discHeaderVal / 100)) : $discHeaderVal;
                                            $taxAmount = (int) round($totalAmount * ($globalTaxRate / 100));
                                            $otherCost = (int) round(FormatHelper::parseRupiah($get('other_cost')));
                                            $shippingBorneBy = $get('shipping_borne_by') ?? 'self_direct';

                                            $shippingCostInGrandTotal = ($shippingBorneBy === 'self_direct') ? $otherCost : 0;
                                            $grandTotal = $totalAmount - $discHeader + $taxAmount + $shippingCostInGrandTotal;
                                            $branchId = $get('branch_id');
                                            $paymentTerm = $get('payment_term');

                                            $evaluation = PoSmartAssistHelper::evaluate($grandTotal, $branchId, $paymentTerm);

                                            return view('backoffice.purchase-orders.smart-assist-card', [
                                                'evaluation' => $evaluation,
                                            ]);
                                        })
                                        ->columnSpanFull(),
                                ]),
            ]);
    }
}

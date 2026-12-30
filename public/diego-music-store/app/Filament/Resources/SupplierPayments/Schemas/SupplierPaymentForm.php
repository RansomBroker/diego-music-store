<?php

namespace App\Filament\Resources\SupplierPayments\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Group;
use App\Models\PurchaseTransaction;
use App\Models\Account;
use App\Models\Supplier;
use App\Helpers\AccountHelper;
use App\Helpers\FormatHelper;
use App\Helpers\BranchHelper;

class SupplierPaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Utama Pelunasan Hutang')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('payment_no')
                                    ->label('Nomor Pembayaran')
                                    ->placeholder('AUTO-GENERATED')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->visible(fn ($record) => $record !== null),

                                Select::make('branch_id')
                                    ->label('Cabang')
                                    ->options(fn () => BranchHelper::getAllowedBranchesQuery()->orderBy('name')->pluck('name', 'id'))
                                    ->default(fn () => BranchHelper::getActiveBranchId())
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $set, $get) {
                                        $set('account_id', null);
                                        $supplierId = $get('supplier_id');
                                        if ($supplierId && $state) {
                                            $allowedOptions = self::getUnpaidSupplierOptions((int) $state);
                                            if (array_key_exists((int) $supplierId, $allowedOptions)) {
                                                $set('items', self::buildUnpaidItems((int) $supplierId, (int) $state));
                                            } else {
                                                $set('supplier_id', null);
                                                $set('items', []);
                                            }
                                        } else {
                                            $set('supplier_id', null);
                                            $set('items', []);
                                        }
                                    })
                                    ->disabled(fn ($record) => $record !== null && $record->status !== 'draft'),

                                DatePicker::make('payment_date')
                                    ->label('Tanggal Pembayaran')
                                    ->default(now())
                                    ->required()
                                    ->disabled(fn ($record) => $record !== null && $record->status !== 'draft'),

                                Select::make('supplier_id')
                                    ->label('Supplier / Vendor')
                                    ->options(fn ($get, $record): array => self::getUnpaidSupplierOptions(
                                        (int) ($get('branch_id') ?: BranchHelper::getActiveBranchId()),
                                        $record?->supplier_id ? (int) $record->supplier_id : null
                                    ))
                                    ->placeholder('Pilih Supplier / Vendor berhutang...')
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->disabled(fn ($record) => $record !== null && $record->status !== 'draft')
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set, $get) {
                                        if (!$state) {
                                            $set('items', []);
                                            return;
                                        }

                                        $branchId = $get('branch_id') ?: BranchHelper::getActiveBranchId();
                                        $set('items', self::buildUnpaidItems((int) $state, (int) $branchId));
                                    }),

                                Select::make('account_id')
                                    ->label('Akun Kas / Bank')
                                    ->options(fn ($get) => AccountHelper::cashAndBankQuery((int) ($get('branch_id') ?: BranchHelper::getActiveBranchId()))
                                        ->get()
                                        ->mapWithKeys(fn ($acc) => [$acc->id => "{$acc->code} - {$acc->name}"])
                                    )
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->disabled(fn ($record) => $record !== null && $record->status !== 'draft'),

                                Select::make('payment_method')
                                    ->label('Metode Pembayaran')
                                    ->options([
                                        'Cash' => 'Tunai / Cash',
                                        'Bank Transfer' => 'Transfer Bank',
                                        'Giro' => 'Giro',
                                        'Cheque' => 'Cek',
                                    ])
                                    ->default('Bank Transfer')
                                    ->required()
                                    ->disabled(fn ($record) => $record !== null && $record->status !== 'draft'),

                                TextInput::make('payment_reference')
                                    ->label('Referensi Pembayaran (No. Rek / Bukti)')
                                    ->placeholder('Misal: Ref #12345')
                                    ->disabled(fn ($record) => $record !== null && $record->status !== 'draft'),

                                Select::make('status')
                                    ->label('Status')
                                    ->options([
                                        'draft' => 'Draft',
                                        'posted' => 'Posted (Selesai)',
                                    ])
                                    ->default('draft')
                                    ->required()
                                    ->disabled(fn ($record) => $record !== null && $record->status === 'posted'),
                            ]),

                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull()
                            ->disabled(fn ($record) => $record !== null && $record->status === 'posted'),
                    ])
                    ->columnSpanFull(),

                Section::make('Rincian Invoice Pembelian yang Dibayar')
                                    ->schema([
                                        Group::make([
                                            Placeholder::make('items_headers')
                                                ->hiddenLabel()
                                                ->content(fn () => view('backoffice.supplier-payments.items-table-header'))
                                                ->extraAttributes([
                                                    'style' => 'min-width: 1336px;'
                                                ]),

                                            Repeater::make('items')
                                                ->hiddenLabel()
                                                ->defaultItems(0)
                                                ->reorderable(false)
                                                ->addable(false)
                                                ->deletable(false)
                                                ->schema([
                                                    Group::make([
                                                        Checkbox::make('is_selected')
                                                            ->hiddenLabel()
                                                            ->live()
                                                            ->afterStateUpdated(function ($state, callable $set, $get) {
                                                                $due = intval($get('amount_due') ?? 0);
                                                                if ($state) {
                                                                    $set('amount_paid', $due);
                                                                    $set('is_full_payment', $due > 0);
                                                                    if (($get('item_type') ?? null) === \App\Models\SupplierPaymentItem::TYPE_SHIPPING && $due > 0) {
                                                                        $set('is_final_settlement', true);
                                                                    }
                                                                } else {
                                                                    $set('amount_paid', 0);
                                                                    $set('is_full_payment', false);
                                                                    $set('is_final_settlement', false);
                                                                }
                                                            })
                                                            ->disabled(fn ($record) => $record !== null && $record->status !== 'draft'),

                                                        Placeholder::make('invoice_info')
                                                            ->hiddenLabel()
                                                            ->content(function ($get) {
                                                                $no = $get('transaction_no') ?? '';
                                                                $inv = $get('invoice_number');
                                                                $resi = $get('shipping_receipt_no');
                                                                $label = $inv ? "{$no} (Inv: {$inv})" : $no;
                                                                if (($get('item_type') ?? \App\Models\SupplierPaymentItem::TYPE_PURCHASE) === \App\Models\SupplierPaymentItem::TYPE_SHIPPING) {
                                                                    $resiPart = filled($resi) ? " | Resi: {$resi}" : '';
                                                                    return "[Ongkir Pihak Ke-3] {$label}{$resiPart}";
                                                                }
                                                                return $label;
                                                            }),

                                                        Placeholder::make('transaction_date_formatted')
                                                            ->hiddenLabel()
                                                            ->content(function ($get) {
                                                                $date = $get('transaction_date');
                                                                return $date ? date('d/m/Y', strtotime($date)) : '-';
                                                            }),

                                                        Placeholder::make('due_date_formatted')
                                                            ->hiddenLabel()
                                                            ->content(function ($get) {
                                                                $date = $get('due_date');
                                                                return $date ? date('d/m/Y', strtotime($date)) : '-';
                                                            }),

                                                        Placeholder::make('grand_total_formatted')
                                                            ->hiddenLabel()
                                                            ->content(fn ($get) => FormatHelper::rupiah(intval($get('grand_total') ?? 0))),

                                                        Placeholder::make('amount_due_formatted')
                                                            ->hiddenLabel()
                                                            ->content(fn ($get) => FormatHelper::rupiah(intval($get('amount_due') ?? 0))),

                                                        TextInput::make('amount_paid')
                                                            ->hiddenLabel()
                                                            ->rupiah()
                                                            ->required()
                                                            ->minValue(0)
                                                            ->maxValue(fn ($get) => (($get('item_type') ?? \App\Models\SupplierPaymentItem::TYPE_PURCHASE) === \App\Models\SupplierPaymentItem::TYPE_SHIPPING)
                                                                ? null
                                                                : intval($get('amount_due') ?? 0))
                                                            ->disabled(fn ($record) => $record !== null && $record->status !== 'draft')
                                                            ->live()
                                                            ->afterStateUpdated(function ($state, callable $set, $get) {
                                                                $val = (int) round(FormatHelper::parseRupiah($state));
                                                                $due = intval($get('amount_due') ?? 0);
                                                                if ($val > 0) {
                                                                    $set('is_selected', true);
                                                                } else {
                                                                    $set('is_selected', false);
                                                                    $set('is_final_settlement', false);
                                                                }
                                                                if (($get('item_type') ?? null) === \App\Models\SupplierPaymentItem::TYPE_SHIPPING && $val >= $due && $due > 0) {
                                                                    $set('is_final_settlement', true);
                                                                }
                                                                $set('is_full_payment', $due > 0 && $val === $due);
                                                            }),

                                                        Group::make([
                                                            Checkbox::make('is_final_settlement')
                                                                ->label('Lunas Final')
                                                                ->live()
                                                                ->visible(function ($get): bool {
                                                                    if (($get('item_type') ?? null) !== \App\Models\SupplierPaymentItem::TYPE_SHIPPING) {
                                                                        return false;
                                                                    }
                                                                    $due = intval($get('amount_due') ?? 0);
                                                                    $paid = (int) round(FormatHelper::parseRupiah($get('amount_paid') ?? 0));

                                                                    return $paid > 0 && $paid < $due;
                                                                })
                                                                ->disabled(fn ($record) => $record !== null && $record->status !== 'draft'),

                                                            Placeholder::make('shipping_adjustment_preview')
                                                                ->hiddenLabel()
                                                                ->content(function ($get): string {
                                                                    if (($get('item_type') ?? null) !== \App\Models\SupplierPaymentItem::TYPE_SHIPPING) {
                                                                        return '-';
                                                                    }
                                                                    $due = intval($get('amount_due') ?? 0);
                                                                    $paid = (int) round(FormatHelper::parseRupiah($get('amount_paid') ?? 0));
                                                                    if ($paid <= 0) {
                                                                        return '-';
                                                                    }
                                                                    $adj = \App\Models\SupplierPaymentItem::resolveShippingAdjustment(
                                                                        \App\Models\SupplierPaymentItem::TYPE_SHIPPING,
                                                                        $due,
                                                                        $paid,
                                                                        (bool) ($get('is_final_settlement') ?? false)
                                                                    );
                                                                    if ($adj['adjustment_amount'] > 0) {
                                                                        return '+' . FormatHelper::rupiah($adj['adjustment_amount']) . ' (Tambah)';
                                                                    }
                                                                    if ($adj['adjustment_amount'] < 0) {
                                                                        return '-' . FormatHelper::rupiah(abs($adj['adjustment_amount'])) . ' (Kurang)';
                                                                    }

                                                                    return $paid === $due ? 'Pas (Lunas)' : 'Parsial';
                                                                }),
                                                        ]),

                                                        Checkbox::make('is_full_payment')
                                                            ->hiddenLabel()
                                                            ->dehydrated(false)
                                                            ->live()
                                                            ->extraFieldWrapperAttributes(['class' => 'flex justify-center'])
                                                            ->afterStateUpdated(function ($state, callable $set, $get): void {
                                                                $due = intval($get('amount_due') ?? 0);
                                                                if ($state && $due > 0) {
                                                                    $set('is_selected', true);
                                                                    $set('amount_paid', $due);
                                                                    if (($get('item_type') ?? null) === \App\Models\SupplierPaymentItem::TYPE_SHIPPING) {
                                                                        $set('is_final_settlement', true);
                                                                    }
                                                                } else {
                                                                    $set('is_selected', false);
                                                                    $set('amount_paid', 0);
                                                                    $set('is_final_settlement', false);
                                                                }
                                                            })
                                                            ->disabled(fn ($record) => $record !== null && $record->status !== 'draft'),

                                                        Hidden::make('purchase_transaction_id'),
                                                        Hidden::make('item_type')->default(\App\Models\SupplierPaymentItem::TYPE_PURCHASE),
                                                        Hidden::make('transaction_no'),
                                                        Hidden::make('invoice_number'),
                                                        Hidden::make('shipping_receipt_no'),
                                                        Hidden::make('transaction_date'),
                                                        Hidden::make('due_date'),
                                                        Hidden::make('grand_total'),
                                                        Hidden::make('amount_due'),
                                                    ])
                                                    ->columns(1)
                                                    ->extraAttributes([
                                                        'class' => 'sp-items-grid'
                                                    ])
                                                ])
                                                ->columnSpanFull()
                                                ->extraAttributes([
                                                    'style' => 'min-width: 1336px;'
                                                ])
                                                ->disabled(fn ($record) => $record !== null && $record->status !== 'draft'),
                                        ])
                                        ->extraAttributes([
                                            'class' => 'overflow-x-auto pb-4 sp-items-table-container',
                                            'style' => 'width: 100%;',
                                            'x-data' => '{}',
                                            'x-on:scroll' => "\$el.querySelectorAll('[data-frozen-header], [data-frozen-header-2]').forEach(function(el){ el.style.transform = 'translateX(' + \$el.scrollLeft + 'px)'; })",
                                        ]),
                                    ])
                                    ->columnSpanFull(),

                Section::make('Ringkasan Pembayaran')
                    ->schema([
                        Placeholder::make('payment_summary')
                            ->hiddenLabel()
                            ->content(function ($get) {
                                $items = $get('items') ?? [];
                                $totalOutstanding = 0;
                                $totalPayment = 0;
                                $totalSettled = 0;
                                $totalAdjustment = 0;

                                foreach ($items as $item) {
                                    $due = intval($item['amount_due'] ?? 0);
                                    $totalOutstanding += $due;
                                    if ($item['is_selected'] ?? false) {
                                        $paid = (int) round(FormatHelper::parseRupiah($item['amount_paid'] ?? 0));
                                        $type = $item['item_type'] ?? \App\Models\SupplierPaymentItem::TYPE_PURCHASE;
                                        $adj = \App\Models\SupplierPaymentItem::resolveShippingAdjustment(
                                            $type,
                                            $due,
                                            $paid,
                                            (bool) ($item['is_final_settlement'] ?? false)
                                        );
                                        $totalPayment += $paid;
                                        $totalAdjustment += $adj['adjustment_amount'];
                                        $totalSettled += max(0, $paid - $adj['adjustment_amount']);
                                    }
                                }

                                return view('backoffice.supplier-payments.summary-placeholder', [
                                    'totalOutstanding' => $totalOutstanding,
                                    'totalPayment' => $totalPayment,
                                    'totalSettled' => $totalSettled,
                                    'totalAdjustment' => $totalAdjustment,
                                ]);
                            })
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Get Supplier / Vendor dropdown options containing only parties with unpaid balance > 0 in the branch.
     *
     * @return array<int, string>
     */
    public static function getUnpaidSupplierOptions(?int $branchId = null, ?int $includeSupplierId = null): array
    {
        $ids = [];

        // 1. Standard unpaid purchase invoices (Kredit / Konsinyasi)
        $purchaseQuery = PurchaseTransaction::with(['supplierPaymentItems.supplierPayment', 'purchaseReturns'])
            ->whereIn('purchase_type', [PurchaseTransaction::TYPE_KREDIT, PurchaseTransaction::TYPE_KONSINYASI])
            ->where('status', 'posted');

        if ($branchId) {
            $purchaseQuery->where('branch_id', $branchId);
        }

        foreach ($purchaseQuery->get() as $pt) {
            if ($pt->supplier_id && $pt->getRemainingUnpaidAmount() > 0) {
                $ids[] = (int) $pt->supplier_id;
            }
        }

        // 2. Unpaid third-party shipping vendor payables
        $shippingQuery = PurchaseTransaction::with(['supplierPaymentItems.supplierPayment'])
            ->where('shipping_borne_by', 'third_party')
            ->whereNotNull('shipping_vendor_id')
            ->where('shipping_cost', '>', 0)
            ->where('status', 'posted');

        if ($branchId) {
            $shippingQuery->where('branch_id', $branchId);
        }

        foreach ($shippingQuery->get() as $pt) {
            if ($pt->shipping_vendor_id && $pt->getRemainingShippingUnpaidAmount() > 0) {
                $ids[] = (int) $pt->shipping_vendor_id;
            }
        }

        if ($includeSupplierId && $includeSupplierId > 0) {
            $ids[] = $includeSupplierId;
        }

        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }

        return Supplier::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get(['id', 'name', 'status'])
            ->mapWithKeys(fn (Supplier $s): array => [
                $s->id => $s->name . ' (' . ($s->isVendor() ? 'Vendor' : 'Supplier') . ')',
            ])
            ->all();
    }

    /**
     * Build unpaid purchase + third-party shipping payable rows for a given supplier/vendor.
     *
     * @param  array<int, string>  $excludeKeys  Composite keys "{type}:{pt_id}" already included
     * @return array<int, array<string, mixed>>
     */
    public static function buildUnpaidItems(int $supplierId, ?int $branchId = null, array $excludeKeys = []): array
    {
        $items = [];

        // 1. Standard unpaid purchase invoices (Kredit / Konsinyasi) where supplier_id = $supplierId
        $purchaseQuery = PurchaseTransaction::query()
            ->where('supplier_id', $supplierId)
            ->whereIn('purchase_type', [PurchaseTransaction::TYPE_KREDIT, PurchaseTransaction::TYPE_KONSINYASI])
            ->where('status', 'posted');

        if ($branchId) {
            $purchaseQuery->where('branch_id', $branchId);
        }

        foreach ($purchaseQuery->get() as $pt) {
            $key = \App\Models\SupplierPaymentItem::TYPE_PURCHASE . ':' . $pt->id;
            if (in_array($key, $excludeKeys, true)) {
                continue;
            }

            $remaining = $pt->getRemainingUnpaidAmount();
            if ($remaining <= 0) {
                continue;
            }

            $items[] = [
                'is_selected' => false,
                'purchase_transaction_id' => $pt->id,
                'item_type' => \App\Models\SupplierPaymentItem::TYPE_PURCHASE,
                'transaction_no' => $pt->transaction_no,
                'invoice_number' => $pt->invoice_number,
                'transaction_date' => $pt->transaction_date->format('Y-m-d'),
                'due_date' => $pt->due_date?->format('Y-m-d'),
                'grand_total' => $pt->grand_total,
                'amount_due' => $remaining,
                'amount_paid' => 0,
                'is_full_payment' => false,
            ];
        }

        // 2. Unpaid third-party shipping vendor payables where shipping_vendor_id = $supplierId
        $shippingQuery = PurchaseTransaction::query()
            ->where('shipping_borne_by', 'third_party')
            ->where('shipping_vendor_id', $supplierId)
            ->where('shipping_cost', '>', 0)
            ->where('status', 'posted');

        if ($branchId) {
            $shippingQuery->where('branch_id', $branchId);
        }

        foreach ($shippingQuery->get() as $pt) {
            $key = \App\Models\SupplierPaymentItem::TYPE_SHIPPING . ':' . $pt->id;
            if (in_array($key, $excludeKeys, true)) {
                continue;
            }

            $remainingShipping = $pt->getRemainingShippingUnpaidAmount();
            if ($remainingShipping <= 0) {
                continue;
            }

            $items[] = [
                'is_selected' => false,
                'purchase_transaction_id' => $pt->id,
                'item_type' => \App\Models\SupplierPaymentItem::TYPE_SHIPPING,
                'transaction_no' => $pt->transaction_no,
                'invoice_number' => $pt->invoice_number,
                'shipping_receipt_no' => $pt->shipping_receipt_no,
                'transaction_date' => $pt->transaction_date->format('Y-m-d'),
                'due_date' => $pt->due_date?->format('Y-m-d'),
                'grand_total' => (int) $pt->shipping_cost,
                'amount_due' => $remainingShipping,
                'amount_paid' => 0,
                'is_final_settlement' => false,
                'is_full_payment' => false,
            ];
        }

        return $items;
    }

    /**
     * Format existing SupplierPaymentItem rows for Edit/View modals.
     *
     * @return array{items: array<int, array<string, mixed>>, keys: array<int, string>}
     */
    public static function formatExistingItems(\App\Models\SupplierPayment $payment): array
    {
        $items = [];
        $keys = [];

        foreach ($payment->items as $item) {
            $pt = $item->purchaseTransaction;
            if (! $pt) {
                continue;
            }

            $type = $item->item_type ?: \App\Models\SupplierPaymentItem::TYPE_PURCHASE;
            $isShipping = $type === \App\Models\SupplierPaymentItem::TYPE_SHIPPING;
            $remaining = $isShipping ? $pt->getRemainingShippingUnpaidAmount() : $pt->getRemainingUnpaidAmount();

            $items[] = [
                'is_selected' => true,
                'purchase_transaction_id' => $item->purchase_transaction_id,
                'item_type' => $type,
                'transaction_no' => $pt->transaction_no,
                'invoice_number' => $pt->invoice_number,
                'shipping_receipt_no' => $pt->shipping_receipt_no,
                'transaction_date' => $pt->transaction_date->format('Y-m-d'),
                'due_date' => $pt->due_date?->format('Y-m-d'),
                'grand_total' => $isShipping ? (int) $pt->shipping_cost : (int) $pt->grand_total,
                'amount_due' => $remaining,
                'amount_paid' => (int) $item->amount_paid,
                'is_final_settlement' => (bool) $item->is_final_settlement,
                'is_full_payment' => $remaining > 0 && (int) $item->amount_paid === (int) $remaining,
            ];
            $keys[] = $type . ':' . $item->purchase_transaction_id;
        }

        return ['items' => $items, 'keys' => $keys];
    }
}

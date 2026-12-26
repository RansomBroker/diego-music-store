<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Sale;
use App\Helpers\PermissionHelper;
use App\Helpers\PosOtpHelper;
use App\Models\Branch;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class POSTransactions extends Component
{
    use WithPagination;

    // ── Search & Filter State ─────────────────────────────────────────────
    public string $search = '';
    public ?int $selectedBranchId = null;
    public string $selectedStatus = 'all';
    public array $selectedPaymentMethod = [];
    public string $fromDate = '';
    public string $toDate = '';

    // ── Table Sorting State ───────────────────────────────────────────────
    public string $sortField = 'invoice_date';
    public string $sortDirection = 'asc';
    public int $perPage = 15;

    // ── Details Modal State ───────────────────────────────────────────────
    public bool $showDetailsModal = false;
    public ?Sale $selectedSale = null;

    // ── Return Modal State ────────────────────────────────────────────────
    public bool $showReturnModal = false;
    public ?Sale $returnSale = null;
    public array $returnItems = [];
    public string $returnReason = '';

    // ── AR Settlement Modal State ─────────────────────────────────────────
    public bool $showSettlementModal = false;
    public ?Sale $settlementSale = null;
    public string $settlementDate = '';
    public ?int $settlementCustomerId = null;
    public ?int $settlementAccountId = null;
    public string $settlementPaymentMethod = 'Tunai';
    public string $settlementReference = '';
    public float $settlementAmount = 0;
    public string $settlementNote = '';

    // ── OTP & Delete Modal State ──────────────────────────────────────────
    public bool $showOtpActionModal = false;
    public string $otpActionType = '';
    public ?int $otpTargetSaleId = null;
    public string $otpTargetInvoice = '';
    public string $otpCode = '';
    public string $otpError = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'selectedBranchId' => ['except' => null],
        'selectedStatus' => ['except' => 'all'],
        'selectedPaymentMethod' => ['except' => []],
        'fromDate' => ['except' => ''],
        'toDate' => ['except' => ''],
    ];

    /**
     * Enforce this restriction on initial page loads and every Livewire request.
     */
    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.transactions.view'), 403);
    }

    private function resolveAuthorizedBranchId(): int
    {
        $allowedBranchIds = \App\Helpers\BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $requestedBranchId = (int) ($this->selectedBranchId ?? 0);
        $branchId = $requestedBranchId && in_array($requestedBranchId, $allowedBranchIds, true)
            ? $requestedBranchId
            : \App\Helpers\BranchHelper::getActiveBranchId();

        abort_unless(in_array($branchId, $allowedBranchIds, true), 403);
        $this->selectedBranchId = $branchId;

        return $branchId;
    }

    public function mount(): void
    {
        // Default date range is today
        $this->fromDate = now()->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');
        if (!$this->selectedBranchId) {
            $this->selectedBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updated($propertyName): void
    {
        if ($propertyName === 'settlementAmount') {
            $this->settlementAmount = \App\Helpers\FormatHelper::parseRupiah($this->settlementAmount);
        }
    }

    public function updatingSelectedBranchId(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedPaymentMethod(): void
    {
        $this->resetPage();
    }

    public function updatingFromDate(): void
    {
        $this->resetPage();
    }

    public function updatingToDate(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage($value): void
    {
        $this->perPage = (int) $value;
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        $allowedFields = ['invoice_date', 'created_at', 'invoice_number', 'grand_total'];
        if (! in_array($field, $allowedFields, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->selectedBranchId = null;
        $this->selectedStatus = 'all';
        $this->selectedPaymentMethod = [];
        $this->fromDate = now()->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');
        $this->resetPage();

        $this->dispatch('toast', [
            'type' => 'info',
            'message' => 'Filter transaksi berhasil direset.',
        ]);
    }

    public function showDetails(int $saleId): void
    {
        $this->selectedSale = Sale::with([
            'items.variant.product',
            'items.salesRep',
            'items.pricingTier',
            'payments.paymentMethod.parent',
            'saleCategory',
            'pricingTier',
            'customer.pricingTier',
            'salesRep',
            'creator',
            'cashSession.user',
            'branch',
            'salesQuotation',
        ])
            ->where('branch_id', $this->resolveAuthorizedBranchId())
            ->findOrFail($saleId);
        $this->showDetailsModal = true;
    }

    public function closeDetails(): void
    {
        $this->showDetailsModal = false;
        $this->selectedSale = null;
    }

    public function printReceipt(int $saleId): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), ['fo.pos.print', 'fo.transactions.view']), 403);
        Sale::query()->where('branch_id', $this->resolveAuthorizedBranchId())->findOrFail($saleId);
        $this->dispatch('print-receipt', saleId: $saleId);
    }

    public function requestEditSale(int $saleId)
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.edit_sale'), 403);

        $sale = Sale::query()
            ->where('branch_id', $this->resolveAuthorizedBranchId())
            ->findOrFail($saleId);

        if ($sale->status === 'cancelled') {
            Notification::make()
                ->title('Gagal')
                ->body('Tidak dapat mengedit transaksi yang sudah dibatalkan.')
                ->danger()
                ->send();
            return null;
        }

        if (! PosOtpHelper::requiresOtp(Auth::user())) {
            return $this->redirect('/pos?edit=' . $sale->id);
        }

        $this->otpActionType = 'edit_sale';
        $this->otpTargetSaleId = $sale->id;
        $this->otpTargetInvoice = (string) $sale->invoice_number;
        $this->otpCode = '';
        $this->otpError = '';
        $this->showOtpActionModal = true;

        return null;
    }

    public function confirmDeleteSale(int $saleId): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.transactions.delete'), 403);

        $sale = Sale::query()
            ->where('branch_id', $this->resolveAuthorizedBranchId())
            ->findOrFail($saleId);

        $this->otpActionType = 'delete_sale';
        $this->otpTargetSaleId = $sale->id;
        $this->otpTargetInvoice = (string) $sale->invoice_number;
        $this->otpCode = '';
        $this->otpError = '';
        $this->showOtpActionModal = true;
    }

    public function closeOtpActionModal(): void
    {
        $this->showOtpActionModal = false;
        $this->otpActionType = '';
        $this->otpTargetSaleId = null;
        $this->otpTargetInvoice = '';
        $this->otpCode = '';
        $this->otpError = '';
    }

    public function submitOtpAction()
    {
        $this->otpError = '';

        if (! $this->otpTargetSaleId || ! in_array($this->otpActionType, ['edit_sale', 'delete_sale'], true)) {
            $this->closeOtpActionModal();
            return null;
        }

        $user = Auth::user();
        $requiredPermission = $this->otpActionType === 'delete_sale'
            ? 'fo.transactions.delete'
            : 'fo.pos.edit_sale';

        abort_unless(PermissionHelper::can($user, $requiredPermission), 403);

        $sale = Sale::query()
            ->where('branch_id', $this->resolveAuthorizedBranchId())
            ->findOrFail($this->otpTargetSaleId);

        if (PosOtpHelper::requiresOtp($user)) {
            try {
                app(\App\Actions\PosOtp\VerifyPosActionOtp::class)->execute(
                    $this->otpCode,
                    $this->otpActionType,
                    $sale,
                    $user
                );
            } catch (\InvalidArgumentException $e) {
                $this->otpError = $e->getMessage();
                return null;
            }
        }

        if ($this->otpActionType === 'edit_sale') {
            PosOtpHelper::grantEditSaleSession($sale->id);
            $saleId = $sale->id;
            $this->closeOtpActionModal();
            return $this->redirect('/pos?edit=' . $saleId);
        }

        try {
            $invoiceNumber = $sale->invoice_number;
            app(\App\Actions\Sales\DeletePOSSale::class)->execute($sale);

            Notification::make()
                ->title('Transaksi Dihapus')
                ->body("Transaksi {$invoiceNumber} berhasil dihapus beserta mutasi stok dan jurnal terkait.")
                ->success()
                ->send();

            $this->dispatch('toast', [
                'type' => 'success',
                'message' => "Transaksi {$invoiceNumber} berhasil dihapus.",
            ]);

            if ($this->selectedSale && $this->selectedSale->id === $this->otpTargetSaleId) {
                $this->closeDetails();
            }

            $this->closeOtpActionModal();
            $this->resetPage();
        } catch (\Throwable $e) {
            $this->otpError = $e->getMessage();
            Notification::make()
                ->title('Gagal Menghapus Transaksi')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }

        return null;
    }

    public function startReturn(int $saleId): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.transactions.return'), 403);
        $sale = Sale::with(['items.variant.product', 'items.pricingTier', 'pricingTier', 'customer.pricingTier'])
            ->where('branch_id', $this->resolveAuthorizedBranchId())
            ->findOrFail($saleId);

        if ($sale->status === 'cancelled') {
            Notification::make()
                ->title('Gagal')
                ->body('Tidak dapat melakukan retur pada transaksi yang sudah dibatalkan.')
                ->danger()
                ->send();
            return;
        }

        $this->returnSale = $sale;
        $this->returnReason = '';
        $this->returnItems = [];

        foreach ($sale->items as $item) {
            $maxReturn = $item->available_qty_for_return;
            
            // Skip items that have already been fully returned
            if ($maxReturn <= 0) {
                continue;
            }

            $this->returnItems[$item->id] = [
                'name' => $item->variant->product->name . ' (' . $item->variant->name . ')',
                'qty' => 0, // start with 0 return quantity
                'max' => $maxReturn,
                'price' => $item->unit_price,
                'refund_per_unit' => intval(round($item->total_price / $item->quantity)),
                'returned_qty' => $item->returned_qty,
                'original_qty' => $item->quantity,
            ];
        }

        if (empty($this->returnItems)) {
            Notification::make()
                ->title('Informasi')
                ->body('Semua barang dalam transaksi ini sudah diretur.')
                ->info()
                ->send();
            return;
        }

        $this->showReturnModal = true;
    }

    public function cancelReturn(): void
    {
        $this->showReturnModal = false;
        $this->returnSale = null;
        $this->returnItems = [];
        $this->returnReason = '';
    }

    public function processReturn(): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.transactions.return'), 403);
        // Check active cash session
        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
        $activeSession = \App\Models\CashSession::where('branch_id', $activeBranchId)
            ->where('status', 'open')
            ->first();

        if (!$activeSession) {
            Notification::make()
                ->title('Gagal')
                ->body('Sesi kasir aktif tidak ditemukan. Silakan buka kasir terlebih dahulu.')
                ->danger()
                ->send();
            return;
        }

        $sale = Sale::query()->where('branch_id', $activeBranchId)->findOrFail($this->returnSale?->id);

        $returnPayload = [];
        foreach ($this->returnItems as $itemId => $item) {
            $qty = intval($item['qty'] ?? 0);
            if ($qty < 0) {
                Notification::make()
                    ->title('Validasi Gagal')
                    ->body('Jumlah retur tidak boleh negatif.')
                    ->danger()
                    ->send();
                return;
            }
            if ($qty > $item['max']) {
                Notification::make()
                    ->title('Validasi Gagal')
                    ->body("Jumlah retur untuk {$item['name']} melebihi sisa barang yang dapat diretur ({$item['max']}).")
                    ->danger()
                    ->send();
                return;
            }

            if ($qty > 0) {
                $returnPayload[] = [
                    'sale_item_id' => $itemId,
                    'quantity' => $qty,
                ];
            }
        }

        if (empty($returnPayload)) {
            Notification::make()
                ->title('Validasi Gagal')
                ->body('Pilih minimal satu barang dengan jumlah retur lebih besar dari 0.')
                ->danger()
                ->send();
            return;
        }

        try {
            $action = new \App\Actions\Sales\CreateSalesReturn();
            $action->execute([
                'sale_id' => $sale->id,
                'cash_session_id' => $activeSession->id,
                'reason' => $this->returnReason,
                'status' => 'posted',
                'items' => $returnPayload,
            ]);

            Notification::make()
                ->title('Sukses')
                ->body('Retur penjualan berhasil diproses.')
                ->success()
                ->send();

            $this->dispatch('toast', [
                'type' => 'success',
                'message' => 'Retur penjualan berhasil diproses.',
            ]);

            $this->cancelReturn();
            $this->resetPage();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Error')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function openSettlementModal(int $saleId): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.transactions.settle'), 403);
        $sale = Sale::with(['customer.pricingTier', 'pricingTier', 'items.pricingTier'])
            ->where('branch_id', $this->resolveAuthorizedBranchId())
            ->findOrFail($saleId);
        $this->settlementSale = $sale;
        $this->settlementDate = now()->format('Y-m-d');
        $this->settlementCustomerId = $sale->customer_id;
        $this->settlementPaymentMethod = 'Tunai';
        $this->settlementReference = '';
        $this->settlementNote = '';
        $this->settlementAmount = $sale->getPiutangAmount();
        
        $defaultAccount = \App\Helpers\AccountHelper::cashAndBankQuery($sale->branch_id)->first()
            ?? \App\Models\Account::where('is_active', true)
                ->where('classification', 'asset')
                ->where('is_header', false)
                ->orderBy('code')
                ->first();
        $this->settlementAccountId = $defaultAccount?->id;

        $this->showSettlementModal = true;
    }

    public function closeSettlementModal(): void
    {
        $this->showSettlementModal = false;
        $this->settlementSale = null;
    }

    public function processSettlement(): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.transactions.settle'), 403);
        if (!$this->settlementSale) {
            return;
        }

        if ($this->settlementAmount <= 0) {
            Notification::make()
                ->title('Validasi Gagal')
                ->body('Nominal pelunasan harus lebih besar dari 0.')
                ->danger()
                ->send();
            return;
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () {
                $branchId = $this->resolveAuthorizedBranchId();
                $sale = Sale::query()->where('branch_id', $branchId)->findOrFail($this->settlementSale?->id);

                app(\App\Actions\Sales\SettleCustomerReceivable::class)->execute($sale, [
                    'amount' => (float) $this->settlementAmount,
                    'account_id' => (int) $this->settlementAccountId,
                    'payment_method' => (string) $this->settlementPaymentMethod,
                    'payment_date' => $this->settlementDate ?: now()->toDateString(),
                    'payment_reference' => $this->settlementReference,
                    'user_id' => \Illuminate\Support\Facades\Auth::id(),
                ]);
            });

            Notification::make()
                ->title('Pelunasan Piutang Berhasil')
                ->body("Pelunasan piutang untuk transaksi {$this->settlementSale->invoice_number} berhasil diproses.")
                ->success()
                ->send();

            $this->dispatch('toast', [
                'type' => 'success',
                'message' => "Pelunasan piutang untuk transaksi {$this->settlementSale->invoice_number} berhasil diproses.",
            ]);

            $this->closeSettlementModal();
            $this->resetPage();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Error')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function render()
    {
        $branches = \App\Helpers\BranchHelper::getAllowedBranchesQuery()->get();
        $branchId = $this->resolveAuthorizedBranchId();
        $activeBranch = Branch::findOrFail($branchId);
        $selectedLogoUrl = ($activeBranch && !empty($activeBranch->logo_path))
            ? \Illuminate\Support\Facades\Storage::url($activeBranch->logo_path)
            : null;

        $selectedIds = array_values(array_unique(array_filter(
            $this->selectedPaymentMethod,
            fn ($value) => ctype_digit((string) $value)
        )));

        $selectedPaymentMethodsById = ! empty($selectedIds)
            ? \App\Models\PaymentMethod::with(['parent', 'children'])->whereIn('id', $selectedIds)->get()->keyBy('id')
            : collect();

        $sales = Sale::with([
            'customer.pricingTier',
            'pricingTier',
            'salesRep',
            'creator',
            'cashSession.user',
            'items.salesRep',
            'items.pricingTier',
            'payments.paymentMethod.parent',
            'saleCategory',
            'branch',
        ])
            ->where('branch_id', $branchId)
            ->where('is_operational_only', false)
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('invoice_number', 'like', "%{$this->search}%")
                      ->orWhereHas('customer', function ($c) {
                          $c->where('name', 'like', "%{$this->search}%");
                      })
                      ->orWhereHas('salesRep', function ($u) {
                          $u->where('name', 'like', "%{$this->search}%");
                      })
                      ->orWhereHas('cashSession.user', function ($u) {
                          $u->where('name', 'like', "%{$this->search}%");
                      })
                      ->orWhereHas('creator', function ($u) {
                          $u->where('name', 'like', "%{$this->search}%");
                      });
                });
            })
            ->when($this->selectedStatus !== 'all', function ($query) {
                $query->where('status', $this->selectedStatus);
            })
            ->when(!empty($this->selectedPaymentMethod), function ($query) use ($selectedPaymentMethodsById) {
                $query->where(function ($q) use ($selectedPaymentMethodsById) {
                    foreach ($this->selectedPaymentMethod as $selection) {
                        if (ctype_digit((string) $selection) && ($pm = $selectedPaymentMethodsById->get((int) $selection))) {
                            if ($pm->parent_id !== null) {
                                $q->orWhereHas('payments', fn ($p) => $p->where('payment_method_id', $pm->id))
                                    ->orWhere(function ($legacy) use ($pm) {
                                        $legacy->whereDoesntHave('payments')
                                            ->where(function ($textQ) use ($pm) {
                                                foreach ($pm->getLegacyFilterLabels() as $label) {
                                                    $textQ->orWhere('payment_method', 'like', "%{$label}%");
                                                }
                                            });
                                    });
                            } else {
                                $matchIds = collect([$pm->id])->merge($pm->children->pluck('id'))->unique()->all();
                                $q->orWhereHas('payments', fn ($p) => $p->whereIn('payment_method_id', $matchIds))
                                    ->orWhere(function ($legacy) use ($pm) {
                                        $legacy->whereDoesntHave('payments')
                                            ->where(function ($textQ) use ($pm) {
                                                foreach ($pm->getLegacyFilterLabels() as $label) {
                                                    $textQ->orWhere('payment_method', 'like', "%{$label}%");
                                                }
                                            });
                                    });
                            }
                        } else {
                            $methodText = (string) $selection;
                            $q->orWhere('payment_method', 'like', "%{$methodText}%")
                                ->orWhereHas('payments.paymentMethod', function ($pmQuery) use ($methodText) {
                                    $pmQuery->where('name', 'like', "%{$methodText}%")
                                        ->orWhereHas('parent', fn ($p) => $p->where('name', 'like', "%{$methodText}%"));
                                });
                        }
                    }
                });
            })
            ->when($this->fromDate, function ($query) {
                $query->whereDate('invoice_date', '>=', $this->fromDate);
            })
            ->when($this->toDate, function ($query) {
                $query->whereDate('invoice_date', '<=', $this->toDate);
            })
            ->when(
                $this->sortField === 'invoice_date',
                fn ($query) => $query
                    ->orderBy('invoice_date', $this->sortDirection)
                    ->orderBy('created_at', $this->sortDirection)
                    ->orderBy('id', $this->sortDirection),
                fn ($query) => $query->orderBy($this->sortField, $this->sortDirection)
            )
            ->paginate($this->perPage > 0 ? $this->perPage : 1000);

        $accounts = \App\Helpers\AccountHelper::cashAndBankQuery($branchId)->get();
        if ($accounts->isEmpty()) {
            $accounts = \App\Models\Account::where('is_active', true)
                ->where('classification', 'asset')
                ->where('is_header', false)
                ->orderBy('code')
                ->get();
        }

        $customers = \App\Models\Customer::query()
            ->whereIn('id', Sale::query()->where('branch_id', $branchId)->where('is_operational_only', false)->whereNotNull('customer_id')->distinct()->pluck('customer_id'))
            ->orderBy('name')->get();
        $paymentMethods = \App\Models\PaymentMethod::with(['parent', 'children' => fn ($q) => $q->where('is_active', true)])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $paymentMethodOptions = \App\Models\PaymentMethod::getFilterOptions();

        return view('livewire.pos-transactions', [
            'sales' => $sales,
            'branches' => $branches,
            'accounts' => $accounts,
            'customers' => $customers,
            'paymentMethods' => $paymentMethods,
            'paymentMethodOptions' => $paymentMethodOptions,
            'selectedLogoUrl' => $selectedLogoUrl,
        ])->layout('layouts.pos', ['title' => 'Daftar Transaksi — POS']);
    }
}

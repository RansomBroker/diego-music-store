<?php

namespace App\Livewire\Traits\POS;

use App\Helpers\PermissionHelper;
use App\Models\Customer;
use App\Models\PosHeldTransaction;
use App\Models\PricingTier;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

trait WithDraftTransactions
{
    private function resolveHeldTransactionBranchId(): int
    {
        if (!empty($this->selectedBranchId)) {
            return (int) $this->selectedBranchId;
        }

        $allowedBranchIds = \App\Helpers\BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')->map(fn ($id) => (int) $id)->all();
        $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
        if (!empty($allowedBranchIds) && !in_array($branchId, $allowedBranchIds, true)) {
            $branchId = $allowedBranchIds[0];
        }
        $this->selectedBranchId = (int) $branchId;
        return (int) $branchId;
    }

    public function getHeldTransactionsCountProperty(): int
    {
        if ($this->showHeldModal) {
            return $this->heldTransactions->count();
        }

        $userId = Auth::id();
        $branchId = $this->resolveHeldTransactionBranchId();

        return cache()->remember(
            PosHeldTransaction::countCacheKey($userId, $branchId),
            60,
            fn () => PosHeldTransaction::where('user_id', $userId)
                ->where('branch_id', $branchId)
                ->whereNotNull('cart_data')
                ->count()
        );
    }

    public function getHeldTransactionsProperty()
    {
        if (!$this->showHeldModal) {
            return collect();
        }

        return PosHeldTransaction::where('user_id', Auth::id())
            ->where('branch_id', $this->resolveHeldTransactionBranchId())
            ->whereNotNull('cart_data')
            ->orderBy('updated_at', 'desc')
            ->get();
    }

    public function openHeldTransactionsModal()
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.hold'), 403);
        $this->showHeldModal = true;
        $this->isHeldModalMandatory = false;
    }

    public function holdTransaction()
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.hold'), 403);
        if (empty($this->cart) && !$this->selectedCustomerId) {
            Notification::make()
                ->title('Keranjang Kosong')
                ->body('Tidak ada transaksi untuk ditunda.')
                ->warning()
                ->send();
            return;
        }

        $this->autoSaveDraft();
        $this->startNewTransaction();

        Notification::make()
            ->title('Transaksi Disimpan')
            ->body('Transaksi berhasil disimpan sebagai draft dan layar telah dikosongkan.')
            ->success()
            ->send();
    }

    public function restoreHeldTransaction($holdId)
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.hold'), 403);
        $held = PosHeldTransaction::query()
            ->where('user_id', Auth::id())
            ->where('branch_id', $this->resolveHeldTransactionBranchId())
            ->find($holdId);
        if (!$held) {
            Notification::make()
                ->title('Transaksi Tidak Ditemukan')
                ->body('Transaksi tunda tidak dapat ditemukan atau sudah dihapus.')
                ->danger()
                ->send();
            return;
        }

        $this->cart = $held->cart_data;
        $this->selectedCustomerId = $held->customer_id;
        $branchId = $this->resolveHeldTransactionBranchId();
        $this->selectedCustomerName = $held->customer_name ?? 'Umum / Walk-in';
        if ($held->customer_id) {
            $heldCust = Customer::with(['branchLoyalties' => fn ($q) => $q->where('branch_id', $branchId)])->find($held->customer_id);
            $this->customerPhone = $heldCust?->phone ?? '';
            $membership = $heldCust?->loyaltyForBranch($branchId);
            $this->isLoyaltyMember = $membership?->isCurrentlyActive() ?? false;
            $this->customerLoyaltyIsExpired = $membership?->isExpired() ?? false;
            $this->customerLoyaltyExpiresAt = $membership?->expires_at?->format('d/m/Y');
            $this->customerPoints = $this->isLoyaltyMember ? max(0, (int) $membership->points_balance) : 0;
        } else {
            $this->customerPhone = '';
            $this->isLoyaltyMember = false;
            $this->customerLoyaltyIsExpired = false;
            $this->customerLoyaltyExpiresAt = null;
            $this->customerPoints = 0;
        }
        if ($held->pricing_tier_id) {
            $this->selectedPricingTierId = PricingTier::resolveIdForBranch((int) $held->pricing_tier_id, $branchId) ?? $held->pricing_tier_id;
        } else {
            $cartTiers = collect($this->cart ?? [])->pluck('pricing_tier_id')->filter()->unique();
            $this->selectedPricingTierId = $cartTiers->count() > 1 ? 'custom' : $this->getDefaultRetailPricingTierId();
        }
        $this->redeemPoints = max(0, (int) ($held->redeem_points ?? 0));
        $this->usePoints = $this->redeemPoints > 0 || (bool) $held->use_points;
        $this->discountValue = $held->discount_value;
        $this->discountType = $held->discount_type ?? 'percent';

        $this->currentDraftId = $held->id;
        $this->showHeldModal = false;
        $this->clearComputedCartTotals();
        $this->syncCartStateToModal();

        Notification::make()
            ->title('Transaksi Dimuat')
            ->body('Transaksi tunda berhasil dimuat kembali ke keranjang.')
            ->success()
            ->send();
    }

    public function deleteHeldTransaction($holdId)
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.hold'), 403);
        $held = PosHeldTransaction::find($holdId);
        if ($held) {
            $held->delete();
        }

        Notification::make()
            ->title('Transaksi Dihapus')
            ->body('Transaksi tunda berhasil dihapus.')
            ->info()
            ->send();
    }

    public function reprintLastReceipt()
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.print'), 403);
        if (!$this->lastSaleId) {
            Notification::make()
                ->title('Tidak Ada Transaksi')
                ->body('Belum ada transaksi yang diselesaikan dalam sesi ini.')
                ->warning()
                ->send();
            return;
        }

        $this->dispatch('print-receipt', saleId: $this->lastSaleId);

        Notification::make()
            ->title('Mencetak Ulang Struk')
            ->body('Permintaan cetak ulang struk berhasil dikirim.')
            ->success()
            ->send();
    }

    public function printLastInvoice()
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.print'), 403);
        if (!$this->lastSaleId) {
            Notification::make()
                ->title('Tidak Ada Transaksi Terakhir')
                ->body('Belum ada transaksi yang diselesaikan dalam sesi ini.')
                ->warning()
                ->send();
            return;
        }

        $url = url('/pos/receipt/' . $this->lastSaleId . '?format=invoice');
        $this->dispatch('open-draft-bill', url: $url);

        Notification::make()
            ->title('Mencetak Invoice Terakhir')
            ->body('Invoice transaksi sebelumnya sedang dipersiapkan untuk dicetak.')
            ->success()
            ->send();
    }

    public function reprintLastInvoice()
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.print'), 403);
        $this->printLastInvoice();
    }

    public function printBill()
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.print'), 403);
        $this->printDraft('bill');
    }

    public function printDraft($format = 'bill')
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.print'), 403);
        $this->resolveHeldTransactionBranchId();
        if (! in_array($format, ['bill', 'large', 'tagihan'], true)) {
            return;
        }

        if (empty($this->cart)) {
            Notification::make()
                ->title('Keranjang Kosong')
                ->body('Tidak ada item untuk dicetak.')
                ->warning()
                ->send();
            return;
        }

        $data = base64_encode(json_encode([
            'invoice_number' => $this->previewInvoiceNumber ?: $this->getPreviewInvoiceNumberProperty(),
            'branch_id' => $this->selectedBranchId,
            'customer_id' => $this->selectedCustomerId,
            'customer_name' => $this->selectedCustomerName,
            'cart' => $this->cart,
            'discount_amount' => $this->discountAmount,
            'tax_amount' => $this->taxAmount,
            'grand_total' => $this->grandTotal,
            'use_points' => $this->usePoints,
            'redeem_points' => $this->effectiveRedeemPoints,
            'point_discount_amount' => $this->pointDiscountAmount,
        ]));

        $url = url('/pos/receipt-draft') . '?format=' . $format . '&data=' . urlencode($data);
        $this->dispatch('open-draft-bill', url: $url);

        $titles = [
            'bill' => 'Mencetak Bill Sementara',
            'large' => 'Mencetak Invoice',
            'penawaran' => 'Mencetak Penawaran',
            'tagihan' => 'Mencetak Tagihan',
        ];

        Notification::make()
            ->title($titles[$format] ?? 'Mencetak Bill')
            ->body('Draft sedang dipersiapkan untuk dicetak.')
            ->info()
            ->send();
    }

    public function autoSaveDraft()
    {
        if ($this->operationalMode ?? false) {
            return;
        }

        if (empty($this->cart) && !$this->selectedCustomerId) {
            if ($this->currentDraftId) {
                $branchId = $this->resolveHeldTransactionBranchId();
                PosHeldTransaction::query()
                    ->where('id', $this->currentDraftId)
                    ->where('user_id', Auth::id())
                    ->where('branch_id', $branchId)
                    ->delete();
                cache()->forget(PosHeldTransaction::countCacheKey(Auth::id(), $branchId));
                $this->currentDraftId = null;
                $this->lastSavedDraftHash = null;
            }
            return;
        }

        if (!$this->currentDraftId) {
            $this->currentDraftId = Str::uuid()->toString();
        }

        $currentStateHash = md5(json_encode([
            $this->cart,
            $this->selectedCustomerId,
            $this->discountValue,
            $this->discountType,
            $this->usePoints,
            $this->redeemPoints,
            $this->selectedPricingTierId,
        ]));

        if ($this->lastSavedDraftHash === $currentStateHash) {
            return;
        }
        $this->lastSavedDraftHash = $currentStateHash;

        $branchId = $this->resolveHeldTransactionBranchId();
        $held = PosHeldTransaction::query()
            ->where('id', $this->currentDraftId)
            ->where('user_id', Auth::id())
            ->where('branch_id', $branchId)
            ->first();

        if (!$held) {
            $held = new PosHeldTransaction();
            $held->id = Str::uuid()->toString();
            $this->currentDraftId = $held->id;
        }

        $held->fill([
            'branch_id' => $branchId,
            'user_id' => Auth::id(),
            'customer_id' => $this->selectedCustomerId,
            'customer_name' => $this->selectedCustomerName,
            'cart_data' => $this->cart,
            'discount_amount' => $this->discountAmount,
            'discount_type' => $this->discountType,
            'discount_value' => $this->discountValue,
            'use_points' => $this->usePoints,
            'redeem_points' => (int) $this->redeemPoints,
            'is_loyalty' => $this->isLoyaltyMember,
            'pricing_tier_id' => is_numeric($this->selectedPricingTierId) ? (int) $this->selectedPricingTierId : null,
        ]);
        $held->save();
    }
}

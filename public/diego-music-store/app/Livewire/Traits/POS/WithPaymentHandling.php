<?php

namespace App\Livewire\Traits\POS;

use App\Models\CashSession;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\SaleCategory;
use App\Models\PosHeldTransaction;
use App\Models\Voucher;
use App\Actions\Sales\CreatePOSSale;
use App\Actions\Sales\UpdatePOSSale;
use App\Helpers\CashRoundingHelper;
use App\Helpers\PermissionHelper;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;

trait WithPaymentHandling
{
    public function openPayment()
    {
        $requiredPerm = !empty($this->editingSaleId) ? 'fo.pos.edit_sale' : 'fo.pos.checkout';
        abort_unless(PermissionHelper::can(Auth::user(), $requiredPerm), 403);
        if (empty($this->cart)) {
            Notification::make()
                ->title('Keranjang Kosong')
                ->danger()
                ->send();
            return;
        }

        if ($this->operationalMode || $this->isAllOperationalCart) {
            $this->checkoutOtpMode = 'operational_only';
            $this->checkoutOtpCode = '';
            $this->checkoutOtpError = '';
            $this->operationalFormError = '';
            if (! $this->editingSaleId) {
                $this->operationalTypeSelection = '';
                $this->operationalPurpose = '';
                $this->operationalRecipient = '';
                $this->operationalNotes = trim((string) ($this->notes ?? ''));
            }
            $this->pendingCheckoutPayload = [];
            $this->pendingCheckoutSendWhatsApp = false;
            $this->showPaymentModal = false;
            $this->showCheckoutOtpModal = true;
            return;
        }
        
        $this->showPaymentModal = true;
    }

    public function closeCheckoutOtpModal(): void
    {
        $this->showCheckoutOtpModal = false;
        $this->checkoutOtpCode = '';
        $this->checkoutOtpError = '';
        $this->operationalFormError = '';
        $this->pendingCheckoutPayload = [];
        $this->pendingCheckoutSendWhatsApp = false;
    }

    public function confirmCheckoutOtp()
    {
        $requiredPerm = !empty($this->editingSaleId) ? 'fo.pos.edit_sale' : 'fo.pos.checkout';
        abort_unless(PermissionHelper::can(Auth::user(), $requiredPerm), 403);

        $isOpOnlyMode = $this->checkoutOtpMode === 'operational_only';
        $selectedOpType = '';
        if ($isOpOnlyMode) {
            $selectedOpType = trim((string) $this->operationalTypeSelection);
            $branchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;
            $resolvedType = $selectedOpType !== ''
                ? \App\Models\OperationalType::resolveByCodeForBranch($selectedOpType, $branchId)
                : null;
            if (! $resolvedType || ! $resolvedType->is_active) {
                $this->operationalFormError = 'Jenis operasional wajib dipilih.';
                return;
            }
            $this->operationalFormError = '';
        }

        $requiresOtp = \App\Helpers\PosOtpHelper::requiresOtp(Auth::user())
            && ($isOpOnlyMode || $this->hasOperationalItems || $this->hasFullManualDiscount || $this->hasRestrictedManualDiscount);

        $codeToPass = null;
        if ($requiresOtp) {
            try {
                app(\App\Actions\PosOtp\VerifyPosCheckoutOtp::class)->validateCode($this->checkoutOtpCode);
                $codeToPass = $this->checkoutOtpCode;
            } catch (\InvalidArgumentException $e) {
                $this->checkoutOtpError = $e->getMessage();
                return;
            }
        }

        $this->checkoutOtpError = '';
        $this->showCheckoutOtpModal = false;

        if ($isOpOnlyMode) {
            foreach ($this->cart as $vId => $cItem) {
                $this->cart[$vId]['operational_type'] = $selectedOpType;
            }
            $this->clearComputedCartTotals();

            return $this->executeCheckout([
                'selectedPaymentMethods' => [],
                'paymentAmounts' => [],
                'notes' => trim((string) $this->operationalNotes),
                'operational_purpose' => trim((string) $this->operationalPurpose) ?: null,
                'operational_recipient' => trim((string) $this->operationalRecipient) ?: null,
                'customerPhone' => $this->customerPhone ?? '',
                'isOperationalOnly' => true,
            ], false, $codeToPass, true);
        }

        $payload = $this->pendingCheckoutPayload;
        $sendWa = $this->pendingCheckoutSendWhatsApp;
        $this->pendingCheckoutPayload = [];
        $this->pendingCheckoutSendWhatsApp = false;

        return $this->executeCheckout($payload, $sendWa, $codeToPass, true);
    }

    #[On('close-payment-modal')]
    public function closePayment()
    {
        $this->showPaymentModal = false;
    }

    #[On('execute-checkout')]
    public function executeCheckout(array $paymentData, bool $sendWhatsApp = false, ?string $verifiedOtpCode = null, bool $otpAlreadyChecked = false)
    {
        $requiredPerm = !empty($this->editingSaleId) ? 'fo.pos.edit_sale' : 'fo.pos.checkout';
        abort_unless(PermissionHelper::can(Auth::user(), $requiredPerm), 403);

        $isOperationalOnly = $this->isAllOperationalCart || !empty($paymentData['isOperationalOnly']);

        if (! $otpAlreadyChecked && $this->requiresCheckoutOtp) {
            $this->pendingCheckoutPayload = $paymentData;
            $this->pendingCheckoutSendWhatsApp = $sendWhatsApp;
            $this->checkoutOtpMode = $isOperationalOnly ? 'operational_only' : 'payment_checkout';
            $this->checkoutOtpCode = '';
            $this->checkoutOtpError = '';
            $this->showPaymentModal = false;
            $this->showCheckoutOtpModal = true;
            return;
        }

        $selectedPaymentMethods = $isOperationalOnly ? [] : ($paymentData['selectedPaymentMethods'] ?? ['cash']);
        $paymentAmounts = $paymentData['paymentAmounts'] ?? [];
        $amountCash = $paymentData['amountCash'] ?? 0;
        $amountDebit = $paymentData['amountDebit'] ?? 0;
        $amountCredit = $paymentData['amountCredit'] ?? 0;
        $debitRef = $paymentData['debitRef'] ?? '';
        $paymentRefs = $paymentData['paymentRefs'] ?? [];
        $paymentSubMethods = $paymentData['paymentSubMethods'] ?? [];
        $notes = $paymentData['notes'] ?? '';
        $customerPhone = $paymentData['customerPhone'] ?? '';
        $appliedVoucherId = $paymentData['appliedVoucherId'] ?? null;

        $totalPaid = 0;
        foreach ($selectedPaymentMethods as $method) {
            $totalPaid += intval($paymentAmounts[$method] ?? ($method === 'cash' ? $amountCash : ($method === 'debit' ? $amountDebit : ($method === 'credit' ? $amountCredit : 0))));
        }

        $hasCredit = in_array('credit', $selectedPaymentMethods);
        $isPureCash = ! $isOperationalOnly && CashRoundingHelper::isPureCashPayment($selectedPaymentMethods);
        $roundingDirection = $isPureCash
            ? CashRoundingHelper::normalizeDirection($paymentData['roundingDirection'] ?? CashRoundingHelper::DEFAULT_DIRECTION)
            : 'none';
        $roundingUnit = CashRoundingHelper::normalizeUnit(
            isset($paymentData['roundingUnit']) ? (int) $paymentData['roundingUnit'] : CashRoundingHelper::DEFAULT_UNIT
        );
        $roundingAmount = $isPureCash
            ? CashRoundingHelper::calculate((int) $this->grandTotal, $roundingDirection, $roundingUnit)
            : 0;
        $effectiveGrandTotal = max(0, (int) $this->grandTotal + $roundingAmount);

        if (! $isOperationalOnly && ! $hasCredit) {
            if (in_array('cash', $selectedPaymentMethods)) {
                if ($totalPaid < $effectiveGrandTotal) {
                    Notification::make()
                        ->title('Jumlah Bayar Kurang')
                        ->body('Total pembayaran kurang dari total tagihan.')
                        ->danger()
                        ->send();
                    return;
                }
            } else {
                if ($totalPaid != $effectiveGrandTotal) {
                    Notification::make()
                        ->title('Jumlah Bayar Tidak Pas')
                        ->body('Pembayaran non-tunai harus pas dengan total tagihan: ' . number_format($effectiveGrandTotal, 0, ',', '.'))
                        ->danger()
                        ->send();
                    return;
                }
            }
        }

        try {
            $activeSession = CashSession::where('branch_id', $this->selectedBranchId)
                ->where('status', 'open')
                ->first();

            if (!$activeSession) {
                throw new \Exception('Sesi kasir aktif tidak ditemukan. Silakan buka sesi terlebih dahulu.');
            }

            $itemsData = [];
            foreach ($this->cart as $c) {
                $itemsData[] = [
                    'variant_id' => $c['variant_id'],
                    'qty' => $c['qty'],
                    'price' => $c['price'],
                    'discount_amount' => $c['discount_amount'] ?? 0,
                    'notes' => $c['notes'] ?? null,
                    'operational_type' => $c['operational_type'] ?? null,
                    'event_discount_applied' => ! empty($c['discount_event_name']),
                    'sales_rep_id' => $c['sales_rep_id'] ?? null,
                    'technician_id' => $c['technician_id'] ?? null,
                    'pricing_tier_id' => isset($c['pricing_tier_id']) && is_numeric($c['pricing_tier_id']) ? (int) $c['pricing_tier_id'] : null,
                ];
            }

            // Calculate points to redeem (actual deduction & ledger are handled atomically inside CreatePOSSale / UpdatePOSSale)
            $pointsToRedeem = (! $isOperationalOnly && $this->effectiveRedeemPoints > 0)
                ? (int) $this->effectiveRedeemPoints
                : 0;

            // Compile payments data for split payment support
            $paymentsData = [];
            $change = 0;
            $cashPaid = in_array('cash', $selectedPaymentMethods) ? intval($paymentAmounts['cash'] ?? $amountCash) : 0;
            if ($cashPaid > 0) {
                $change = max(0, $totalPaid - $effectiveGrandTotal);
                $netCash = $cashPaid - $change;
                if ($netCash > 0) {
                    $paymentsData[] = [
                        'method' => 'cash',
                        'amount' => $netCash,
                        'ref' => null
                    ];
                }
            }

            foreach ($selectedPaymentMethods as $method) {
                if ($method === 'cash') continue;
                
                $amount = intval($paymentAmounts[$method] ?? ($method === 'debit' ? $amountDebit : ($method === 'credit' ? $amountCredit : 0)));
                if ($amount > 0) {
                    $refValue = $paymentRefs[$method] ?? ($method === 'debit' ? $debitRef : null);
                    $subValue = $paymentSubMethods[$method] ?? null;

                    $paymentsData[] = [
                        'method' => $method,
                        'sub_method' => $subValue ?: null,
                        'amount' => $amount,
                        'ref' => $refValue ?: null,
                    ];
                }
            }

            // Compile human-readable payment method name (resolving grouped child/default providers)
            $methodNames = [];
            foreach ($selectedPaymentMethods as $m) {
                $amount = intval($paymentAmounts[$m] ?? ($m === 'cash' ? $amountCash : ($m === 'debit' ? $amountDebit : ($m === 'credit' ? $amountCredit : 0))));
                if ($amount > 0) {
                    $subValue = $paymentSubMethods[$m] ?? null;
                    $resolvedMethod = PaymentMethod::resolveForCheckout($m, $subValue);
                    if ($resolvedMethod) {
                        $methodNames[] = $resolvedMethod->formatCheckoutLabel();
                    } else {
                        $baseName = $m === 'cash' ? 'Tunai' : ($m === 'debit' ? 'Debit Card' : ($m === 'credit' ? 'Piutang' : ucfirst($m)));
                        if (!empty($subValue)) {
                            $baseName .= " - {$subValue}";
                        }
                        $methodNames[] = $baseName;
                    }
                }
            }
            $paymentMethodString = $isOperationalOnly
                ? 'Operasional'
                : (empty($methodNames) ? 'Tunai' : implode(' & ', $methodNames));

            $isEditing = !empty($this->editingSaleId);
            $salePricingTierId = is_numeric($this->selectedPricingTierId) ? (int) $this->selectedPricingTierId : null;

            if ($isEditing) {
                $editingSale = Sale::findOrFail($this->editingSaleId);
                $sale = app(UpdatePOSSale::class)->execute($editingSale, [
                    'customer_id' => $this->selectedCustomerId,
                    'sales_rep_id' => $this->selectedSalesRepId,
                    'invoice_date' => $this->invoiceDate,
                    'payment_method' => $paymentMethodString,
                    'payments' => $paymentsData,
                    'paid_amount' => $isOperationalOnly ? 0 : $totalPaid,
                    'change_amount' => $isOperationalOnly ? 0 : $change,
                    'discount_amount' => $isOperationalOnly ? 0 : $this->discountAmount,
                    'loyalty_points_redeemed' => $pointsToRedeem,
                    'tax_amount' => $isOperationalOnly ? 0 : $this->taxAmount,
                    'rounding_direction' => $isOperationalOnly ? 'none' : $roundingDirection,
                    'rounding_unit' => $roundingUnit,
                    'rounding_amount' => $isOperationalOnly ? 0 : $roundingAmount,
                    'items' => $itemsData,
                    'sale_category' => $this->saleCategory,
                    'pricing_tier_id' => $salePricingTierId,
                    'sales_quotation_id' => $this->sourceSalesQuotationId,
                    'service_order_id' => $this->sourceServiceOrderId,
                    'notes' => $notes,
                    'operational_purpose' => $paymentData['operational_purpose'] ?? null,
                    'operational_recipient' => $paymentData['operational_recipient'] ?? null,
                    'otp_code' => $verifiedOtpCode,
                ]);
            } else {
                $sale = app(CreatePOSSale::class)->execute([
                    'branch_id' => $this->selectedBranchId,
                    'cash_session_id' => $activeSession->id,
                    'customer_id' => $this->selectedCustomerId,
                    'sales_rep_id' => $this->selectedSalesRepId,
                    'invoice_date' => $this->invoiceDate,
                    'payment_method' => $paymentMethodString,
                    'payments' => $paymentsData,
                    'paid_amount' => $isOperationalOnly ? 0 : $totalPaid,
                    'change_amount' => $isOperationalOnly ? 0 : $change,
                    'discount_amount' => $isOperationalOnly ? 0 : $this->discountAmount,
                    'loyalty_points_redeemed' => $pointsToRedeem,
                    'tax_amount' => $isOperationalOnly ? 0 : $this->taxAmount,
                    'rounding_direction' => $isOperationalOnly ? 'none' : $roundingDirection,
                    'rounding_unit' => $roundingUnit,
                    'rounding_amount' => $isOperationalOnly ? 0 : $roundingAmount,
                    'items' => $itemsData,
                    'sale_category' => $this->saleCategory,
                    'pricing_tier_id' => $salePricingTierId,
                    'sales_quotation_id' => $this->sourceSalesQuotationId,
                    'service_order_id' => $this->sourceServiceOrderId,
                    'notes' => $notes,
                    'operational_purpose' => $paymentData['operational_purpose'] ?? null,
                    'operational_recipient' => $paymentData['operational_recipient'] ?? null,
                    'otp_code' => $verifiedOtpCode,
                ]);
            }

            // Increment used count for applied voucher
            if ($appliedVoucherId) {
                $voucher = Voucher::find($appliedVoucherId);
                if ($voucher) {
                    $voucher->increment('used_count');
                }
            }

            // Complete active on-duty sales session & return sales rep to the back of the queue upon payment
            if ($sale && $sale->sales_rep_id) {
                try {
                    $onDutyMember = \App\Models\SalesQueueMember::with(['user', 'currentDutyLog'])
                        ->where('branch_id', $this->selectedBranchId)
                        ->whereDate('date', now()->toDateString())
                        ->where('user_id', $sale->sales_rep_id)
                        ->where('status', 'on_duty')
                        ->first();

                    if ($onDutyMember) {
                        $existingClosing = (float) ($onDutyMember->currentDutyLog?->closing_amount ?? 0);
                        app(\App\Actions\SalesQueue\CompleteSalesDuty::class)->execute(
                            member: $onDutyMember,
                            saleId: $sale->id,
                            closingAmount: $existingClosing + $sale->grand_total,
                            notes: "Selesai otomatis setelah pembayaran invoice {$sale->invoice_number}"
                        );
                        $this->dispatch('sales-queue-updated');
                    } else {
                        $activeDutyLog = \App\Models\SalesDutyLog::where('user_id', $sale->sales_rep_id)
                            ->where('branch_id', $this->selectedBranchId)
                            ->where('status', 'serving')
                            ->latest()
                            ->first();

                        if ($activeDutyLog) {
                            $activeDutyLog->update([
                                'sale_id' => $sale->id,
                                'closing_amount' => $activeDutyLog->closing_amount + $sale->grand_total,
                            ]);
                        }
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Could not complete sales duty log for sale #{$sale->id}: " . $e->getMessage());
                }
            }

            $targetPhone = trim($customerPhone);

            // Reset POS State
            if ($this->currentDraftId) {
                PosHeldTransaction::where('id', $this->currentDraftId)->delete();
                cache()->forget(PosHeldTransaction::countCacheKey(Auth::id(), $this->selectedBranchId));
                $this->currentDraftId = null;
                $this->lastSavedDraftHash = null;
            }
            $this->editingSaleId = null;
            $this->sourceSalesQuotationId = null;
            $this->sourceSalesQuotationNumber = '';
            $this->sourceProspectName = '';
            $this->sourceServiceOrderId = null;
            $this->sourceServiceTicketCode = '';
            $this->sourceServiceDeviceName = '';
            $this->cart = [];
            $this->clearCustomer();
            $this->enableTax = false;
            $this->taxPercent = 11;
            $this->selectedSalesRepId = Auth::id();
            $this->selectedSalesRepName = Auth::user() ? Auth::user()->name : '';
            $this->salesSearch = '';
            $this->saleCategory = $this->getDefaultSaleCategoryName();
            $this->clearComputedCartTotals();
            $this->updatedSaleCategory();
            $this->invoiceDate = now()->format('Y-m-d');
            $this->showPaymentModal = false;
            $this->amountPaid = 0;
            $this->usePoints = false;
            $this->redeemPoints = 0;
            $this->syncCartStateToModal();
            
            // Refresh cached session sales total and notify wire:ignored header
            cache()->forget('pos_today_sales_' . $activeSession->id);
            $this->dispatch('pos-today-sales-updated', formatted: number_format($this->todaySalesTotal, 0, ',', '.'));

            // Dispatch print event for thermal receipt printing (skip thermal receipt for pure operational)
            $this->lastSaleId = $sale->id;
            if (! $sale->is_operational_only) {
                $this->dispatch('print-receipt', saleId: $sale->id);
            }

            $this->showCheckoutOtpModal = false;
            $this->checkoutOtpCode = '';
            $this->checkoutOtpError = '';
            $this->operationalTypeSelection = '';
            $this->operationalPurpose = '';
            $this->operationalRecipient = '';
            $this->operationalNotes = '';
            $this->operationalFormError = '';

            // Send WhatsApp receipt if requested and phone number is available
            if ($sendWhatsApp && !empty($targetPhone)) {
                $waResult = app(\App\Actions\Notification\SendWhatsAppReceipt::class)->execute($sale, $targetPhone);
                if ($waResult['success']) {
                    Notification::make()
                        ->title('Struk WhatsApp Terkirim')
                        ->body("Bukti struk {$sale->invoice_number} berhasil dikirim ke WhatsApp {$targetPhone}.")
                        ->success()
                        ->send();
                } else {
                    Notification::make()
                        ->title('Gagal Kirim WhatsApp')
                        ->body("Transaksi selesai & struk dicetak, tapi WhatsApp gagal: {$waResult['message']}")
                        ->warning()
                        ->send();
                }
            }

            if ($sale->is_operational_only) {
                Notification::make()
                    ->title('Transaksi Operasional Tersimpan')
                    ->body("Pengeluaran stok operasional {$sale->invoice_number} berhasil dicatat.")
                    ->actions([
                        \Filament\Actions\Action::make('print_operational')
                            ->label('Cetak Rincian Operasional')
                            ->url(route('pos.receipt.operational', $sale), shouldOpenInNewTab: true),
                    ])
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title($isEditing ? 'Transaksi Diperbarui' : 'Transaksi Sukses')
                    ->body($isEditing ? "Faktur {$sale->invoice_number} berhasil diperbarui." : "Faktur {$sale->invoice_number} berhasil dicatat.")
                    ->success()
                    ->send();
            }

            if ($isEditing) {
                return redirect()->to($sale->is_operational_only ? '/pos/reports/operational' : '/pos/transactions');
            }

        } catch (\Exception $e) {
            Log::error('POS Checkout Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            Notification::make()
                ->title('Gagal Checkout')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function cancelEdit()
    {
        $this->editingSaleId = null;
        $this->cart = [];
        $this->clearCustomer();
        $this->discountValue = 0;
        $this->enableTax = false;
        
        Notification::make()
            ->title('Edit Transaksi Dibatalkan')
            ->body('Keranjang belanja telah dikosongkan.')
            ->info()
            ->send();
            
        return redirect()->to('/pos');
    }

    public function startNewTransaction()
    {
        $this->showHeldModal = false;
        $this->isHeldModalMandatory = false;
        $this->editingSaleId = null;
        $this->currentDraftId = null;
        $this->lastSavedDraftHash = null;

        $this->resetCartState(deleteDraft: false, notify: false);
        $this->invoiceDate = now()->format('Y-m-d');
        $this->enableTax = false;
        $this->taxPercent = 11;
        $this->usePoints = false;
        $this->redeemPoints = 0;
        $this->updatePreviewInvoiceNumber();

        $this->currentDraftId = \Illuminate\Support\Str::uuid()->toString();
        $this->lastSavedDraftHash = null;
    }
}

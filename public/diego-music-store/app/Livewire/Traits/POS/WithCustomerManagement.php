<?php

namespace App\Livewire\Traits\POS;

use App\Actions\Customer\CreateCustomer;
use App\Helpers\PermissionHelper;
use App\Models\Customer;
use App\Models\PricingTier;
use App\Models\SaleCategory;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

trait WithCustomerManagement
{
    public function selectCustomer($id, $name, $isLoyalty = false)
    {
        $this->selectedCustomerId = $id;
        $this->selectedCustomerName = $name;
        $this->customerSearch = ''; // Clear search
        $this->discountValue = 0;
        $this->discountType = 'fixed';
        $this->usePoints = false;
        $this->redeemPoints = 0;

        $branchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;

        // Automatically set pricing tier, sale category, and branch-isolated loyalty state
        $customer = Customer::with([
            'saleCategory',
            'branchLoyalties' => fn ($q) => $q->when($branchId, fn ($sub) => $sub->where('branch_id', $branchId)),
        ])->find($id);

        if ($customer) {
            $membership = $customer->loyaltyForBranch($branchId);
            $this->isLoyaltyMember = $membership?->isCurrentlyActive() ?? false;
            $this->customerLoyaltyIsExpired = $membership?->isExpired() ?? false;
            $this->customerLoyaltyExpiresAt = $membership?->expires_at?->format('d/m/Y');
            $this->customerPoints = $this->isLoyaltyMember ? max(0, (int) $membership->points_balance) : 0;
            $this->customerPhone = $customer->phone ?? '';

            if ($customer->pricing_tier_id) {
                $this->selectedPricingTierId = PricingTier::resolveIdForBranch((int) $customer->pricing_tier_id, $branchId)
                    ?? $this->getDefaultRetailPricingTierId();
            } else {
                $this->selectedPricingTierId = $this->getDefaultRetailPricingTierId();
            }
            $resolvedCustomerCategory = $customer->sale_category_id
                ? (SaleCategory::resolveForBranch((int) $customer->sale_category_id, $branchId) ?? $customer->saleCategory)
                : $customer->saleCategory;
            if ($resolvedCustomerCategory) {
                $this->saleCategory = $resolvedCustomerCategory->name;
                $this->updatedSaleCategory();
            }
        } else {
            $this->isLoyaltyMember = false;
            $this->customerLoyaltyIsExpired = false;
            $this->customerLoyaltyExpiresAt = null;
            $this->customerPoints = 0;
            $this->selectedPricingTierId = $this->getDefaultRetailPricingTierId();
        }
        $this->updatedSelectedPricingTierId($this->selectedPricingTierId);
        $this->clearComputedCartTotals();
    }

    public function clearCustomer()
    {
        $this->selectedCustomerId = null;
        $this->selectedCustomerName = 'Umum / Walk-in';
        $this->customerPhone = '';
        $this->isLoyaltyMember = false;
        $this->customerLoyaltyIsExpired = false;
        $this->customerLoyaltyExpiresAt = null;
        $this->discountValue = 0;
        $this->discountType = 'fixed';
        $this->customerPoints = 0;
        $this->redeemPoints = 0;
        $this->usePoints = false;

        $this->selectedPricingTierId = $this->getDefaultRetailPricingTierId();
        $this->updatedSelectedPricingTierId($this->selectedPricingTierId);

        $this->saleCategory = $this->getDefaultSaleCategoryName();
        $this->updatedSaleCategory();
        $this->clearComputedCartTotals();
    }

    public function openCreateCustomerModal()
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.customers.create'), 403);
        $this->newCustomerName = $this->customerSearch;
        $this->newCustomerPhone = '';
        $this->newCustomerEmail = '';
        $this->newCustomerAddress = '';
        
        $this->newCustomerPricingTierId = $this->getDefaultRetailPricingTierId();
        $this->newCustomerSaleCategoryId = $this->saleCategories->firstWhere('name', $this->saleCategory)?->id;
        $this->newCustomerIsLoyaltyMember = false;
        $this->resetValidation();
        
        $this->showCreateCustomerModal = true;
    }

    public function createCustomer(CreateCustomer $createCustomerAction)
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.customers.create'), 403);
        $branchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;

        // Normalize empty strings to null so MySQL UNIQUE(phone) and nullable FK integers behave cleanly
        $this->newCustomerName = trim((string) $this->newCustomerName);
        $this->newCustomerPhone = trim((string) $this->newCustomerPhone) !== '' ? trim((string) $this->newCustomerPhone) : null;
        $this->newCustomerEmail = trim((string) $this->newCustomerEmail) !== '' ? trim((string) $this->newCustomerEmail) : null;
        $this->newCustomerAddress = trim((string) $this->newCustomerAddress) !== '' ? trim((string) $this->newCustomerAddress) : null;
        $this->newCustomerPricingTierId = filled($this->newCustomerPricingTierId) ? (int) $this->newCustomerPricingTierId : null;
        $this->newCustomerSaleCategoryId = filled($this->newCustomerSaleCategoryId) ? (int) $this->newCustomerSaleCategoryId : null;

        $this->validate([
            'newCustomerName' => 'required|string|max:255',
            'newCustomerPhone' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('customers', 'phone'),
            ],
            'newCustomerEmail' => 'nullable|email|max:255',
            'newCustomerAddress' => 'nullable|string|max:1000',
            'newCustomerPricingTierId' => [
                'nullable',
                Rule::exists('pricing_tiers', 'id')->when($branchId, fn ($r) => $r->where('branch_id', $branchId)),
            ],
            'newCustomerSaleCategoryId' => [
                'nullable',
                Rule::exists('sale_categories', 'id')->when($branchId, fn ($r) => $r->where('branch_id', $branchId)),
            ],
        ], [
            'newCustomerName.required' => 'Nama pelanggan wajib diisi.',
            'newCustomerPhone.unique' => 'Nomor telepon sudah terdaftar untuk pelanggan lain.',
            'newCustomerEmail.email' => 'Format email tidak valid.',
        ]);

        $customer = $createCustomerAction->execute([
            'name' => $this->newCustomerName,
            'phone' => $this->newCustomerPhone,
            'email' => $this->newCustomerEmail,
            'address' => $this->newCustomerAddress,
            'pricing_tier_id' => $this->newCustomerPricingTierId,
            'sale_category_id' => $this->newCustomerSaleCategoryId,
            'is_loyalty_member' => false,
            'loyalty_points' => 0,
        ]);

        Notification::make()
            ->title('Pelanggan Berhasil Didaftarkan')
            ->body("Pelanggan {$customer->name} telah berhasil disimpan dan terpilih.")
            ->success()
            ->send();

        cache()->forget('pos_default_customers_branch_' . ($branchId ?? 0) . '_' . $this->customerLimit);
        cache()->forget('pos_default_customers_' . $this->customerLimit);
        $this->selectCustomer($customer->id, $customer->name, false);
        $this->showCreateCustomerModal = false;
    }
}

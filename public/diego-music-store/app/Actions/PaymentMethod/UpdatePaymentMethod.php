<?php

namespace App\Actions\PaymentMethod;

use App\Models\PaymentMethod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdatePaymentMethod
{
    /**
     * Update an existing payment method.
     *
     * @param  PaymentMethod  $paymentMethod
     * @param  array  $data
     * @return PaymentMethod
     */
    public function execute(PaymentMethod $paymentMethod, array $data): PaymentMethod
    {
        return DB::transaction(function () use ($paymentMethod, $data) {
            $code = $data['code'] ?? $paymentMethod->code ?? Str::slug($data['name']);
            $hasChildren = $paymentMethod->children()->exists();

            $parentId = $hasChildren
                ? null
                : (array_key_exists('parent_id', $data)
                    ? (!empty($data['parent_id']) ? (int) $data['parent_id'] : null)
                    : $paymentMethod->parent_id);

            $isDefault = array_key_exists('is_default', $data)
                ? (bool) $data['is_default']
                : (bool) $paymentMethod->is_default;
            $isDefault = $parentId !== null && $isDefault;

            if ($isDefault) {
                PaymentMethod::query()
                    ->where('parent_id', $parentId)
                    ->whereKeyNot($paymentMethod->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            // Parent container that has children must never hold a direct COA
            $accountId = $hasChildren
                ? null
                : (array_key_exists('account_id', $data) ? $data['account_id'] : $paymentMethod->account_id);

            // Linking this method as a child turns the target parent into a container group -> clear parent's COA
            if ($parentId !== null) {
                PaymentMethod::query()
                    ->whereKey($parentId)
                    ->whereNotNull('account_id')
                    ->update(['account_id' => null]);
            }

            $quickAmounts = $parentId !== null
                ? null
                : (array_key_exists('quick_amounts', $data)
                    ? PaymentMethod::normalizeQuickAmounts(is_array($data['quick_amounts']) ? $data['quick_amounts'] : null)
                    : $paymentMethod->quick_amounts);

            $paymentMethod->update([
                'name' => $data['name'] ?? $paymentMethod->name,
                'code' => $code,
                'parent_id' => $parentId,
                'account_id' => $accountId,
                'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $paymentMethod->is_active,
                'is_default' => $isDefault,
                'quick_amounts' => $quickAmounts,
            ]);

            return $paymentMethod;
        });
    }
}

<?php

namespace App\Actions\Service;

use App\Models\ServiceOrder;
use App\Models\ServiceOrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;

class UpdateServiceOrderStatus
{
    /**
     * Execute Service Order status & details update.
     *
     * @param ServiceOrder $serviceOrder
     * @param array $data
     * @return ServiceOrder
     */
    public static function execute(ServiceOrder $serviceOrder, array $data): ServiceOrder
    {
        $user = Auth::user();
        abort_unless($user, 403);
        \App\Helpers\PermissionHelper::enforceActionPermission($user, 'fo.service.edit');
        abort_unless(\App\Helpers\BranchHelper::getAllowedBranchesQuery()
            ->where('branches.id', $serviceOrder->branch_id)->exists(), 403);

        if (isset($data['technician_id']) && $data['technician_id']) {
            $branchId = (int) $serviceOrder->branch_id;
            abort_unless(User::query()->whereKey($data['technician_id'])
                ->where('is_active', true)
                ->where(function ($q) use ($branchId): void {
                    $q->whereHas('roles', fn ($r) => $r->whereRaw('LOWER(name) = ?', ['owner']))
                        ->orWhereHas('employee', fn ($e) => $e->where('branch_id', $branchId))
                        ->orWhereHas('branches', fn ($b) => $b->where('branches.id', $branchId));
                })
                ->exists(), 403);
        }

        DB::transaction(function () use ($serviceOrder, $data) {
            $updateData = [];

            if (isset($data['status'])) {
                $updateData['status'] = $data['status'];
                if (in_array($data['status'], ['completed', 'picked_up']) && empty($serviceOrder->completion_date)) {
                    $updateData['completion_date'] = Carbon::now();
                }
            }

            if (array_key_exists('technician_id', $data)) {
                $updateData['technician_id'] = ! empty($data['technician_id']) ? (int) $data['technician_id'] : null;
            }

            if (array_key_exists('technician_name', $data)) {
                $updateData['technician_name'] = filled($data['technician_name']) ? trim((string) $data['technician_name']) : null;
            }

            if (array_key_exists('device_name', $data) && filled($data['device_name'])) {
                $updateData['device_name'] = trim((string) $data['device_name']);
            }

            if (isset($data['serial_number'])) {
                $updateData['serial_number'] = $data['serial_number'];
            }

            if (isset($data['complaint'])) {
                $updateData['complaint'] = $data['complaint'];
            }

            if (isset($data['notes'])) {
                $updateData['notes'] = $data['notes'];
            }

            if (array_key_exists('estimated_cost', $data)) {
                $updateData['estimated_cost'] = max(0, floatval($data['estimated_cost'] ?? 0));
            }

            if (array_key_exists('items', $data) && is_array($data['items'])) {
                $serviceOrder->items()->delete();
                $itemsTotal = 0;

                foreach ($data['items'] as $row) {
                    $qty = max(1, (int) ($row['quantity'] ?? 1));
                    $unitPrice = max(0, (int) ($row['unit_price'] ?? 0));
                    $discount = max(0, (int) ($row['discount_amount'] ?? 0));
                    $subtotal = max(0, ($unitPrice * $qty) - $discount);
                    $itemsTotal += $subtotal;

                    ServiceOrderItem::create([
                        'service_order_id' => $serviceOrder->id,
                        'product_variant_id' => ! empty($row['product_variant_id']) ? (int) $row['product_variant_id'] : null,
                        'item_name' => trim((string) ($row['item_name'] ?? 'Item Service')) ?: 'Item Service',
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'discount_amount' => $discount,
                        'subtotal' => $subtotal,
                        'notes' => filled($row['notes'] ?? null) ? trim((string) $row['notes']) : null,
                        'technician_id' => ! empty($row['technician_id']) ? (int) $row['technician_id'] : null,
                        'technician_name' => filled($row['technician_name'] ?? null) ? trim((string) $row['technician_name']) : null,
                    ]);
                }

                $resolvedEstimated = $updateData['estimated_cost'] ?? floatval($serviceOrder->estimated_cost);
                $updateData['total_cost'] = $itemsTotal > 0 ? floatval($itemsTotal) : $resolvedEstimated;
            } elseif (isset($data['additional_charges'])) {
                $updateData['additional_charges'] = $data['additional_charges'];

                // Calculate total cost (legacy compatibility)
                $additionalSum = 0;
                if (is_array($data['additional_charges'])) {
                    foreach ($data['additional_charges'] as $chg) {
                        $additionalSum += floatval($chg['amount'] ?? 0);
                    }
                }
                $resolvedEstimated = $updateData['estimated_cost'] ?? floatval($serviceOrder->estimated_cost);
                $updateData['total_cost'] = $resolvedEstimated + $additionalSum;
            } elseif (array_key_exists('estimated_cost', $data) && $serviceOrder->items()->count() === 0) {
                $updateData['total_cost'] = $updateData['estimated_cost'];
            }

            $serviceOrder->update($updateData);
        });

        return $serviceOrder->fresh(['items', 'technician']);
    }
}

<?php

namespace App\Actions\Service;

use App\Helpers\BranchHelper;
use App\Models\Customer;
use App\Models\ProductVariant;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateServiceOrderFromCart
{
    /**
     * Simpan transaksi POS yang mengandung item jasa sebagai 1 tiket ServiceOrder (service inap)
     * beserta rincian item di service_order_items tanpa membuat Sale (belum bayar).
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): ServiceOrder
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $branchId = (int) ($data['branch_id'] ?? BranchHelper::getActiveBranchId());
        abort_unless(
            BranchHelper::getAllowedBranchesQuery()->where('branches.id', $branchId)->exists(),
            403
        );

        $deviceName = trim((string) ($data['device_name'] ?? ''));
        if ($deviceName === '') {
            throw new InvalidArgumentException('Nama alat/barang yang diservice wajib diisi.');
        }

        $items = $data['items'] ?? [];
        if (empty($items) || ! is_array($items)) {
            throw new InvalidArgumentException('Keranjang service tidak boleh kosong.');
        }

        $technicianId = ! empty($data['technician_id']) ? (int) $data['technician_id'] : null;
        $technicianName = filled($data['technician_name'] ?? null) ? trim((string) $data['technician_name']) : null;

        if ($technicianId) {
            abort_unless(
                User::query()
                    ->whereKey($technicianId)
                    ->where('is_active', true)
                    ->where(function ($q) use ($branchId): void {
                        $q->whereHas('roles', fn ($r) => $r->whereRaw('LOWER(name) = ?', ['owner']))
                            ->orWhereHas('employee', fn ($e) => $e->where('branch_id', $branchId))
                            ->orWhereHas('branches', fn ($b) => $b->where('branches.id', $branchId));
                    })
                    ->exists(),
                403
            );
        }

        return DB::transaction(function () use ($data, $user, $branchId, $deviceName, $items, $technicianId, $technicianName): ServiceOrder {
            $variantIds = collect($items)
                ->pluck('product_variant_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $variants = ProductVariant::with('product')
                ->whereIn('id', $variantIds)
                ->get()
                ->keyBy('id');

            $hasServiceItem = false;
            $preparedItems = [];
            $totalEstimated = 0;

            foreach ($items as $rawItem) {
                $variantId = ! empty($rawItem['product_variant_id']) ? (int) $rawItem['product_variant_id'] : null;
                $variant = $variantId ? $variants->get($variantId) : null;
                $type = (string) ($rawItem['type'] ?? $variant?->product?->type ?? 'physical');
                if ($type === 'service' || ($variant?->product?->isService() ?? false)) {
                    $hasServiceItem = true;
                }

                $qty = max(1, (int) ($rawItem['quantity'] ?? $rawItem['qty'] ?? 1));
                $unitPrice = max(0, (int) ($rawItem['unit_price'] ?? $rawItem['price'] ?? 0));
                $discountAmount = max(0, (int) ($rawItem['discount_amount'] ?? 0));
                $subtotal = max(0, ($unitPrice * $qty) - $discountAmount);
                $totalEstimated += $subtotal;

                $itemTechId = ! empty($rawItem['technician_id']) ? (int) $rawItem['technician_id'] : null;
                $itemTechName = filled($rawItem['technician_name'] ?? null) ? trim((string) $rawItem['technician_name']) : null;

                $itemName = trim((string) ($rawItem['item_name'] ?? $rawItem['name'] ?? ''));
                if ($itemName === '' && $variant) {
                    $itemName = $variant->product?->name . ($variant->name ? " ({$variant->name})" : '');
                }

                $preparedItems[] = [
                    'product_variant_id' => $variantId,
                    'item_name' => $itemName !== '' ? $itemName : 'Item Service',
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $discountAmount,
                    'subtotal' => $subtotal,
                    'notes' => filled($rawItem['notes'] ?? null) ? trim((string) $rawItem['notes']) : null,
                    'technician_id' => $itemTechId,
                    'technician_name' => $itemTechName,
                ];
            }

            if (! $hasServiceItem) {
                throw new InvalidArgumentException('Simpan sebagai Service hanya tersedia jika terdapat minimal 1 item jasa/service di keranjang.');
            }

            $customerId = ! empty($data['customer_id']) ? (int) $data['customer_id'] : null;
            $customerName = trim((string) ($data['customer_name'] ?? ''));
            $customerPhone = filled($data['customer_phone'] ?? null) ? trim((string) $data['customer_phone']) : null;

            if ($customerId) {
                $existingCustomer = Customer::find($customerId);
                if ($existingCustomer) {
                    if ($customerName === '') {
                        $customerName = $existingCustomer->name;
                    }
                    if ($customerPhone === null && filled($existingCustomer->phone)) {
                        $customerPhone = $existingCustomer->phone;
                    }
                } else {
                    $customerId = null;
                }
            } elseif (! empty($data['create_customer']) && $customerName !== '') {
                $createdCustomer = Customer::create([
                    'name' => $customerName,
                    'phone' => $customerPhone,
                    'pricing_tier_id' => ! empty($data['pricing_tier_id']) && is_numeric($data['pricing_tier_id']) ? (int) $data['pricing_tier_id'] : null,
                    'sale_category_id' => ! empty($data['sale_category_id']) ? (int) $data['sale_category_id'] : null,
                ]);
                $customerId = $createdCustomer->id;
            }

            if ($customerName === '') {
                $customerName = 'Pelanggan Umum';
            }

            $datePrefix = Carbon::now()->format('Ymd');
            $seq = ServiceOrder::whereDate('created_at', Carbon::today())->count() + 1;
            do {
                $ticketCode = sprintf('SVC-%s-%04d', $datePrefix, $seq);
                $seq++;
            } while (ServiceOrder::where('ticket_code', $ticketCode)->exists());

            $resolvedEstimated = array_key_exists('estimated_cost', $data) && $data['estimated_cost'] !== null
                ? max(0, floatval($data['estimated_cost']))
                : floatval($totalEstimated);

            $serviceOrder = ServiceOrder::create([
                'ticket_code' => $ticketCode,
                'sale_id' => null,
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'device_name' => $deviceName,
                'serial_number' => filled($data['serial_number'] ?? null) ? trim((string) $data['serial_number']) : null,
                'complaint' => filled($data['complaint'] ?? null) ? trim((string) $data['complaint']) : 'Service inap dari Kasir POS',
                'technician_id' => $technicianId,
                'technician_name' => $technicianName,
                'status' => 'received',
                'estimated_cost' => $resolvedEstimated,
                'total_cost' => floatval($totalEstimated > 0 ? $totalEstimated : $resolvedEstimated),
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'created_by' => $user->id,
            ]);

            foreach ($preparedItems as $itemRow) {
                ServiceOrderItem::create([
                    'service_order_id' => $serviceOrder->id,
                    ...$itemRow,
                ]);
            }

            return $serviceOrder->load(['branch', 'customer', 'technician', 'items']);
        });
    }
}


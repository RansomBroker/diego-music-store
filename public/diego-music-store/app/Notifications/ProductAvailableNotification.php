<?php

namespace App\Notifications;

use App\Models\ProductVariant;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProductAvailableNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ProductVariant $variant,
        public ?int $branchId = null,
        public ?string $displayName = null,
        public ?string $branchSku = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $product = $this->variant->product;
        $name = $this->displayName
            ?: trim(($product?->name ?? 'Produk') . ($this->variant->name && $this->variant->name !== 'Default' ? ' - ' . $this->variant->name : ''));
        $sku = $this->branchSku ?: $this->variant->sku;

        return [
            'type' => 'produk',
            'title' => 'Produk Tersedia',
            'message' => 'Produk tersedia: "' . $name . '"' . ($sku ? " ({$sku})" : ''),
            'product_id' => $this->variant->product_id,
            'product_variant_id' => $this->variant->id,
            'branch_id' => $this->branchId,
            'action_url' => '/pos/catalog?search=' . urlencode((string) ($sku ?: $name)),
        ];
    }
}


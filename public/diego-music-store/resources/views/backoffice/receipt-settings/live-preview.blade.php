@php
    $branch = $branchId ? \App\Models\Branch::find($branchId) : null;
    $selectedLogoUrl = ($branch && ! empty($branch->logo_path))
        ? \App\Helpers\ReceiptFormatterHelper::resolveTrimmedLogoUrl($branch->logo_path)
        : null;
    $fallbackStoreName = $store_display_name ?: ($branch?->store_name ?: ($branch?->name ?: 'Diego Music Store'));
    $resolvedBranchName = $branch?->name ?: 'Cabang Utama';
    $resolvedPhone = $branch?->phone ?: '08123456789';
    $normalizedCats = \App\Models\ReceiptSetting::normalizeCategorySettings(
        isset($category_settings) && is_array($category_settings) ? $category_settings : null,
        $paper_width ?? '80mm',
        [
            'store_display_name' => $store_display_name ?? '',
            'header_text' => $header_text ?? '',
            'footer_text' => $footer_text ?? '',
            'invoice_footer_notes' => $invoice_footer_notes ?? '',
            'show_logo' => $show_logo ?? true,
            'show_customer' => $show_customer ?? true,
            'show_cashier' => $show_cashier ?? true,
            'show_tax_details' => $show_tax_details ?? true,
        ]
    );
    $initialPreviewMode = isset($activeCategory) && array_key_exists($activeCategory, \App\Models\ReceiptSetting::CATEGORIES)
        ? $activeCategory
        : 'struk';

    $resolveCat = static function (string $key) use ($normalizedCats, $fallbackStoreName, $selectedLogoUrl): array {
        $cfg = $normalizedCats[$key] ?? $normalizedCats['struk'];
        $footerText = (string) ($cfg['footer_text'] ?? '');
        $showLogo = (bool) ($cfg['show_logo'] ?? true);
        $configuredName = trim((string) ($cfg['store_display_name'] ?? ''));
        $storeName = $configuredName !== ''
            ? $configuredName
            : (($showLogo && $selectedLogoUrl) ? null : $fallbackStoreName);

        return [
            'paper_width' => $cfg['paper_width'] ?? '80mm',
            'logo_size' => (int) ($cfg['logo_size'] ?? 44),
            'store_name' => $storeName,
            'header_text' => (string) ($cfg['header_text'] ?? ''),
            'footer_text' => $footerText,
            'resolved_footer' => filled($footerText) ? $footerText : 'Terima Kasih atas Kunjungan Anda.',
            'invoice_footer_notes' => (string) ($cfg['invoice_footer_notes'] ?? ''),
            'show_logo' => $showLogo,
            'show_customer' => (bool) ($cfg['show_customer'] ?? true),
            'show_cashier' => (bool) ($cfg['show_cashier'] ?? true),
            'show_tax_details' => (bool) ($cfg['show_tax_details'] ?? true),
        ];
    };

    $struk = $resolveCat('struk');
    $bill = $resolveCat('bill');
    $invoice = $resolveCat('invoice');
    $penawaran = $resolveCat('penawaran');
    $barcode = \App\Models\ReceiptSetting::normalizeBarcodeSettings($normalizedCats['barcode'] ?? null);

    $widthStyleFor = static fn (string $pw): string => match ($pw) {
        '58mm' => 'width: 240px;',
        '80mm' => 'width: 310px;',
        'A5' => 'width: 100%; max-width: 360px;',
        default => 'width: 100%; max-width: 440px;',
    };

    $syncMethod = $syncCategoryMethod ?? null;
    $syncState = $syncCategoryState ?? null;
    $clickHandlerFor = static function (string $mode) use ($syncMethod, $syncState): string {
        $js = "previewMode = '{$mode}';";
        if (! empty($syncMethod)) {
            $js .= " if (typeof \$wire !== 'undefined') { \$wire.{$syncMethod}('{$mode}'); }";
        } elseif (! empty($syncState)) {
            $js .= " if (typeof \$wire !== 'undefined') { \$wire.set('{$syncState}', '{$mode}'); }";
        }

        return $js;
    };
@endphp

<div wire:key="live-preview-{{ $initialPreviewMode }}" x-data="{ previewMode: '{{ $initialPreviewMode }}' }" class="space-y-3">
    <!-- Mode Switcher: Struk / Tagihan (Bill) / Invoice / Penawaran (synced with Left Form) -->
    <div class="flex flex-wrap items-center justify-center gap-1.5 p-1 bg-slate-100 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
        <button
            type="button"
            x-on:click="{{ $clickHandlerFor('struk') }}"
            :class="previewMode === 'struk'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-600 dark:text-slate-300 hover:bg-white/80 dark:hover:bg-slate-700/60'"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer"
        >
            Struk ({{ $struk['paper_width'] }})
        </button>
        <button
            type="button"
            x-on:click="{{ $clickHandlerFor('bill') }}"
            :class="previewMode === 'bill'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-600 dark:text-slate-300 hover:bg-white/80 dark:hover:bg-slate-700/60'"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer"
        >
            Tagihan ({{ $bill['paper_width'] }})
        </button>
        <button
            type="button"
            x-on:click="{{ $clickHandlerFor('invoice') }}"
            :class="previewMode === 'invoice'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-600 dark:text-slate-300 hover:bg-white/80 dark:hover:bg-slate-700/60'"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer"
        >
            Invoice ({{ $invoice['paper_width'] }})
        </button>
        <button
            type="button"
            x-on:click="{{ $clickHandlerFor('penawaran') }}"
            :class="previewMode === 'penawaran'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-600 dark:text-slate-300 hover:bg-white/80 dark:hover:bg-slate-700/60'"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer"
        >
            Penawaran ({{ $penawaran['paper_width'] }})
        </button>
        <button
            type="button"
            x-on:click="{{ $clickHandlerFor('barcode') }}"
            :class="previewMode === 'barcode'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-600 dark:text-slate-300 hover:bg-white/80 dark:hover:bg-slate-700/60'"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer"
        >
            Barcode ({{ $barcode['label_width'] }}x{{ $barcode['label_height'] }}mm)
        </button>
    </div>

    <div class="overflow-x-auto pb-2">
        <!-- 1. PREVIEW STRUK THERMAL -->
        <div x-show="previewMode === 'struk'" style="{{ $widthStyleFor($struk['paper_width']) }}" class="bg-white text-slate-900 font-sans text-xs p-3.5 shadow-md rounded-lg border border-slate-200 mx-auto space-y-1.5 select-none leading-tight">
            <div class="w-full text-center border-b border-dashed border-gray-800 pb-1.5 space-y-0.5">
                @if ($struk['show_logo'] && $selectedLogoUrl)
                    <div class="mx-auto rounded overflow-hidden mb-0.5 flex items-center justify-center" style="height: {{ $struk['logo_size'] }}px;">
                        <img src="{{ $selectedLogoUrl }}" alt="Logo" style="max-height: {{ $struk['logo_size'] }}px; max-width: 100%;" class="object-contain">
                    </div>
                @endif
                @if (filled($struk['store_name']))
                    <div class="font-bold text-sm uppercase">{{ $struk['store_name'] }}</div>
                @endif
                @if (! empty($struk['header_text']))
                    <div class="text-[10px] text-gray-600 italic">{!! nl2br(e($struk['header_text'])) !!}</div>
                @endif
                @if ($branch?->address)
                    <div class="text-[10px] text-gray-600">{{ $branch->address }}</div>
                @endif
                <div class="text-[10px]">Telp: {{ $resolvedPhone }}</div>
            </div>

            <div class="space-y-0.5 text-[11px] border-b border-dashed border-gray-800 pb-1.5">
                <div class="flex justify-between gap-2">
                    <span class="shrink-0">No:</span>
                    <span class="font-bold text-right">INV/20261127/0001</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="shrink-0">Tanggal:</span>
                    <span class="text-right whitespace-nowrap">{{ now()->format('d/m/Y H:i') }}</span>
                </div>
                @if ($struk['show_cashier'])
                    <div class="flex justify-between gap-2">
                        <span class="shrink-0">Kasir:</span>
                        <span class="text-right">{{ auth()->user()?->name ?: 'Kasir' }}</span>
                    </div>
                @endif
                @if ($struk['show_customer'])
                    <div class="flex justify-between gap-2">
                        <span class="shrink-0">Pelanggan:</span>
                        <span class="text-right">Budi Santoso</span>
                    </div>
                @endif
            </div>

            <div class="space-y-1 text-[11px] border-b border-dashed border-gray-800 pb-1.5">
                <div>Gitar Akustik Yamaha F310</div>
                <div class="flex justify-between gap-2">
                    <span class="whitespace-nowrap">1 x Rp 1.750.000</span>
                    <span class="whitespace-nowrap font-semibold">Rp 1.750.000</span>
                </div>
                <div>Senar Gitar D'Addario 0.10</div>
                <div class="flex justify-between gap-2">
                    <span class="whitespace-nowrap">2 x Rp 95.000</span>
                    <span class="whitespace-nowrap font-semibold">Rp 190.000</span>
                </div>
            </div>

            <div class="space-y-0.5 text-[11px] border-b border-dashed border-gray-800 pb-1.5">
                <div class="flex justify-between gap-2">
                    <span>Subtotal:</span>
                    <span class="whitespace-nowrap">Rp 1.940.000</span>
                </div>
                @if ($struk['show_tax_details'])
                    <div class="flex justify-between gap-2">
                        <span>PPN (11%):</span>
                        <span class="whitespace-nowrap">Rp 213.400</span>
                    </div>
                @endif
                <div class="flex justify-between gap-2 font-bold text-xs pt-0.5">
                    <span>Total:</span>
                    <span class="whitespace-nowrap">{{ $struk['show_tax_details'] ? 'Rp 2.153.400' : 'Rp 1.940.000' }}</span>
                </div>
                <div class="flex justify-between gap-2 text-[10px] text-gray-600">
                    <span>Total Qty:</span>
                    <span class="font-semibold">3 Item</span>
                </div>
            </div>

            <!-- Metode Bayar, Kembalian (Cash), & Sales (gabung tanpa kotak terpisah) -->
            <div class="space-y-0.5 text-[11px] border-b border-dashed border-gray-800 pb-1.5">
                <div class="flex justify-between gap-2">
                    <span>Pembayaran:</span>
                    <span class="font-bold">CASH</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Dibayar:</span>
                    <span class="whitespace-nowrap">Rp 2.200.000</span>
                </div>
                <div class="flex justify-between gap-2 font-bold">
                    <span>Kembalian:</span>
                    <span class="whitespace-nowrap">{{ $struk['show_tax_details'] ? 'Rp 46.600' : 'Rp 260.000' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="shrink-0">Sales:</span>
                    <span class="text-right">Andi Pratama</span>
                </div>
            </div>

            <div class="text-center text-[10px] pt-0.5 leading-tight text-gray-700">
                {!! nl2br(e($struk['resolved_footer'])) !!}
            </div>
        </div>

        <!-- 2. PREVIEW TAGIHAN / BILL (Base Template Bawaan POS Kasir) -->
        <div x-show="previewMode === 'bill'" x-cloak style="{{ $widthStyleFor($bill['paper_width']) }}" class="bg-white text-slate-900 font-sans text-xs p-4 shadow-md rounded-lg border border-gray-200 mx-auto space-y-2.5 select-none">
            <div class="bg-black text-white text-center font-bold py-1 text-[11px] tracking-wider">
                DRAFT TAGIHAN
            </div>

            <div class="w-full text-center border-b-2 border-double border-gray-900 pb-2 space-y-0.5">
                @if ($bill['show_logo'] && $selectedLogoUrl)
                    <div class="mx-auto rounded overflow-hidden mb-1 flex items-center justify-center" style="height: {{ $bill['logo_size'] }}px;">
                        <img src="{{ $selectedLogoUrl }}" alt="Logo" style="max-height: {{ $bill['logo_size'] }}px; max-width: 100%;" class="object-contain">
                    </div>
                @endif
                @if (filled($bill['store_name']))
                    <div class="font-bold text-sm uppercase">{{ $bill['store_name'] }}</div>
                @endif
                @if (! empty($bill['header_text']))
                    <div class="text-[10px] text-gray-600 italic">{!! nl2br(e($bill['header_text'])) !!}</div>
                @endif
                @if ($branch?->address)
                    <div class="text-[10px] text-gray-600">{{ $branch->address }}</div>
                @endif
                <div class="text-[10px]">Telp: {{ $resolvedPhone }}</div>
            </div>

            <div class="space-y-1 text-[11px] border-b border-dashed border-gray-800 pb-2">
                <div class="flex justify-between gap-2">
                    <span>No. Ref:</span>
                    <span class="font-bold">DRAFT-20261127</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Tanggal:</span>
                    <span class="whitespace-nowrap">{{ now()->format('d/m/Y H:i') }}</span>
                </div>
                @if ($bill['show_cashier'])
                    <div class="flex justify-between gap-2">
                        <span>Kasir:</span>
                        <span>{{ auth()->user()?->name ?: 'Kasir' }}</span>
                    </div>
                @endif
                @if ($bill['show_customer'])
                    <div class="flex justify-between gap-2">
                        <span>Pelanggan:</span>
                        <span>Budi Santoso</span>
                    </div>
                @endif
            </div>

            <div class="space-y-1 text-[11px] border-b border-dashed border-gray-800 pb-2">
                <div class="font-bold">Rincian Belanja:</div>
                <div>Gitar Yamaha F310</div>
                <div class="flex justify-between gap-2">
                    <span class="whitespace-nowrap">1 x Rp 1.750.000</span>
                    <span class="whitespace-nowrap">Rp 1.750.000</span>
                </div>
            </div>

            <div class="space-y-1 text-[11px]">
                <div class="flex justify-between gap-2">
                    <span>Subtotal:</span>
                    <span class="whitespace-nowrap">Rp 1.750.000</span>
                </div>
                @if ($bill['show_tax_details'])
                    <div class="flex justify-between gap-2">
                        <span>PPN (11%):</span>
                        <span class="whitespace-nowrap">Rp 192.500</span>
                    </div>
                @endif
                <div class="flex justify-between gap-2 font-bold border-t-2 border-double border-gray-900 pt-1">
                    <span>Total Akhir:</span>
                    <span class="whitespace-nowrap">Rp 1.942.500</span>
                </div>
            </div>

            <div class="border border-gray-900 text-center font-bold text-[10px] py-1">
                BUKAN BUKTI PEMBAYARAN RESMI
            </div>

            <div class="text-center text-[10px] text-gray-700 space-y-1">
                <div>{!! nl2br(e($bill['resolved_footer'])) !!}</div>
                @if (! empty($bill['invoice_footer_notes']))
                    <div class="border-t border-dashed border-gray-500 pt-1 text-gray-600">{!! nl2br(e($bill['invoice_footer_notes'])) !!}</div>
                @endif
            </div>
        </div>

        <!-- 3. PREVIEW INVOICE (Base Template Bawaan POS Kasir) -->
        <div x-show="previewMode === 'invoice'" x-cloak style="{{ $widthStyleFor($invoice['paper_width']) }}" class="bg-white text-gray-900 font-mono text-[10px] p-4 shadow-md rounded-lg border border-gray-200 mx-auto space-y-2.5 select-none">
            <div class="text-center space-y-0.5">
                @if ($invoice['show_logo'] && $selectedLogoUrl)
                    <img src="{{ $selectedLogoUrl }}" alt="Logo" style="max-height: {{ $invoice['logo_size'] }}px; max-width: 100%;" class="mx-auto mb-1 object-contain">
                @endif
                @if (filled($invoice['store_name']))
                    <div class="font-bold text-sm uppercase">{{ $invoice['store_name'] }}</div>
                @endif
                @if (! empty($invoice['header_text']))
                    <div class="italic text-gray-600">{!! nl2br(e($invoice['header_text'])) !!}</div>
                @endif
                <div>Telp: {{ $resolvedPhone }}</div>
                <div class="font-bold text-xs tracking-wider pt-1">INVOICE</div>
                <div class="inline-block border-2 border-gray-900 px-2 py-0.5 font-bold text-[10px] rounded">
                    LUNAS / PAID
                </div>
            </div>

            <div class="flex justify-between border-y border-gray-300 py-1.5 gap-2">
                <div>
                    <div><span class="font-bold">No. Ref:</span> INV/20261127/0001</div>
                    <div><span class="font-bold">Tanggal:</span> {{ now()->format('d/m/Y H:i') }}</div>
                </div>
                <div class="text-right">
                    @if ($invoice['show_cashier'])
                        <div><span class="font-bold">Kasir:</span> {{ auth()->user()?->name ?: 'Kasir' }}</div>
                    @endif
                    @if ($invoice['show_customer'])
                        <div><span class="font-bold">Pelanggan:</span> Budi Santoso</div>
                    @endif
                </div>
            </div>

            <table class="w-full border-collapse border border-gray-900 text-[9.5px]">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="border border-gray-900 px-1.5 py-1 text-left">Produk</th>
                        <th class="border border-gray-900 px-1.5 py-1 text-center">Qty</th>
                        <th class="border border-gray-900 px-1.5 py-1 text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="border border-gray-900 px-1.5 py-1">Gitar Yamaha F310</td>
                        <td class="border border-gray-900 px-1.5 py-1 text-center">1</td>
                        <td class="border border-gray-900 px-1.5 py-1 text-right whitespace-nowrap">Rp 1.750.000</td>
                    </tr>
                </tbody>
            </table>

            <div class="flex justify-end">
                <div class="w-44 space-y-0.5">
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <span class="font-bold">Rp 1.750.000</span>
                    </div>
                    @if ($invoice['show_tax_details'])
                        <div class="flex justify-between">
                            <span>PPN (11%)</span>
                            <span class="font-bold">Rp 192.500</span>
                        </div>
                    @endif
                    <div class="flex justify-between font-bold text-[11px] border-t border-gray-900 pt-0.5">
                        <span>Total Akhir</span>
                        <span>Rp 1.942.500</span>
                    </div>
                </div>
            </div>

            @if (! empty($invoice['invoice_footer_notes']) || ! empty($invoice['footer_text']))
                <div class="border border-dashed border-gray-800 p-2 text-[9.5px] space-y-1">
                    @if (! empty($invoice['invoice_footer_notes']))
                        <div class="font-bold">Catatan Pembayaran / Invoice:</div>
                        <div>{!! nl2br(e($invoice['invoice_footer_notes'])) !!}</div>
                    @endif
                    @if (! empty($invoice['footer_text']))
                        <div class="italic text-gray-600">{!! nl2br(e($invoice['footer_text'])) !!}</div>
                    @endif
                </div>
            @endif

            <div class="flex justify-between px-4 pt-4 text-center text-[9.5px]">
                <div>
                    <div class="mb-6">Penerima</div>
                    <div class="border-b border-gray-900 w-20"></div>
                </div>
                <div>
                    <div class="mb-6">Hormat Kami</div>
                    <div class="border-b border-gray-900 w-20"></div>
                </div>
            </div>
        </div>

        <!-- 4. PREVIEW PENAWARAN / DRAFT INVOICE A4 (Base Template Modern A4 POS Kasir) -->
        <div x-show="previewMode === 'penawaran'" x-cloak style="{{ $widthStyleFor($penawaran['paper_width']) }}" class="bg-white text-slate-700 font-sans text-[10px] p-4 shadow-md rounded-xl border border-slate-200 mx-auto space-y-3 select-none">
            <div class="bg-red-50 border border-red-200 text-red-600 text-center font-extrabold py-1.5 rounded-lg text-[10px] tracking-wider">
                DOKUMEN PENAWARAN HARGA
            </div>

            <div class="flex justify-between items-start border-b border-slate-200 pb-2.5 gap-2">
                <div>
                    @if ($penawaran['show_logo'] && $selectedLogoUrl)
                        <img src="{{ $selectedLogoUrl }}" alt="Logo" style="max-height: {{ $penawaran['logo_size'] }}px; max-width: 100%;" class="mb-1 object-contain">
                    @endif
                    @if (filled($penawaran['store_name']))
                        <div class="text-sm font-extrabold text-slate-800">{{ $penawaran['store_name'] }}</div>
                    @endif
                    @if (! empty($penawaran['header_text']))
                        <div class="text-[9.5px] italic text-slate-500">{!! nl2br(e($penawaran['header_text'])) !!}</div>
                    @endif
                    @if ($branch?->address)
                        <div class="text-slate-500">{{ $branch->address }}</div>
                    @endif
                    <div class="text-slate-500">Telp: {{ $resolvedPhone }}</div>
                </div>
                <div class="text-right">
                    <div class="text-xs font-extrabold text-blue-600 uppercase">PENAWARAN HARGA</div>
                    <div class="text-[9.5px] font-mono text-slate-600">DRAFT-20261127</div>
                    <div class="text-[9.5px] text-slate-500">{{ now()->format('d M Y') }}</div>
                </div>
            </div>

            @if ($penawaran['show_cashier'] || $penawaran['show_customer'])
                <div class="grid {{ ($penawaran['show_cashier'] && $penawaran['show_customer']) ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                    @if ($penawaran['show_cashier'])
                        <div class="bg-slate-50 p-2 rounded-lg border border-slate-100">
                            <div class="text-[9px] font-bold uppercase text-slate-400">Disiapkan Oleh</div>
                            <div class="font-semibold text-slate-800">{{ auth()->user()?->name ?: 'Kasir' }}</div>
                        </div>
                    @endif
                    @if ($penawaran['show_customer'])
                        <div class="bg-slate-50 p-2 rounded-lg border border-slate-100">
                            <div class="text-[9px] font-bold uppercase text-slate-400">Ditujukan Kepada</div>
                            <div class="font-semibold text-slate-800">Budi Santoso</div>
                        </div>
                    @endif
                </div>
            @endif

            <table class="w-full text-[9.5px]">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 border-b border-slate-200">
                        <th class="py-1.5 px-2 text-left">Produk</th>
                        <th class="py-1.5 px-2 text-center">Qty</th>
                        <th class="py-1.5 px-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-b border-slate-100">
                        <td class="py-1.5 px-2 font-semibold text-slate-800">Gitar Yamaha F310</td>
                        <td class="py-1.5 px-2 text-center">1</td>
                        <td class="py-1.5 px-2 text-right font-bold whitespace-nowrap">Rp 1.750.000</td>
                    </tr>
                </tbody>
            </table>

            <div class="flex justify-end">
                <div class="w-44 space-y-0.5 text-[10px]">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Subtotal</span>
                        <span class="font-semibold">Rp 1.750.000</span>
                    </div>
                    @if ($penawaran['show_tax_details'])
                        <div class="flex justify-between">
                            <span class="text-slate-500">PPN (11%)</span>
                            <span class="font-semibold">Rp 192.500</span>
                        </div>
                    @endif
                    <div class="flex justify-between font-extrabold text-slate-900 border-t border-slate-200 pt-1">
                        <span>Total Akhir</span>
                        <span>Rp 1.942.500</span>
                    </div>
                </div>
            </div>

            @if (! empty($penawaran['invoice_footer_notes']) || ! empty($penawaran['footer_text']))
                <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5 text-[9.5px] space-y-1">
                    @if (! empty($penawaran['invoice_footer_notes']))
                        <div class="font-bold text-slate-800">Catatan Pembayaran / Tagihan</div>
                        <div class="text-slate-600">{!! nl2br(e($penawaran['invoice_footer_notes'])) !!}</div>
                    @endif
                    @if (! empty($penawaran['footer_text']))
                        <div class="italic text-slate-500">{!! nl2br(e($penawaran['footer_text'])) !!}</div>
                    @endif
                </div>
            @endif
        </div>

        <!-- 5. PREVIEW STIKER BARCODE PRODUK -->
        <div x-show="previewMode === 'barcode'" x-cloak class="bg-slate-50 dark:bg-slate-800/40 rounded-xl border border-slate-200 dark:border-slate-700 p-5 space-y-3 mx-auto select-none">
            <div class="flex items-center justify-between text-[11px]">
                <span class="font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pratinjau Stiker Barcode</span>
                <span class="font-semibold text-slate-600 dark:text-slate-300">{{ $barcode['label_width'] }}x{{ $barcode['label_height'] }}mm | {{ $barcode['columns'] }} Col</span>
            </div>
            @php
                $__isCompactPreview = ($barcode['label_height'] <= 20 || $barcode['label_width'] <= 36);
            @endphp
            @if ($__isCompactPreview)
                <div
                    class="bg-white border border-slate-300 rounded-md text-slate-900 text-center mx-auto shadow-sm overflow-hidden transition-all duration-200 flex items-center"
                    style="width: 248px; padding: 6px 8px;"
                >
                    @if ($barcode['show_sku'] ?? true)
                        <div class="flex items-center justify-center shrink-0 self-stretch" style="padding-right: 2px;">
                            <div class="font-extrabold text-[11px] tracking-tight text-slate-900" style="writing-mode: vertical-rl; transform: rotate(180deg); white-space: nowrap; line-height: 1;">DMS-P-0001</div>
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        @if ($barcode['show_store'])
                            <div class="font-bold uppercase tracking-tight truncate text-[10px] leading-tight">{{ $fallbackStoreName }}</div>
                        @endif
                        @if ($barcode['show_name'])
                            <div class="font-semibold uppercase tracking-tight truncate text-[12px] leading-tight">Gitar Yamaha F310</div>
                        @endif

                        <div class="w-full flex items-center justify-center my-1" style="height: 46px;">
                            {!! \App\Helpers\BarcodeHelper::generateCode128Svg('8991234567890', 240, 46, 3) !!}
                        </div>

                        @if ($barcode['show_code'])
                            <div class="font-semibold tracking-tight text-[13px] leading-tight">8991234567890</div>
                        @endif
                        @if ($barcode['show_price'])
                            <div class="font-black text-[15px] leading-tight mt-0.5">Rp 1.750.000</div>
                        @endif
                    </div>
                </div>
            @else
                <div
                    class="bg-white border-2 border-slate-900 rounded-lg text-slate-900 text-center mx-auto space-y-1 shadow-md overflow-hidden transition-all duration-200"
                    style="width: {{ min($barcode['label_width'] * 4, 260) }}px; padding: 6px;"
                >
                    @if ($barcode['show_store'])
                        <div class="font-bold uppercase tracking-wider truncate" style="font-size: {{ max($barcode['font_size'] - 2, 7) }}px;">{{ $fallbackStoreName }}</div>
                    @endif
                    @if ($barcode['show_name'])
                        <div class="font-bold truncate" style="font-size: {{ $barcode['font_size'] }}px;">Gitar Yamaha F310</div>
                    @endif

                    <div class="w-full flex items-center justify-center my-1" style="height: {{ $barcode['barcode_height'] }}px;">
                        {!! \App\Helpers\BarcodeHelper::generateCode128Svg('8991234567890', 220, $barcode['barcode_height']) !!}
                    </div>

                    @if ($barcode['show_code'])
                        <div class="font-mono tracking-widest" style="font-size: {{ max($barcode['font_size'] - 2, 7) }}px;">8991234567890</div>
                    @endif
                    @if ($barcode['show_sku'] ?? true)
                        <div class="font-mono font-bold tracking-widest text-slate-700" style="font-size: {{ max($barcode['font_size'] - 2, 7) }}px;">DMS-P-0001</div>
                    @endif
                    @if ($barcode['show_price'])
                        <div class="font-extrabold border-t border-slate-300 pt-0.5" style="font-size: {{ $barcode['font_size'] }}px;">Rp 1.750.000</div>
                    @endif
                </div>
            @endif
            <div class="text-center text-[10px] text-slate-500 dark:text-slate-400">
                Preset: <span class="font-semibold">{{ \App\Models\ReceiptSetting::BARCODE_LAYOUT_OPTIONS[$barcode['layout']] ?? $barcode['layout'] }}</span>
                • Jarak X/Y: {{ $barcode['gap_x'] }}/{{ $barcode['gap_y'] }} mm
                • Cetak thermal Graphic 203 DPI • Tanpa bingkai luar
            </div>
        </div>
    </div>
</div>

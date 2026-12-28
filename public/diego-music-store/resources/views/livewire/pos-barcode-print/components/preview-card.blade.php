<!-- Dynamic Live Barcode Sticker Preview Card -->
<style>
    @font-face {
        font-family: 'Bebas Neue';
        src: url("{{ asset('fonts/BebasNeue-Regular.ttf') }}") format('truetype');
        font-weight: 400;
        font-style: normal;
    }
</style>
<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm rounded-xl p-5 space-y-3">
    <div class="flex items-center justify-between">
        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pratinjau Stiker (Dynamic)</h3>
        <span class="text-[10px] text-slate-400 ">{{ $labelWidth }}x{{ $labelHeight }}mm | {{ $columns }} Col</span>
    </div>

    @php
        $__isCompactPreview = ($labelHeight <= 20 || $labelWidth <= 36 || ($labelWidth <= 42 && $labelHeight >= 25 && $labelHeight <= 31));
    @endphp
    @if ($__isCompactPreview)
        <div
            class="bg-white border border-slate-300 rounded-md text-slate-900 text-center mx-auto shadow-sm overflow-hidden transition-all duration-200 flex items-center"
            style="width: 248px; padding: 6px 8px;"
        >
            @if ($showSku)
                <div class="flex items-center justify-center shrink-0 self-stretch" style="padding-right: 2px;">
                    <div class="font-extrabold text-[11px] tracking-tight text-slate-900" style="writing-mode: vertical-rl; transform: rotate(180deg); white-space: nowrap; line-height: 1;">DMS-P-0001</div>
                </div>
            @endif
            <div class="flex-1 min-w-0">
                @if (! empty($activeDiscountEvent))
                    <div class="text-red-600 leading-none uppercase" style="font-family: 'Bebas Neue', sans-serif; font-size: 20px; letter-spacing: 1.5px;">SALE</div>
                    @if ($showProductName)
                        <div class="font-semibold uppercase tracking-tight truncate text-[12px] leading-tight">Gitar Yamaha F310</div>
                    @endif
                    <div class="w-full flex items-center justify-center my-1" style="height: 36px;">
                        {!! \App\Helpers\BarcodeHelper::generateCode128Svg('8991234567890', 240, 36, 3) !!}
                    </div>
                    @if ($showCode)
                        <div class="font-semibold tracking-tight text-[12px] leading-tight">8991234567890</div>
                    @endif
                    @if ($showPrice)
                        <div class="leading-tight mt-0.5">
                            <div class="text-slate-400 line-through font-semibold text-[9px]">Rp 1.750.000</div>
                            <div class="font-black text-red-600 text-[14px]">Rp 1.350.000</div>
                        </div>
                    @endif
                @else
                    @if ($showStoreName)
                        <div class="font-bold uppercase tracking-tight truncate text-[10px] leading-tight">{{ $storeDisplayName ?? 'Diego Music Store' }}</div>
                    @endif
                    @if ($showProductName)
                        <div class="font-semibold uppercase tracking-tight truncate text-[12px] leading-tight">Gitar Yamaha F310</div>
                    @endif
                    <div class="w-full flex items-center justify-center my-1" style="height: 46px;">
                        {!! \App\Helpers\BarcodeHelper::generateCode128Svg('8991234567890', 240, 46, 3) !!}
                    </div>
                    @if ($showCode)
                        <div class="font-semibold tracking-tight text-[13px] leading-tight">8991234567890</div>
                    @endif
                    @if ($showPrice)
                        <div class="font-black text-[15px] leading-tight mt-0.5">Rp 1.750.000</div>
                    @endif
                @endif
            </div>
        </div>
    @else
        <div
            class="bg-white border-2 border-slate-900 rounded-lg text-slate-900 text-center mx-auto space-y-1 shadow-md overflow-hidden transition-all duration-200"
            style="width: {{ min($labelWidth * 4, 260) }}px; padding: 6px;"
        >
            @if (! empty($activeDiscountEvent))
                <div class="text-red-600 leading-none uppercase" style="font-family: 'Bebas Neue', sans-serif; font-size: {{ min($fontSize + 16, 32) }}px; letter-spacing: 2px;">SALE</div>
                @if ($showProductName)
                    <div class="font-bold truncate" style="font-size: {{ $fontSize }}px;">Gitar Yamaha F310</div>
                @endif

                <div class="w-full flex items-center justify-center my-1" style="height: {{ $barcodeHeight }}px;">
                    {!! \App\Helpers\BarcodeHelper::generateCode128Svg('8991234567890', 220, $barcodeHeight) !!}
                </div>

                @if ($showSku)
                    <div class="tracking-widest font-mono font-bold" style="font-size: {{ max($fontSize - 2, 7) }}px;">DMS-P-0001</div>
                @endif
                @if ($showCode)
                    <div class="tracking-widest font-mono" style="font-size: {{ max($fontSize - 2, 7) }}px;">8991234567890</div>
                @endif
                @if ($showPrice)
                    <div class="border-t border-slate-300 pt-0.5 leading-tight">
                        <div class="text-slate-400 line-through font-semibold" style="font-size: {{ max($fontSize - 2, 8) }}px;">Rp 1.750.000</div>
                        <div class="font-black text-red-600" style="font-size: {{ $fontSize + 7 }}px;">Rp 1.350.000</div>
                    </div>
                @endif
            @else
                @if ($showStoreName)
                    <div class="font-bold uppercase tracking-wider truncate" style="font-size: {{ max($fontSize - 2, 7) }}px;">{{ $storeDisplayName ?? 'Diego Music Store' }}</div>
                @endif
                @if ($showProductName)
                    <div class="font-bold truncate" style="font-size: {{ $fontSize }}px;">Gitar Yamaha F310</div>
                @endif
                
                <div class="w-full flex items-center justify-center my-1" style="height: {{ $barcodeHeight }}px;">
                    {!! \App\Helpers\BarcodeHelper::generateCode128Svg('8991234567890', 220, $barcodeHeight) !!}
                </div>

                @if ($showCode)
                    <div class=" tracking-widest" style="font-size: {{ max($fontSize - 2, 7) }}px;">8991234567890</div>
                @endif
                @if ($showSku)
                    <div class="tracking-widest font-mono font-bold" style="font-size: {{ max($fontSize - 2, 7) }}px;">DMS-P-0001</div>
                @endif
                @if ($showPrice)
                    <div class="font-extrabold border-t border-slate-300 pt-0.5" style="font-size: {{ $fontSize }}px;">Rp 1.750.000</div>
                @endif
            @endif
        </div>
    @endif
    <p class="text-center text-[10px] text-slate-400">
        Cetak thermal Graphic 203 DPI • Tanpa bingkai luar
    </p>
</div>

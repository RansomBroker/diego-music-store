<!-- Layout Setting Card -->
<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm rounded-xl p-5 space-y-4">
    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Format Kertas & Label</h3>
    
    <!-- Preset Selector -->
    <div>
        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Preset Tata Letak Stiker</label>
        <select
            wire:model.live="paperLayout"
            class="w-full px-3 py-2 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg text-sm text-slate-900 dark:text-white"
        >
            @foreach (\App\Models\ReceiptSetting::BARCODE_LAYOUT_OPTIONS as $blKey => $blLabel)
                <option value="{{ $blKey }}">{{ $blKey === 'custom' ? '⚙️ ' : '' }}{{ $blLabel }}</option>
            @endforeach
        </select>
    </div>

    <!-- Manual Dimensions Accordion / Grid -->
    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1">
                <i class="ph-bold ph-sliders-horizontal text-primary"></i>
                Ukuran & Jarum Stiker (Manual)
            </span>
            @if ($paperLayout === 'custom')
                <span class="text-[10px] font-bold text-amber-500 bg-amber-50 dark:bg-amber-950/40 px-2 py-0.5 rounded border border-amber-200 dark:border-amber-800">Mode Custom</span>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-0.5">Lebar Stiker (mm)</label>
                <input
                    type="number"
                    wire:model.live="labelWidth"
                    wire:change="touchCustom"
                    class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded text-xs font-bold text-slate-900 dark:text-white"
                >
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-0.5">Tinggi Stiker (mm)</label>
                <input
                    type="number"
                    wire:model.live="labelHeight"
                    wire:change="touchCustom"
                    class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded text-xs font-bold text-slate-900 dark:text-white"
                >
            </div>
        </div>

        <div class="grid grid-cols-3 gap-2">
            <div>
                <label class="block text-[10px] font-medium text-slate-600 dark:text-slate-400 mb-0.5">Kolom (1-5)</label>
                <input
                    type="number"
                    min="1"
                    max="5"
                    wire:model.live="columns"
                    wire:change="touchCustom"
                    class="w-full px-2 py-1.5 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded text-xs font-bold text-slate-900 dark:text-white text-center"
                >
            </div>
            <div>
                <label class="block text-[10px] font-medium text-slate-600 dark:text-slate-400 mb-0.5">Jarak X (mm)</label>
                <input
                    type="number"
                    wire:model.live="gapX"
                    wire:change="touchCustom"
                    class="w-full px-2 py-1.5 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded text-xs font-bold text-slate-900 dark:text-white text-center"
                >
            </div>
            <div>
                <label class="block text-[10px] font-medium text-slate-600 dark:text-slate-400 mb-0.5">Jarak Y (mm)</label>
                <input
                    type="number"
                    wire:model.live="gapY"
                    wire:change="touchCustom"
                    class="w-full px-2 py-1.5 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded text-xs font-bold text-slate-900 dark:text-white text-center"
                >
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-0.5">Ukuran Font (px)</label>
                <input
                    type="number"
                    min="7"
                    max="16"
                    wire:model.live="fontSize"
                    wire:change="touchCustom"
                    class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded text-xs font-bold text-slate-900 dark:text-white"
                >
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-0.5">Tinggi Barcode (px)</label>
                <input
                    type="number"
                    min="20"
                    max="70"
                    wire:model.live="barcodeHeight"
                    wire:change="touchCustom"
                    class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded text-xs font-bold text-slate-900 dark:text-white"
                >
            </div>
        </div>

        <div class="pt-2 border-t border-dashed border-slate-200 dark:border-slate-700 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-700 dark:text-slate-300">Kalibrasi Geser Posisi (mm)</span>
                <span class="text-[10px] text-slate-400">- kiri/atas • + kanan/bawah</span>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-medium text-slate-600 dark:text-slate-400 mb-0.5">Offset X (mm)</label>
                    <input
                        type="number"
                        step="0.5"
                        min="-15"
                        max="15"
                        wire:model.live="offsetX"
                        class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded text-xs font-bold text-slate-900 dark:text-white text-center"
                    >
                </div>
                <div>
                    <label class="block text-[10px] font-medium text-slate-600 dark:text-slate-400 mb-0.5">Offset Y (mm)</label>
                    <input
                        type="number"
                        step="0.5"
                        min="-15"
                        max="15"
                        wire:model.live="offsetY"
                        class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded text-xs font-bold text-slate-900 dark:text-white text-center"
                    >
                </div>
            </div>
        </div>
    </div>

    <!-- Content Toggles -->
    <div class="space-y-2 pt-3 border-t border-slate-200 dark:border-slate-800">
        <div class="flex items-center justify-between gap-2 mb-1">
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Informasi Ditampilkan</label>
            <button
                type="button"
                wire:click="applyRetailCompactPreset"
                class="text-[10px] font-bold text-primary bg-primary/10 hover:bg-primary/20 px-2 py-0.5 rounded-full border border-primary/20 transition cursor-pointer"
                title="Terapkan tata letak 33×15mm seperti stiker retail (Nama Produk + Barcode + Kode + Harga)"
            >
                Gaya Retail 33×15
            </button>
        </div>
        
        <div class="grid grid-cols-2 gap-2">
            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" wire:model.live="showStoreName" class="w-4 h-4 rounded text-primary">
                <span>Nama Toko</span>
            </label>
            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" wire:model.live="showProductName" class="w-4 h-4 rounded text-primary">
                <span>Nama Produk</span>
            </label>
            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" wire:model.live="showPrice" class="w-4 h-4 rounded text-primary">
                <span>Harga Jual</span>
            </label>
            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" wire:model.live="showCode" class="w-4 h-4 rounded text-primary">
                <span>Kode Barcode</span>
            </label>
            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" wire:model.live="showSku" class="w-4 h-4 rounded text-primary">
                <span>SKU</span>
            </label>
        </div>
    </div>

    <!-- Save Format Button -->
    <div class="pt-3 border-t border-slate-200 dark:border-slate-800">
        <x-pos.utility.button
            type="button"
            wire:click="saveFormatSettings"
            variant="primary"
            size="sm"
            icon="ph-floppy-disk"
            class="w-full"
        >
            Simpan Format Kertas &amp; Label
        </x-pos.utility.button>
    </div>
</div>

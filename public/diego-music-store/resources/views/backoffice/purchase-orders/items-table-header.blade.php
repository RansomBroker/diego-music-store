@php
    $cols = "minmax(200px, 1.4fr) 100px 72px 96px minmax(160px, 1.2fr) 105px minmax(115px, 0.9fr)";
    $minWidth = 940;
@endphp

<style>
    /* Force the inner child-container of .po-items-grid to layout horizontally as a grid */
    .po-items-grid > div {
        display: grid !important;
        grid-template-columns: {{ $cols }} !important;
        gap: 0.625rem !important;
        align-items: center !important;
        width: 100% !important;
    }

    .po-items-table-container input,
    .po-items-table-container button.fi-select-input-btn {
        font-size: 0.8125rem !important;
    }

    /* Style the repeater items inside our custom container to look like flat rows */
    .po-items-table-container .fi-fo-repeater-item,
    .po-items-table-container .fi-repeater-item {
        background-color: transparent !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        padding-top: 10px !important;
        padding-bottom: 10px !important;
        margin: 0 !important;
        border-bottom: 1px solid rgba(156, 163, 175, 0.15) !important;
        position: relative !important;
        display: flex !important;
        flex-direction: row !important;
        align-items: stretch !important; /* Stretch to fill height */
        padding-left: 0 !important; /* No left padding on row wrapper */
        padding-right: 0.25rem !important; /* Compact right padding */
        width: 100% !important;
        min-width: {{ $minWidth }}px !important;
    }

    /* Adjust padding of content within the repeater item */
    .po-items-table-container .fi-fo-repeater-item-content,
    .po-items-table-container .fi-repeater-item-content {
        padding: 0 !important;
        flex-grow: 1 !important;
        width: 100% !important;
    }

    /* Position the delete button header as a sticky element on the left */
    .po-items-table-container .fi-fo-repeater-item-header,
    .po-items-table-container .fi-repeater-item-header {
        position: sticky !important;
        left: 0 !important;
        align-self: stretch !important;
        width: 2rem !important; /* 32px width */
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        z-index: 20 !important; /* Higher z-index to stay on top of inputs */
        background-color: #ffffff !important;
        border: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    /* Dark mode delete button header background */
    .dark .po-items-table-container .fi-fo-repeater-item-header,
    .dark .po-items-table-container .fi-repeater-item-header {
        background-color: #18181b !important;
    }

    .po-items-table-container .fi-fo-repeater-item-header-end-actions,
    .po-items-table-container .fi-repeater-item-header-end-actions {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin: 0 !important;
        padding: 0 !important;
        list-style: none !important;
    }

    /* Sticky columns configuration for frozen first column */
    .po-items-header-row > :nth-child(1),
    .po-items-grid > div > :nth-child(1) {
        position: sticky !important;
        left: 2rem !important; /* Starts at left 2rem (32px) */
        z-index: 10 !important;
    }

    /* Set background colors and extend to cover grid gaps using pseudo-elements */
    .po-items-header-row > :nth-child(1)::before,
    .po-items-grid > div > :nth-child(1)::before {
        content: "" !important;
        position: absolute !important;
        top: -10px !important;
        bottom: -10px !important;
        left: -8px !important;
        right: -10px !important; /* Cover the 0.625rem (10px) gap */
        background-color: #ffffff !important;
        z-index: -1 !important;
    }

    /* Dark mode background for sticky columns */
    .dark .po-items-header-row > :nth-child(1)::before,
    .dark .po-items-grid > div > :nth-child(1)::before {
        background-color: #18181b !important;
    }

    /* Special mask for the header row's left padding area (0 to 2rem) */
    .po-items-header-row > :nth-child(1)::after {
        content: "" !important;
        position: absolute !important;
        left: -2rem !important;
        width: 2rem !important;
        top: -10px !important;
        bottom: -10px !important;
        background-color: #ffffff !important;
        z-index: -1 !important;
    }
    .dark .po-items-header-row > :nth-child(1)::after {
        background-color: #18181b !important;
    }

    .po-items-table-container .fi-fo-repeater-add,
    .po-items-table-container .fi-repeater-add {
        margin-top: 0.5rem !important;
    }

    /* Pastikan dropdown pilih produk selalu berada paling atas & tidak terpotong */
    .po-items-table-container .fi-fo-repeater-item:focus-within,
    .po-items-table-container .fi-repeater-item:focus-within {
        z-index: 60 !important;
    }

    .po-items-table-container .fi-dropdown-panel {
        z-index: 9999 !important;
    }
</style>

<div class="po-items-header-row pb-3 text-xs leading-tight font-semibold text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700 mb-2" style="display: grid; grid-template-columns: {{ $cols }}; gap: 0.625rem; align-items: center; width: 100%; min-width: {{ $minWidth }}px; padding-left: 2rem; padding-right: 0.25rem; position: relative;">
    <div data-frozen-header style="position: relative; z-index: 25; will-change: transform;">Produk / Varian</div>
    <div>Satuan</div>
    <div>Qty</div>
    <div>Qty Terkecil</div>
    <div>Harga Beli</div>
    <div>Diskon Item</div>
    <div>Subtotal</div>
</div>

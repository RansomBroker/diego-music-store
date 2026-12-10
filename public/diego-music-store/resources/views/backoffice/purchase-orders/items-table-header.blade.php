@php
    $cols = "minmax(300px, 3fr) 150px 110px 130px 170px 180px 160px";
    $minWidth = 1350;
@endphp

<style>
    /* Force the inner child-container of .po-items-grid to layout horizontally as a grid */
    .po-items-grid > div {
        display: grid !important;
        grid-template-columns: {{ $cols }} !important;
        gap: 1rem !important;
        align-items: center !important;
        width: 100% !important;
    }

    /* Style the repeater items inside our custom container to look like flat rows */
    .po-items-table-container .fi-fo-repeater-item,
    .po-items-table-container .fi-repeater-item {
        background-color: transparent !important;
        border: none !important;
        box-shadow: none !important;
        padding: 4px 0 !important;
        margin: 0 !important;
        border-bottom: 1px solid rgba(156, 163, 175, 0.15) !important;
        position: relative !important;
        display: flex !important;
        flex-direction: row !important;
        align-items: stretch !important; /* Stretch to fill height */
        padding-left: 0 !important; /* No left padding on row wrapper */
        padding-right: 1rem !important; /* Normal right padding */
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
        width: 2.5rem !important; /* 40px width */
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
        left: 2.5rem !important; /* Starts at left 2.5rem (40px) */
        z-index: 10 !important;
    }

    /* Set background colors and extend to cover grid gaps using pseudo-elements */
    .po-items-header-row > :nth-child(1)::before,
    .po-items-grid > div > :nth-child(1)::before {
        content: "" !important;
        position: absolute !important;
        top: -4px !important;
        bottom: -4px !important;
        left: -8px !important;
        right: -8px !important; /* Cover the 1rem (16px) gap (8px left + 8px right) */
        background-color: #ffffff !important;
        z-index: -1 !important;
    }

    /* Dark mode background for sticky columns */
    .dark .po-items-header-row > :nth-child(1)::before,
    .dark .po-items-grid > div > :nth-child(1)::before {
        background-color: #18181b !important;
    }

    /* Special mask for the header row's left padding area (0 to 2.5rem) */
    .po-items-header-row > :nth-child(1)::after {
        content: "" !important;
        position: absolute !important;
        left: -2.5rem !important;
        width: 2.5rem !important;
        top: -4px !important;
        bottom: -4px !important;
        background-color: #ffffff !important;
        z-index: -1 !important;
    }
    .dark .po-items-header-row > :nth-child(1)::after {
        background-color: #18181b !important;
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

<div class="po-items-header-row pb-2 font-semibold text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700 mb-2" style="display: grid; grid-template-columns: {{ $cols }}; gap: 1rem; align-items: center; width: 100%; min-width: {{ $minWidth }}px; padding-left: 2.5rem; padding-right: 1rem; position: relative;">
    <div data-frozen-header style="position: relative; z-index: 25; will-change: transform;">Produk / Varian</div>
    <div>Satuan</div>
    <div>Qty</div>
    <div>Qty Terkecil</div>
    <div>Harga Beli</div>
    <div>Diskon Item</div>
    <div>Subtotal</div>
</div>

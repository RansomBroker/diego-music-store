@php
    $cols = "minmax(165px, 1.3fr) 92px 58px 58px 52px 86px 136px 156px 56px 86px minmax(85px, 0.7fr)";
    $minWidth = 1145;
@endphp

<style>
    /* Force the inner child-container of .pt-items-grid to layout horizontally as a grid */
    .pt-items-grid > div {
        display: grid !important;
        grid-template-columns: {{ $cols }} !important;
        gap: 0.5rem !important;
        align-items: center !important;
        width: 100% !important;
    }

    .pt-items-table-container input,
    .pt-items-table-container button.fi-select-input-btn {
        font-size: 0.8125rem !important;
    }

    .pt-items-table-container .fi-input {
        padding-left: 0.4rem !important;
        padding-right: 0.4rem !important;
    }

    .pt-items-table-container .fi-input-wrp-prefix {
        padding-left: 0.4rem !important;
        padding-right: 0.25rem !important;
    }

    .pt-items-table-container .fi-input-wrp-suffix {
        padding-left: 0.2rem !important;
        padding-right: 0.3rem !important;
    }

    .pt-items-table-container button.fi-select-input-btn {
        padding-left: 0.5rem !important;
        padding-right: 1.5rem !important;
    }

    /* Style the repeater items inside our custom container to look like flat rows */
    .pt-items-table-container .fi-fo-repeater-item,
    .pt-items-table-container .fi-repeater-item {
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
    .pt-items-table-container .fi-fo-repeater-item-content,
    .pt-items-table-container .fi-repeater-item-content {
        padding: 0 !important;
        flex-grow: 1 !important;
        width: 100% !important;
    }

    /* Position the delete button header as a sticky element on the left */
    .pt-items-table-container .fi-fo-repeater-item-header,
    .pt-items-table-container .fi-repeater-item-header {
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
    .dark .pt-items-table-container .fi-fo-repeater-item-header,
    .dark .pt-items-table-container .fi-repeater-item-header {
        background-color: #18181b !important;
    }

    .pt-items-table-container .fi-fo-repeater-item-header-end-actions,
    .pt-items-table-container .fi-repeater-item-header-end-actions {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin: 0 !important;
        padding: 0 !important;
        list-style: none !important;
    }

    /* Sticky columns configuration for frozen first column */
    .pt-items-header-row > :nth-child(1),
    .pt-items-grid > div > :nth-child(1) {
        position: sticky !important;
        left: 2rem !important; /* Starts at left 2rem (32px) */
        z-index: 10 !important;
    }

    /* Set background colors and extend to cover grid gaps using pseudo-elements */
    .pt-items-header-row > :nth-child(1)::before,
    .pt-items-grid > div > :nth-child(1)::before {
        content: "" !important;
        position: absolute !important;
        top: -10px !important;
        bottom: -10px !important;
        left: -8px !important;
        right: -8px !important; /* Cover the 0.5rem (8px) gap */
        background-color: #ffffff !important;
        z-index: -1 !important;
    }

    /* Dark mode background for sticky columns */
    .dark .pt-items-header-row > :nth-child(1)::before,
    .dark .pt-items-grid > div > :nth-child(1)::before {
        background-color: #18181b !important;
    }

    /* Special mask for the header row's left padding area (0 to 2rem) */
    .pt-items-header-row > :nth-child(1)::after {
        content: "" !important;
        position: absolute !important;
        left: -2rem !important;
        width: 2rem !important;
        top: -10px !important;
        bottom: -10px !important;
        background-color: #ffffff !important;
        z-index: -1 !important;
    }
    .dark .pt-items-header-row > :nth-child(1)::after {
        background-color: #18181b !important;
    }

    .pt-items-table-container .fi-fo-repeater-add,
    .pt-items-table-container .fi-repeater-add {
        margin-top: 0.5rem !important;
    }

    /* Pastikan dropdown pilih produk selalu berada paling atas & tidak terpotong */
    .pt-items-table-container .fi-fo-repeater-item:focus-within,
    .pt-items-table-container .fi-repeater-item:focus-within {
        z-index: 60 !important;
    }

    .pt-items-table-container .fi-dropdown-panel {
        z-index: 9999 !important;
    }
</style>

<div class="pt-items-header-row pb-3 text-xs leading-tight font-semibold text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700 mb-2" style="display: grid; grid-template-columns: {{ $cols }}; gap: 0.5rem; align-items: center; width: 100%; min-width: {{ $minWidth }}px; padding-left: 2rem; padding-right: 0.25rem; position: relative;">
    <div data-frozen-header style="position: relative; z-index: 25; will-change: transform;">Produk / Varian</div>
    <div>Satuan</div>
    <div>Qty PO</div>
    <div>Qty Terima</div>
    <div>Qty Bonus</div>
    <div>Qty Terkecil</div>
    <div>Harga Beli</div>
    <div>Harga Jual Dasar</div>
    <div>Update Master?</div>
    <div>Diskon Item</div>
    <div>Subtotal</div>
</div>

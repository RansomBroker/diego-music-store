@php
    $sent = (int) ($qtySent ?? 0);
    $hasInput = $qtyReceived !== null && $qtyReceived !== '';
    $received = $hasInput ? (int) $qtyReceived : null;
    $diff = $hasInput ? ($received - $sent) : null;
@endphp

<div class="pt-1">
    @if (! $hasInput)
        <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] font-semibold bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
            Wajib isi manual
        </span>
    @elseif ($diff === 0)
        <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] font-bold bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300">
            Sesuai
        </span>
    @elseif ($diff < 0)
        <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
            Temuan: Qty kurang {{ abs($diff) }}
        </span>
    @else
        <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
            Temuan: Qty lebih {{ $diff }}
        </span>
    @endif
</div>


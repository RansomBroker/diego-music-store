@php
    $style = match ($rule) {
        'rule_4_exact' => 'bg-emerald-50 border-emerald-200 text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-800/60 dark:text-emerald-200',
        'rule_3_auto_copy' => 'bg-sky-50 border-sky-200 text-sky-800 dark:bg-sky-950/30 dark:border-sky-800/60 dark:text-sky-200',
        'rule_1_sync' => 'bg-amber-50 border-amber-300 text-amber-900 dark:bg-amber-950/30 dark:border-amber-800/60 dark:text-amber-200',
        'rule_2_conflict' => 'bg-rose-50 border-rose-300 text-rose-900 dark:bg-rose-950/30 dark:border-rose-800/60 dark:text-rose-200',
        default => 'bg-gray-50 border-gray-200 text-gray-700 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200',
    };
@endphp

<div class="px-3 py-2 rounded-lg border text-xs {{ $style }}">
    <div class="font-bold">{{ $label }}</div>
    <div class="mt-0.5 opacity-90">{{ $description }}</div>
    @if (! empty($branchName) && in_array($rule, ['rule_1_sync', 'rule_2_conflict'], true))
        <div class="mt-1 text-[11px] font-semibold">
            Barang di cabang penerima saat ini: <span class="underline">{{ $branchName }}</span> (SKU: {{ $branchSku ?: '-' }})
        </div>
    @endif
</div>


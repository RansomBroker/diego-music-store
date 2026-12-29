@php
    $style = match ($rule) {
        'rule_4_exact' => 'bg-emerald-50 border-emerald-200 text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-800/60 dark:text-emerald-200',
        'rule_3_auto_copy' => 'bg-sky-50 border-sky-200 text-sky-800 dark:bg-sky-950/30 dark:border-sky-800/60 dark:text-sky-200',
        'rule_1_sync', 'rule_5_duplicate_name' => 'bg-amber-50 border-amber-300 text-amber-900 dark:bg-amber-950/30 dark:border-amber-800/60 dark:text-amber-200',
        'rule_2_conflict' => 'bg-rose-50 border-rose-300 text-rose-900 dark:bg-rose-950/30 dark:border-rose-800/60 dark:text-rose-200',
        default => 'bg-gray-50 border-gray-200 text-gray-700 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200',
    };

    $badgeStyle = match ($rule) {
        'rule_4_exact' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200',
        'rule_3_auto_copy' => 'bg-sky-100 text-sky-800 dark:bg-sky-900/60 dark:text-sky-200',
        'rule_1_sync', 'rule_5_duplicate_name' => 'bg-amber-100 text-amber-900 dark:bg-amber-900/60 dark:text-amber-200',
        'rule_2_conflict' => 'bg-rose-100 text-rose-900 dark:bg-rose-900/60 dark:text-rose-200',
        default => 'bg-gray-200 text-gray-800 dark:bg-gray-700 dark:text-gray-200',
    };

    $shortBadge = match ($rule) {
        'rule_5_duplicate_name' => 'Barang Sama / Duplikat (Beda SKU)',
        'rule_1_sync' => 'Barang Sama (Beda Nama)',
        'rule_2_conflict' => 'Konflik SKU (Beda Barang)',
        'rule_3_auto_copy' => 'Barang Baru (Auto Copy)',
        'rule_4_exact' => '100% Aman (Barang Sama)',
        default => $label,
    };
@endphp

<div class="flex flex-wrap items-center gap-x-2 gap-y-1 px-2.5 py-1.5 rounded-lg border text-[11px] leading-snug {{ $style }}">
    <span class="inline-flex items-center px-1.5 py-0.5 rounded font-bold shrink-0 {{ $badgeStyle }}">
        {{ $shortBadge }}
    </span>

    @if (! empty($branchName) && in_array($rule, ['rule_5_duplicate_name', 'rule_1_sync', 'rule_2_conflict'], true))
        <span>
            Di cabang penerima: <strong class="underline">{{ $branchName }}</strong> (SKU: <strong>{{ $branchSku ?: '-' }}</strong>)
            @if ($rule === 'rule_5_duplicate_name')
                &mdash; pilih penyamaan SKU di kolom sebelah kanan nama (record tetap terpisah per cabang).
            @endif
        </span>
    @else
        <span class="opacity-90">{{ $description }}</span>
    @endif

    @if (! empty($hasDuplicateTarget))
        <span class="inline-flex items-center px-1.5 py-0.5 rounded font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-200">
            Perhatian: lebih dari 1 item mengarah ke produk tujuan yang sama. Hanya 1 item boleh menimpa; item berbeda wajib pilih Pisahkan (Buat Barang Baru).
        </span>
    @endif
</div>


<div class="overflow-x-auto">
    <table class="fi-ta-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5 text-xs">
        <thead class="divide-y divide-gray-200 dark:divide-white/5">
            <tr class="bg-gray-50 dark:bg-white/5">
                <th class="px-3 py-2.5 text-start font-semibold text-gray-950 dark:text-white">Tanggal</th>
                <th class="px-3 py-2.5 text-start font-semibold text-gray-950 dark:text-white">Jenis</th>
                <th class="px-3 py-2.5 text-start font-semibold text-gray-950 dark:text-white">Ref</th>
                <th class="px-3 py-2.5 text-end font-semibold text-gray-950 dark:text-white">Poin</th>
                <th class="px-3 py-2.5 text-end font-semibold text-gray-950 dark:text-white">Saldo</th>
                <th class="px-3 py-2.5 text-start font-semibold text-gray-950 dark:text-white">Keterangan</th>
                <th class="px-3 py-2.5 text-start font-semibold text-gray-950 dark:text-white">Operator</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 whitespace-nowrap dark:divide-white/5">
            @forelse ($transactions as $tx)
                <tr class="transition duration-75 hover:bg-gray-50 dark:hover:bg-white/5">
                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300">{{ $tx->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="px-3 py-2 font-semibold text-gray-950 dark:text-white">{{ $tx->typeLabel() }}</td>
                    <td class="px-3 py-2 text-gray-600 dark:text-gray-300">{{ $tx->sale?->invoice_number ?? $tx->salesReturn?->return_number ?? '-' }}</td>
                    <td class="px-3 py-2 text-end">
                        <x-filament::badge :color="$tx->points >= 0 ? 'success' : 'danger'">
                            {{ $tx->points >= 0 ? '+' : '' }}{{ number_format($tx->points, 0, ',', '.') }}
                        </x-filament::badge>
                    </td>
                    <td class="px-3 py-2 text-end text-gray-700 dark:text-gray-300">
                        {{ number_format($tx->balance_before, 0, ',', '.') }} &rarr; <strong>{{ number_format($tx->balance_after, 0, ',', '.') }}</strong>
                    </td>
                    <td class="px-3 py-2 whitespace-normal text-gray-600 dark:text-gray-300">{{ $tx->description ?? '-' }}</td>
                    <td class="px-3 py-2 text-gray-600 dark:text-gray-300">{{ $tx->creator?->name ?? 'Sistem' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                        Belum ada riwayat transaksi poin untuk pelanggan ini di cabang ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>


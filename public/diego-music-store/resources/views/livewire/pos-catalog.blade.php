<div class="flex h-screen w-full overflow-hidden bg-slate-50 dark:bg-slate-900">
    <x-pos.toast />

    <x-pos-page::sidebar :selectedLogoUrl="$selectedLogoUrl" />

    <main class="flex-1 min-w-0 flex flex-col h-full overflow-hidden">
        <x-pos.navbar pageTitle="Katalog Produk" backLabel="Dashboard" />

        <div class="flex-1 overflow-y-auto p-4 md:p-6">
            <div class="mx-auto max-w-7xl space-y-5">
                <div>
                    <h1 class="text-2xl font-black text-slate-900 dark:text-white">Katalog Produk</h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Informasi produk dan stok cabang {{ $branch->name }}. Halaman ini hanya untuk melihat data.
                    </p>
                </div>

                @if (! empty($activeDiscountEvent))
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-900 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-100">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-600 text-white">
                                <i class="ph-bold ph-tag text-lg"></i>
                            </span>
                            <div>
                                <div class="text-sm font-black">
                                    Event Promo Aktif: {{ $activeDiscountEvent->name }}
                                </div>
                                @if ($activeDiscountEvent->description)
                                    <div class="text-xs text-rose-700 dark:text-rose-300">{{ $activeDiscountEvent->description }}</div>
                                @endif
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-rose-600 px-3 py-1 text-xs font-black uppercase tracking-wide text-white">
                            Diskon {{ $activeDiscountEvent->formatMaxDiscountLabel() }}
                        </span>
                    </div>
                @endif

                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <div class="grid w-full grid-cols-5 items-end gap-3">
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold text-slate-500">Cari produk, SKU, barcode, merek</span>
                        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Ketik nama produk atau SKU..."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold text-slate-500">Kategori</span>
                        <select wire:model.live="category" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $item)
                                <option value="{{ $item }}">{{ $item }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold text-slate-500">Filter stok</span>
                        <select wire:model.live="stockFilter" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="all">Semua stok</option>
                            <option value="out">Habis</option>
                            <option value="available">Tersedia</option>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold text-slate-500">Baris per halaman</span>
                        <select wire:model.live="perPage" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="20">20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </label>
                    <div class="flex items-end">
                        <x-pos.utility.button type="button" variant="secondary" icon="ph-copy" wire:click="copyCatalogList" class="w-full justify-center whitespace-nowrap">
                            Salin Daftar Harga
                        </x-pos.utility.button>
                    </div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <div class="overflow-x-auto">
                        <table class="pos-fo-table min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                            <thead class="bg-slate-100 text-left text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                                <tr>
                                    <th class="px-4 py-3">Produk</th>
                                    <th class="px-4 py-3">Varian / SKU</th>
                                    <th class="px-4 py-3 text-right">Harga</th>
                                    <th class="px-4 py-3 text-right">Stok Cabang</th>
                                    <th class="px-4 py-3">Stok Cabang Lain</th>
                                    <th class="px-4 py-3 text-center">Salin</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($products as $product)
                                    @foreach ($product->variants as $variant)
                                        @php($pricing = $variantPricing[$variant->id] ?? \App\Helpers\ProductHelper::calculateCatalogPricingSummary($product, $variant, $branch->id, $activeDiscountEvent ?? null))
                                        <tr wire:key="catalog-variant-{{ $variant->id }}" class="align-top">
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white">{{ $product->name }}</div>
                                                <div class="mt-1 text-xs text-slate-500">{{ $product->brand ?: 'Tanpa merek' }} · {{ $product->category ?: 'Tanpa kategori' }}</div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="text-slate-800 dark:text-slate-200">{{ $variant->name ?: 'Default' }}</div>
                                                <div class="mt-1 text-xs text-slate-500">SKU: {{ $variant->skuForBranch($branch->id) ?: '—' }}</div>
                                                @if ($variant->barcode)
                                                    <div class="text-xs text-slate-500">Barcode: {{ $variant->barcode }}</div>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                                @if ($pricing['has_discount'])
                                                    <div class="text-xs text-slate-400 line-through">
                                                        Rp {{ number_format($pricing['base_price'], 0, ',', '.') }}
                                                    </div>
                                                    <div class="mt-0.5 flex flex-wrap items-center justify-end gap-1.5">
                                                        @if (! empty($pricing['is_event_discount']) && ! empty($pricing['event_name']))
                                                            <span class="inline-flex items-center rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">
                                                                {{ $pricing['event_name'] }}
                                                            </span>
                                                        @endif
                                                        <span class="inline-flex items-center rounded bg-rose-50 px-1.5 py-0.5 text-[11px] font-bold text-rose-600 dark:bg-rose-950/50 dark:text-rose-300">
                                                            Diskon {{ $pricing['discount_label'] }}
                                                        </span>
                                                    </div>
                                                    <div class="mt-0.5 font-extrabold text-emerald-600 dark:text-emerald-400">
                                                        Netto: Rp {{ number_format($pricing['net_price'], 0, ',', '.') }}
                                                    </div>
                                                @else
                                                    <div class="font-medium text-slate-900 dark:text-white">
                                                        Rp {{ number_format($pricing['base_price'], 0, ',', '.') }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                                @if ($product->isService())
                                                    <span class="text-slate-500">Layanan</span>
                                                @else
                                                    @php($stock = $variant->stockForBranch($branch->id))
                                                    <span class="{{ $stock <= 0 ? 'font-semibold text-rose-600' : 'text-slate-800 dark:text-slate-200' }}">{{ number_format($stock, 0, ',', '.') }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3">
                                                @php($otherStocks = $otherBranchStocks[$variant->id] ?? [])
                                                @if ($product->isService() || empty($otherStocks))
                                                    <span class="text-xs text-slate-400">—</span>
                                                @else
                                                    <div class="flex flex-wrap gap-1.5">
                                                        @foreach ($otherStocks as $other)
                                                            <span class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-semibold {{ $other['stock'] > 0 ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300' : 'border-rose-200 bg-rose-50 text-rose-600 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-300' }}">
                                                                <span>{{ $other['branch_name'] }}:</span>
                                                                <span class="font-extrabold">{{ number_format($other['stock'], 0, ',', '.') }}</span>
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                                <button
                                                    type="button"
                                                    x-data="{ copied: false }"
                                                    data-copy-text="{{ $pricing['copy_text'] }}"
                                                    @click="window.copyPosCatalogText($el.dataset.copyText, () => { copied = true; $dispatch('toast', { type: 'success', title: 'Tersalin!', body: 'Informasi produk & harga disalin ke clipboard.' }); setTimeout(() => copied = false, 1800); })"
                                                    class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-xs font-bold transition-all cursor-pointer"
                                                    :class="copied
                                                        ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'
                                                        : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700'"
                                                    title="Salin info harga ke clipboard"
                                                >
                                                    <i class="ph-bold text-sm" :class="copied ? 'ph-check' : 'ph-copy'"></i>
                                                    <span x-text="copied ? 'Tersalin!' : 'Salin'"></span>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-12 text-center text-slate-500">Produk tidak ditemukan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                        {{ $products->links() }}
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('copy-catalog-list', ({ text }) => {
                if (!text) {
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'info', title: 'Tidak ada produk', body: 'Tidak ada harga untuk disalin pada filter ini.' } }));
                    return;
                }
                window.copyPosCatalogText(text, () => window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', title: 'Tersalin!', body: 'Daftar harga berhasil disalin.' } })));
            });
        });

        window.copyPosCatalogText = window.copyPosCatalogText || async function (text, onSuccess) {
            if (!text) return;

            const fallbackCopy = (val) => {
                const textarea = document.createElement('textarea');
                textarea.value = val;
                textarea.setAttribute('readonly', '');
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                textarea.style.left = '-9999px';
                document.body.appendChild(textarea);
                textarea.select();
                textarea.setSelectionRange(0, textarea.value.length);
                let ok = false;
                try {
                    ok = document.execCommand('copy');
                } catch (e) {
                    ok = false;
                }
                document.body.removeChild(textarea);
                return ok;
            };

            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(text);
                    if (typeof onSuccess === 'function') onSuccess();
                    return;
                } catch (e) {
                    // Fallback to execCommand below when Clipboard API fails
                }
            }

            if (fallbackCopy(text) && typeof onSuccess === 'function') {
                onSuccess();
            }
        };
    </script>
</div>

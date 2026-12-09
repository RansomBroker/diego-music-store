@php
    $defaultTab = ($incomingTransfers->isNotEmpty() && $productNotifications->isEmpty())
        ? 'transfer'
        : (($productNotifications->isEmpty() && $taskNotifications->isNotEmpty()) ? 'tugas' : 'produk');
    $shouldAutoOpenDrawer = $unreadCount > 0 && ! request()->filled('complete_task');
@endphp

<div x-data="{ open: {{ $shouldAutoOpenDrawer ? 'true' : 'false' }}, activeTab: '{{ $defaultTab }}' }"
     @open-notifications.window="open = true"
     @close-notifications.window="open = false"
     @keydown.escape.window="open = false"
     class="relative z-[100]"
     x-cloak
     wire:poll.60s.visible>
    
    <!-- Backdrop -->
    <div x-show="open"
         x-transition:enter="ease-in-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in-out duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="open = false"
         class="fixed inset-0 bg-slate-900/65 transition-opacity">
    </div>

    <!-- Slide-over panel -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute inset-0 overflow-hidden">
            <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10 sm:pl-16">
                <div x-show="open"
                     @click.away="open = false"
                     x-transition:enter="transform transition ease-in-out duration-300"
                     x-transition:enter-start="translate-x-full"
                     x-transition:enter-end="translate-x-0"
                     x-transition:leave="transform transition ease-in-out duration-300"
                     x-transition:leave-start="translate-x-0"
                     x-transition:leave-end="translate-x-full"
                     class="pointer-events-auto w-screen max-w-sm sm:max-w-md flex flex-col bg-white dark:bg-slate-900 shadow-2xl">
                    
                    <!-- Panel Header -->
                    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                                <i class="ph-fill ph-bell text-xl"></i>
                            </div>
                            <div>
                                <h2 class="text-base font-black text-slate-900 dark:text-white leading-tight">Pusat Notifikasi</h2>
                                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Tugas & Peringatan Sistem</p>
                            </div>
                        </div>
                        <button @click="open = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors p-2 rounded-xl hover:bg-slate-200 dark:hover:bg-slate-700 cursor-pointer">
                            <i class="ph-bold ph-x text-lg"></i>
                        </button>
                    </div>

                    <!-- Tabs Header -->
                    <div class="px-5 pt-3 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center gap-2">
                        <div class="flex gap-3 sm:gap-4 overflow-x-auto no-scrollbar">
                            <button @click="activeTab = 'produk'" 
                                    :class="activeTab === 'produk' ? 'border-primary text-primary dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'"
                                    class="pb-3 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap">
                                <i class="ph-bold ph-package text-base"></i> Produk ({{ $productNotifications->count() }})
                            </button>
                            <button @click="activeTab = 'transfer'" 
                                    :class="activeTab === 'transfer' ? 'border-primary text-primary dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'"
                                    class="pb-3 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap">
                                <i class="ph-bold ph-truck text-base"></i> Transfer ({{ $incomingTransfers->count() }})
                            </button>
                            <button @click="activeTab = 'tugas'" 
                                    :class="activeTab === 'tugas' ? 'border-primary text-primary dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'"
                                    class="pb-3 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap">
                                <i class="ph-bold ph-clipboard-text text-base"></i> Tugas &amp; Informasi ({{ $taskNotifications->count() }})
                            </button>
                        </div>
                        
                        @if(($dbUnreadCount ?? 0) > 0)
                            <button wire:click="markAllAsRead" class="pb-3 text-[11px] font-bold text-primary dark:text-blue-400 hover:underline whitespace-nowrap shrink-0">
                                Tandai Dibaca
                            </button>
                        @endif
                    </div>

                    <!-- Panel Body (Scrollable) -->
                    <div class="flex-1 overflow-y-auto p-5 no-scrollbar bg-slate-50/50 dark:bg-slate-900/50 relative">
                        
                        <!-- TAB: PRODUK -->
                        <div x-show="activeTab === 'produk'" class="space-y-3" x-transition.opacity>
                            @forelse($productNotifications as $notif)
                                <div class="p-3.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
                                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-emerald-500"></div>
                                    <div class="pl-2">
                                        <div class="flex items-start justify-between gap-2 mb-1">
                                            <h4 class="text-sm font-bold text-slate-900 dark:text-white leading-tight">{{ $notif->data['title'] ?? 'Produk Baru' }}</h4>
                                            <span class="text-[9px] font-extrabold text-emerald-600 bg-emerald-50 dark:bg-emerald-900/40 px-2 py-0.5 rounded-full flex-shrink-0">{{ $notif->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-xs text-slate-600 dark:text-slate-400 leading-snug mb-2">{{ $notif->data['message'] ?? '' }}</p>
                                        <div class="flex items-center justify-between mt-3 pt-3 border-t border-slate-100 dark:border-slate-700/50">
                                            <a href="{{ $notif->data['action_url'] ?? '#' }}" class="text-[11px] font-bold text-slate-500 hover:text-primary dark:hover:text-blue-400 flex items-center gap-1 transition-colors">
                                                <i class="ph-bold ph-eye"></i> Lihat Produk
                                            </a>
                                            <button wire:click="markAsRead('{{ $notif->id }}')" class="text-[11px] font-black text-primary dark:text-blue-400 hover:underline cursor-pointer">Tandai Dibaca &check;</button>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-10 opacity-60">
                                    <i class="ph-duotone ph-check-circle text-4xl text-slate-400 mb-2"></i>
                                    <p class="text-xs font-bold text-slate-500">Tidak ada notifikasi produk baru.</p>
                                </div>
                            @endforelse
                        </div>

                        <!-- TAB: TRANSFER MASUK -->
                        <div x-show="activeTab === 'transfer'" class="space-y-3" x-transition.opacity style="display: none;">
                            @forelse($incomingTransfers as $transfer)
                                <div class="p-3.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
                                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-blue-500"></div>
                                    <div class="pl-2">
                                        <div class="flex items-start justify-between gap-2 mb-1">
                                            <h4 class="text-sm font-bold text-slate-900 dark:text-white leading-tight">
                                                Transfer Masuk {{ $transfer->transfer_number }}
                                            </h4>
                                            <span class="text-[9px] font-extrabold text-blue-600 bg-blue-50 dark:bg-blue-900/40 dark:text-blue-300 px-2 py-0.5 rounded-full flex-shrink-0">
                                                In Transit
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-600 dark:text-slate-400 leading-snug mb-1">
                                            Dari <span class="font-bold text-slate-800 dark:text-slate-200">{{ $transfer->fromBranch?->name ?? '-' }}</span>
                                            • {{ $transfer->items_count }} produk ({{ number_format((int) $transfer->total_qty) }} unit)
                                        </p>
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500">
                                            Dikirim {{ ($transfer->in_transit_at ?? $transfer->updated_at ?? $transfer->created_at)?->diffForHumans() }}
                                        </p>
                                        <div class="flex items-center justify-between mt-3 pt-3 border-t border-slate-100 dark:border-slate-700/50">
                                            <span class="text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                                                Menunggu konfirmasi terima barang
                                            </span>
                                            @if($canOpenTransfer)
                                                <a href="{{ $transferUrlResolver($transfer) }}" class="text-[11px] font-black text-primary dark:text-blue-400 hover:underline flex items-center gap-1">
                                                    <i class="ph-bold ph-inbox"></i> Terima Barang
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-10 opacity-60">
                                    <i class="ph-duotone ph-truck text-4xl text-slate-400 mb-2"></i>
                                    <p class="text-xs font-bold text-slate-500">Tidak ada barang transfer masuk untuk cabang ini.</p>
                                </div>
                            @endforelse
                        </div>

                        <!-- TAB: TUGAS & INFORMASI -->
                        <div x-show="activeTab === 'tugas'" class="space-y-3" x-transition.opacity style="display: none;">
                            @forelse($taskNotifications as $notif)
                                @php
                                    $isAnnouncement = (bool) ($notif->data['is_announcement'] ?? (($notif->data['type'] ?? '') === 'informasi'));
                                @endphp
                                <div class="p-3.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
                                    <div class="absolute left-0 top-0 bottom-0 w-1.5 {{ $isAnnouncement ? 'bg-blue-500' : 'bg-amber-500' }}"></div>
                                    <div class="pl-2">
                                        <div class="flex items-start justify-between gap-2 mb-1">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                @if($isAnnouncement)
                                                    <span class="inline-flex items-center gap-1 text-[9px] font-black uppercase tracking-wider text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-900/40 px-1.5 py-0.5 rounded flex-shrink-0">
                                                        <i class="ph-bold ph-megaphone"></i> Informasi
                                                    </span>
                                                @endif
                                                <h4 class="text-sm font-bold text-slate-900 dark:text-white leading-tight truncate">{{ $notif->data['title'] ?? ($isAnnouncement ? 'Informasi' : 'Tugas Baru') }}</h4>
                                            </div>
                                            <span class="text-[9px] font-extrabold text-slate-500 bg-slate-100 dark:bg-slate-700 px-2 py-0.5 rounded-full flex-shrink-0">{{ $notif->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-xs text-slate-600 dark:text-slate-400 leading-snug mb-2">{{ $notif->data['message'] ?? '' }}</p>
                                        <div class="text-right mt-2">
                                            @if(!$isAnnouncement && isset($notif->data['task_id']))
                                                <button wire:click="completeTask('{{ $notif->id }}', '{{ $notif->data['task_id'] }}')" class="text-[11px] font-black text-primary dark:text-blue-400 hover:underline cursor-pointer">Selesai &check;</button>
                                            @else
                                                <button wire:click="markAsRead('{{ $notif->id }}')" class="text-[11px] font-black text-primary dark:text-blue-400 hover:underline cursor-pointer">Tandai Dibaca &check;</button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-10 opacity-60">
                                    <i class="ph-duotone ph-check-circle text-4xl text-slate-400 mb-2"></i>
                                    <p class="text-xs font-bold text-slate-500">Tidak ada tugas atau informasi baru.</p>
                                </div>
                            @endforelse
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{--
    Komponen Navbar Global POS — <x-pos.navbar ...>
    ================================================
    Props:
      - pageTitle       : string  — judul halaman (wajib)
      - pageSubtitle    : string  — subjudul halaman (opsional)
      - pageIcon        : string  — class icon Phosphor (opsional)
      - backUrl         : string  — URL tombol kembali, default → pos.front-office
      - backLabel       : string  — label tombol kembali, default 'Dashboard'
      - activeSessionInfo : array|null — info sesi aktif
      - todaySalesTotal : int     — total penjualan hari ini (untuk POS Kasir)
      - branches        : Collection — daftar cabang (untuk POS Kasir)
      - selectedBranchId: mixed   — cabang yang dipilih (untuk POS Kasir)
      - showBranchSelector : bool — tampilkan dropdown cabang
      - showCloseSession   : bool — tampilkan tombol Tutup Sesi
      - extraActions    : slot    — slot untuk tombol aksi tambahan di kanan
--}}
@props([
    'pageTitle'          => 'Point of Sale',
    'showBack'           => false,
    'backUrl'            => null,
    'backLabel'          => 'Dashboard',
    'activeSessionInfo'  => null,
    'todaySalesTotal'    => null,
    'branches'           => [],
    'selectedBranchId'   => null,
    'showBranchSelector' => false,
    'showCloseSession'   => false,
    'showSidebarToggle'  => true,
    'showNotifications'  => true,
    'showAttendance'     => true,
    'showCashSession'    => true,
    'showClock'          => true,
])

@php
    extract(\App\Helpers\PosNavbarHelper::getContext($activeSessionInfo, $backUrl, $branches));
    $canAccessAttendanceMenu = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.attendances.view');
    $canCloseCashSession = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.cash_session.close');
    $canShowBack = $showBack && ($resolvedBackUrl !== '/backoffice' || \App\Helpers\PermissionHelper::canAccessBackoffice(Auth::user()));
    $initialUnreadNotificationsCount = 0;
    if ($showNotifications && Auth::check()) {
        $initialUnreadNotificationsCount = auth()->user()?->unreadNotifications()->count() ?? 0;
        try {
            $activeBranchForNotif = \App\Helpers\BranchHelper::getActiveBranchId();
            if ($activeBranchForNotif) {
                $initialUnreadNotificationsCount += \App\Models\StockTransfer::query()
                    ->where('to_branch_id', $activeBranchForNotif)
                    ->whereIn('status', ['IN_TRANSIT', 'APPROVED'])
                    ->count();
            }
        } catch (\Throwable $e) {
            // Ignore when user has no assigned branch yet
        }
    }
@endphp

<header 
    x-data="{
        mobileMenuOpen: false,
        unreadCount: {{ $initialUnreadNotificationsCount }},
        todaySales: @js(number_format($todaySalesTotal ?? 0, 0, ',', '.')),
        confirmSwitchModal: false,
        targetBranchName: '',
        targetBranchUrl: '',
        requestBranchSwitch(name, url) {
            this.targetBranchName = name;
            this.targetBranchUrl = url;
            this.confirmSwitchModal = true;
        },
        confirmBranchSwitch() {
            if (this.targetBranchUrl) {
                window.location.href = this.targetBranchUrl;
            }
        }
    }"
    @keydown.escape.window="confirmSwitchModal = false"
    @request-branch-switch.window="requestBranchSwitch($event.detail.name, $event.detail.url)"
    @notifications-updated.window="unreadCount = $event.detail.count"
    @pos-today-sales-updated.window="todaySales = $event.detail.formatted"
    class="bg-white dark:bg-slate-800 px-3 sm:px-6 py-2.5 sm:py-3.5 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between sticky top-0 z-30 transition-colors flex-shrink-0 w-full min-w-0 shadow-xs"
>

    {{-- ====== LEFT: Sidebar Toggle + Back Button + Page Identity ====== --}}
    <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1 sm:flex-initial mr-2">
        {{-- Tombol Toggle Collapse / Expand Sidebar --}}
        @if ($showSidebarToggle)
            <button
                onclick="window.dispatchEvent(new CustomEvent('toggle-sidebar'))"
                type="button"
                class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 flex items-center justify-center transition-all cursor-pointer flex-shrink-0 shadow-xs active:scale-95"
                title="Buka / Tutup Sidebar Navigasi"
                aria-label="Toggle Sidebar"
            >
                <i class="ph-bold ph-list text-lg"></i>
            </button>
        @endif

        {{-- Tombol Kembali (hanya tampil jika diizinkan) --}}
        @if ($canShowBack)
            <a href="{{ $resolvedBackUrl }}"
               class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-600 dark:text-slate-300 hover:text-primary dark:hover:text-blue-400 flex items-center justify-center transition-all group flex-shrink-0 shadow-xs active:scale-95"
               title="Kembali ke {{ $backLabel }}">
                <i class="ph-bold ph-arrow-left text-base sm:text-lg group-hover:-translate-x-0.5 transition-transform"></i>
            </a>
        @endif

        {{-- Judul & Identitas Halaman (Responsive) --}}
        <div class="min-w-0 flex-1">
            @if ($showSidebarToggle)
                {{-- Halaman FO dengan Sidebar: switcher cabang ada di Sidebar, navbar cukup tampilkan judul halaman --}}
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base lg:text-lg font-black text-slate-900 dark:text-slate-100 tracking-tight leading-tight truncate">
                        {{ $pageTitle }}
                    </h1>
                </div>
            @else
            <!-- Mobile View (< sm): Judul Halaman Prioritas Utama (Halaman POS tanpa Sidebar) -->
            <div class="block sm:hidden">
                <h1 class="text-xs sm:text-sm font-black text-slate-900 dark:text-white truncate leading-tight tracking-tight">
                    {{ $pageTitle }}
                </h1>
                @if ($userBranchList->count() > 1)
                    <div class="relative flex-shrink-0 mt-0.5" x-data="{ openBranchDropdownMobile: false }">
                        <button 
                            @click="openBranchDropdownMobile = !openBranchDropdownMobile"
                            type="button"
                            class="text-[10px] font-bold text-primary dark:text-blue-400 truncate flex items-center gap-1 cursor-pointer hover:underline"
                            title="Klik untuk ganti cabang"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-primary inline-block flex-shrink-0"></span>
                            <span class="truncate">{{ $currentBranchModel?->name ?: ($currentBranchModel?->store_name ?: 'Diego Music Store') }}</span>
                            <i class="ph-bold ph-caret-down text-[9px]"></i>
                        </button>
                        <div 
                            x-show="openBranchDropdownMobile" 
                            @click.away="openBranchDropdownMobile = false" 
                            x-cloak 
                            class="absolute left-0 mt-1 w-56 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-xl z-50 p-1.5 space-y-1"
                        >
                            <div class="px-3 py-1.5 text-[10px] font-black text-slate-400 uppercase tracking-wider border-b border-slate-100 dark:border-slate-700/50">
                                Ganti Cabang Aktif
                            </div>
                            @foreach ($userBranchList as $b)
                                @if ($b->id == $currentActiveBranchId)
                                    <button type="button" @click="openBranchDropdownMobile = false" class="w-full flex items-center justify-between px-3 py-2 text-xs font-bold rounded-xl transition-colors bg-primary text-white cursor-default text-left">
                                        <span>{{ $b->name }}</span>
                                        <i class="ph-bold ph-check text-xs"></i>
                                    </button>
                                @else
                                    <button type="button" @click="openBranchDropdownMobile = false; requestBranchSwitch(@js($b->name), @js(route('pos.switch-branch', $b->id)))" class="w-full flex items-center justify-between px-3 py-2 text-xs font-semibold rounded-xl transition-colors text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer text-left">
                                        <span>{{ $b->name }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @else
                    <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 truncate flex items-center gap-1 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full {{ $currentBranchModel ? 'bg-primary' : (Auth::check() ? 'bg-amber-500' : 'bg-slate-400') }} inline-block flex-shrink-0"></span>
                        <span class="truncate">{{ $currentBranchModel?->store_name ?: ($currentBranchModel?->name ?: (Auth::check() ? 'Belum Ditugaskan' : 'Diego Music Store')) }}</span>
                    </p>
                @endif
            </div>

            <!-- Desktop View (>= sm): Nama Cabang/Toko & Switcher tergabung, Judul Halaman di bawah -->
            <div class="hidden sm:block">
                <div class="flex items-center gap-2">
                    @if ($userBranchList->count() > 1)
                        <div class="relative min-w-0" x-data="{ openBranchDropdown: false }">
                            <button 
                                @click="openBranchDropdown = !openBranchDropdown" 
                                type="button"
                                class="group inline-flex items-center gap-2 -ml-1.5 px-2 py-1 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700/70 transition-all cursor-pointer text-left max-w-full"
                                title="Klik untuk berganti cabang operasional"
                            >
                                <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary dark:text-blue-400 flex items-center justify-center flex-shrink-0">
                                    <i class="ph-bold ph-storefront text-sm"></i>
                                </span>
                                <span class="text-base sm:text-lg lg:text-xl font-black text-slate-900 dark:text-slate-100 tracking-tight leading-none truncate">
                                    {{ $currentBranchModel?->name ?: ($currentBranchModel?->store_name ?: 'Diego Music Store') }}
                                </span>
                                <i class="ph-bold ph-caret-down text-xs text-slate-400 group-hover:text-primary dark:group-hover:text-blue-400 transition-colors flex-shrink-0"></i>
                            </button>

                            <div 
                                x-show="openBranchDropdown" 
                                @click.away="openBranchDropdown = false" 
                                x-cloak 
                                class="absolute left-0 mt-2 w-64 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-xl z-50 p-2 space-y-1"
                            >
                                <div class="px-3 py-1.5 text-[10px] font-black text-slate-400 uppercase tracking-wider border-b border-slate-100 dark:border-slate-700/50">
                                    Ganti Cabang Aktif
                                </div>
                                @foreach ($userBranchList as $b)
                                    @if ($b->id == $currentActiveBranchId)
                                        <button type="button" @click="openBranchDropdown = false" class="w-full flex items-center justify-between px-3 py-2 text-xs font-bold rounded-xl transition-colors bg-primary text-white cursor-default text-left">
                                            <div class="truncate">
                                                <div class="font-bold">{{ $b->name }}</div>
                                                @if ($b->store_name || $b->city)
                                                    <div class="text-[10px] opacity-75 font-normal">{{ $b->store_name ?: $b->city }}</div>
                                                @endif
                                            </div>
                                            <i class="ph-bold ph-check text-sm shrink-0"></i>
                                        </button>
                                    @else
                                        <button type="button" @click="openBranchDropdown = false; requestBranchSwitch(@js($b->name), @js(route('pos.switch-branch', $b->id)))" class="w-full flex items-center justify-between px-3 py-2 text-xs font-semibold rounded-xl transition-colors text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer text-left">
                                            <div class="truncate">
                                                <div class="font-bold">{{ $b->name }}</div>
                                                @if ($b->store_name || $b->city)
                                                    <div class="text-[10px] opacity-75 font-normal">{{ $b->store_name ?: $b->city }}</div>
                                                @endif
                                            </div>
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @else
                        <h1 class="text-base sm:text-lg lg:text-xl font-black text-slate-900 dark:text-slate-100 tracking-tight leading-none truncate">
                            {{ $currentBranchModel?->name ?: ($currentBranchModel?->store_name ?: 'Diego Music Store') }}
                        </h1>
                        @if (!$currentBranchModel && Auth::check())
                            <span class="px-2.5 py-0.5 bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-300 dark:border-amber-800 rounded-full text-xs font-bold inline-block flex-shrink-0">
                                Belum Ditugaskan
                            </span>
                        @endif
                    @endif
                </div>
                <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mt-1 truncate">
                    {{ $pageTitle }}
                </p>
            </div>
            @endif
        </div>
    </div>

    {{-- ====== RIGHT (DESKTOP): Full Action Toolbar (>= md) ====== --}}
    <div class="hidden md:flex items-center gap-2 lg:gap-2.5 flex-shrink-0">

        {{-- Slot Aksi Tambahan (custom per halaman) --}}
        {{ $slot }}

        {{-- Tombol Pintar Presensi (Smart Detection) - Khusus Karyawan --}}
        @if ($showAttendance && Auth::check() && !$isOwner && $currentEmployee && $canAccessAttendanceMenu)
            @if ($clockState === 'not_clocked_in')
                <a
                    href="{{ route('pos.attendances') }}?action=clock_in"
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black shadow-sm hover:shadow-md transition-all cursor-pointer group flex-shrink-0"
                    title="Klik untuk Clock In (Absen Masuk)"
                >
                    <i class="ph-bold ph-sign-in text-base group-hover:scale-110 transition-transform"></i>
                    <span>Clock In</span>
                </a>
            @elseif ($clockState === 'clocked_in')
                <a
                    href="{{ route('pos.attendances') }}?action=clock_out"
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-black shadow-sm hover:shadow-md transition-all cursor-pointer group flex-shrink-0"
                    title="Masuk jam {{ $clockInTimeText }}. Klik untuk Clock Out (Absen Pulang)"
                >
                    <i class="ph-bold ph-sign-out text-base group-hover:scale-110 transition-transform"></i>
                    <div class="flex flex-col text-left leading-none">
                        <span class="font-extrabold">Clock Out</span>
                        <span class="text-[9px] opacity-90 mt-0.5">In: {{ $clockInTimeText }}</span>
                    </div>
                </a>
            @elseif ($clockState === 'clocked_out')
                <div
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold flex-shrink-0"
                    title="Presensi hari ini telah selesai"
                >
                    <i class="ph-bold ph-check-circle text-base text-emerald-500"></i>
                    <div class="flex flex-col text-left leading-none">
                        <span class="font-extrabold text-[11px]">Selesai</span>
                        @if ($clockInTimeText && $clockOutTimeText)
                            <span class="text-[9px] opacity-75">{{ $clockInTimeText }} - {{ $clockOutTimeText }}</span>
                        @endif
                    </div>
                </div>
            @endif
        @endif

        {{-- Widget Presensi Karyawan & Kuota Off-Day --}}
        @if ($showAttendance && $currentEmployee && $canAccessAttendanceMenu)
            <div class="relative flex-shrink-0" x-data="{ openAttendanceModal: false }">
                <button
                    @click="openAttendanceModal = !openAttendanceModal"
                    type="button"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition-all cursor-pointer shadow-xs {{ $isOverQuota ? 'bg-rose-600 text-white border-rose-500 animate-pulse shadow-rose-500/30' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
                    title="Widget Presensi & Off Day Karyawan: {{ $usedOffDays }}/{{ $quotaOffDays }} Hari"
                >
                    <i class="ph-bold {{ $isOverQuota ? 'ph-warning-circle text-base text-white' : 'ph-clock text-base text-primary dark:text-blue-400' }}"></i>

                    <div class="flex flex-col text-left leading-none">
                        <div class="flex items-center gap-1.5 text-[11px]">
                            <span class="font-extrabold">Off Day:</span>
                            <span>{{ $usedOffDays }} / {{ $quotaOffDays }} Hari</span>
                            @if ($isOverQuota)
                                <span class="bg-white text-rose-700 text-[10px] font-black px-1.5 py-0.5 rounded-full uppercase tracking-wider">OVER!</span>
                            @endif
                        </div>
                        <div class="text-[10px] font-semibold opacity-80 mt-0.5">
                            Hari Ini: <span class="capitalize font-bold">{{ $todayStatusText }}</span>
                        </div>
                    </div>
                </button>

                <!-- Popup Modal Presensi -->
                <div
                    x-show="openAttendanceModal"
                    @click.away="openAttendanceModal = false"
                    x-cloak
                    class="absolute right-0 mt-2 w-80 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-xl z-50 p-4 space-y-3"
                >
                    <div class="flex items-center justify-between border-b border-slate-150 dark:border-slate-700 pb-2">
                        <div class="flex items-center gap-2">
                            <i class="ph-bold ph-user-check text-primary dark:text-blue-400"></i>
                            <h4 class="text-xs font-black text-slate-800 dark:text-slate-100 uppercase tracking-wider">Status Presensi {{ $currentEmployee->name }}</h4>
                        </div>
                        <button @click="openAttendanceModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                            <i class="ph-bold ph-x text-sm"></i>
                        </button>
                    </div>

                    <!-- Off Day Progress Bar -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-bold">
                            <span class="text-slate-500 dark:text-slate-400">Penggunaan Off Day Bulan Ini</span>
                            <span class="{{ $isOverQuota ? 'text-rose-600 dark:text-rose-400 font-extrabold' : 'text-slate-700 dark:text-slate-200' }}">
                                {{ $usedOffDays }} / {{ $quotaOffDays }} Hari
                            </span>
                        </div>
                        <div class="w-full bg-slate-100 dark:bg-slate-700 h-2 rounded-full overflow-hidden">
                            @php
                                $percent = min(100, ($usedOffDays / max(1, $quotaOffDays)) * 100);
                            @endphp
                            <div class="h-full transition-all duration-300 {{ $isOverQuota ? 'bg-rose-500' : 'bg-primary dark:bg-blue-500' }}" style="width: {{ $percent }}%;"></div>
                        </div>
                        @if ($isOverQuota)
                            <p class="text-[11px] font-extrabold text-rose-600 dark:text-rose-400 flex items-center gap-1 mt-1">
                                <i class="ph-bold ph-warning"></i>
                                Perhatian: Jatah Off Day telah melebihi kuota sebanyak {{ $overCount }} hari!
                            </p>
                        @endif
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 pt-1">
                            Status Hari Ini: <span class="font-bold text-slate-800 dark:text-slate-200">{{ $todayStatusText }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Status Sesi Kasir --}}
        @if ($showCashSession)
            @if (!empty($activeSessionInfo))
                <div class="flex items-center gap-1.5 flex-shrink-0">
                    <div class="flex items-center gap-2 px-3 py-1.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/50 dark:border-emerald-800/40 rounded-xl text-left"
                         title="Sesi ID: #{{ $activeSessionInfo['id'] }} • Dibuka: {{ $activeSessionInfo['opened_by'] ?? 'Kasir' }} • Modal: Rp {{ number_format($activeSessionInfo['opening_cash'], 0, ',', '.') }}">
                        <span class="relative flex h-2 w-2 flex-shrink-0">
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <div class="leading-none">
                            <div class="text-xs font-black text-emerald-800 dark:text-emerald-300 uppercase tracking-wider">
                                Sesi: {{ $activeSessionInfo['opened_by'] ?? (auth()->user()->name ?? 'Kasir') }}
                            </div>
                            <div class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 mt-0.5">
                                {{ substr($activeSessionInfo['opened_at'], -5) }} • Rp {{ number_format($activeSessionInfo['opening_cash'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Tutup Sesi (opsional) --}}
                    @if ($showCloseSession && $canCloseCashSession)
                        <button
                            type="button"
                            @click="$dispatch('confirm-open', {
                                title: 'Tutup Sesi Kasir?',
                                message: 'Anda akan dialihkan ke halaman penutupan sesi untuk mencatat kas fisik dan mencetak Z-Report.',
                                onConfirm: 'redirect:{{ route('pos.session') }}',
                                confirmLabel: 'Ya, Tutup Sesi',
                                isDanger: true
                            })"
                            class="flex items-center gap-1 px-3 py-2 text-xs font-black text-white bg-rose-600 hover:bg-rose-700 active:scale-95 rounded-xl shadow-xs transition-all cursor-pointer flex-shrink-0"
                            title="Tutup Sesi Kasir"
                        >
                            <i class="ph-bold ph-lock-key text-sm"></i>
                            <span>Tutup Sesi</span>
                        </button>
                    @endif
                </div>
            @else
                <div class="flex items-center gap-1.5 px-3 py-2 bg-rose-50 dark:bg-rose-950/30 border border-rose-200/50 dark:border-rose-800/40 rounded-xl text-left flex-shrink-0"
                     title="Sesi Kasir Tidak Aktif">
                    <span class="h-2 w-2 rounded-full bg-rose-500 flex-shrink-0"></span>
                    <span class="text-xs font-black text-rose-800 dark:text-rose-350 uppercase tracking-wider leading-none">
                        Sesi Nonaktif
                    </span>
                </div>
            @endif
        @endif


        {{-- Notifications Toggle --}}
        @if ($showNotifications && Auth::check())
            <button @click="$dispatch('open-notifications')"
                    type="button"
                    class="relative w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors flex-shrink-0 cursor-pointer shadow-xs"
                    title="Pusat Notifikasi & Tugas">
                <i class="ph-bold ph-bell text-base"></i>
                {{-- Notification Badge Indicator --}}
                <span x-show="unreadCount > 0" x-cloak class="absolute top-1 right-1 flex h-2.5 w-2.5">
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500 border-2 border-white dark:border-slate-700"></span>
                </span>
                <!-- Number Counter (Desktop) -->
                <span x-show="unreadCount > 0" x-cloak class="absolute -top-1.5 -right-1.5 bg-rose-500 text-white text-[9px] font-black min-w-[16px] h-4 px-1 rounded-full flex items-center justify-center border-2 border-white dark:border-slate-700 shadow-sm" x-text="unreadCount > 99 ? '99+' : unreadCount"></span>
            </button>
        @endif

        {{-- Dark Mode Toggle (Hidden pada < 2xl karena sudah ada di dalam dropdown profil user) --}}
        <button onclick="toggleDarkMode()"
                type="button"
                class="hidden 2xl:flex w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 items-center justify-center hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors flex-shrink-0 cursor-pointer shadow-xs"
                title="Ubah Tema Gelap / Terang">
            <i class="ph-bold ph-sun dark:hidden text-base text-amber-500"></i>
            <i class="ph-bold ph-moon hidden dark:block text-base text-blue-400"></i>
        </button>

        {{-- Divider (Hidden pada < 2xl) --}}
        <div class="hidden 2xl:block h-8 w-[1px] bg-slate-200 dark:bg-slate-700 mx-1 flex-shrink-0"></div>

        @if (Auth::check())
            {{-- Profil User Avatar & Dropdown Menu --}}
            <div class="relative flex-shrink-0" x-data="{ openUserDropdown: false }">
                <button
                    @click="openUserDropdown = !openUserDropdown"
                    type="button"
                    class="flex items-center gap-2 p-1 sm:p-1.5 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700/70 border border-transparent hover:border-slate-200 dark:hover:border-slate-700 transition-all cursor-pointer group active:scale-[0.98]"
                    title="Menu Akun & Pengaturan (Klik untuk Buka)"
                    aria-expanded="false"
                    :aria-expanded="openUserDropdown.toString()"
                >
                    {{-- Avatar --}}
                    <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-slate-200 dark:bg-slate-700 overflow-hidden border border-slate-200 dark:border-slate-600 shadow-xs flex-shrink-0 flex items-center justify-center font-bold text-xs text-primary dark:text-blue-400 group-hover:ring-2 group-hover:ring-primary/20 transition-all">
                        @if (auth()->user()?->avatar_full_url)
                            <img src="{{ auth()->user()->avatar_full_url }}"
                                 alt="{{ auth()->user()->name }}"
                                 class="w-full h-full object-cover">
                        @else
                            {{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}
                        @endif
                    </div>

                    {{-- Username & Info --}}
                    <div class="hidden xl:block text-left leading-tight">
                        <div class="text-xs sm:text-sm font-black text-slate-800 dark:text-slate-100 leading-tight flex items-center gap-1">
                            <span class="truncate max-w-[110px]">{{ auth()->user()->name ?? 'Pengguna' }}</span>
                            <i class="ph-bold ph-caret-down text-[10px] text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 transition-transform duration-200" :class="{ 'rotate-180': openUserDropdown }"></i>
                        </div>
                        @if ($todaySalesTotal !== null)
                            <div class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mt-0.5 truncate max-w-[120px]">
                                Penjualan:
                                <span class="text-emerald-600 dark:text-emerald-400 font-extrabold" x-text="'Rp ' + todaySales">
                                    Rp {{ number_format($todaySalesTotal, 0, ',', '.') }}
                                </span>
                            </div>
                        @else
                            <div class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mt-0.5 truncate max-w-[120px]">
                                {{ auth()->user()?->roles->first()?->name ?? 'Kasir' }}
                            </div>
                        @endif
                    </div>

                    {{-- Caret indicator on < xl --}}
                    <i class="ph-bold ph-caret-down text-xs text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 block xl:hidden"></i>
                </button>

                <!-- Dropdown Menu Panel -->
                <div
                    x-show="openUserDropdown"
                    @click.away="openUserDropdown = false"
                    x-cloak
                    class="absolute right-0 mt-2 w-64 sm:w-72 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl z-50 p-2 space-y-2 animate-in fade-in slide-in-from-top-2 duration-150"
                >
                    {{-- Header Profil di dalam Dropdown --}}
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700/50 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-slate-200 dark:bg-slate-700 overflow-hidden border border-slate-200 dark:border-slate-600 shadow-xs flex-shrink-0 flex items-center justify-center font-bold text-sm text-primary dark:text-blue-400">
                            @if (auth()->user()?->avatar_full_url)
                                <img src="{{ auth()->user()->avatar_full_url }}"
                                     alt="{{ auth()->user()->name }}"
                                     class="w-full h-full object-cover">
                            @else
                                {{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs sm:text-sm font-black text-slate-900 dark:text-white truncate">
                                {{ auth()->user()->name ?? 'Pengguna' }}
                            </div>
                            <div class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mt-0.5 truncate">
                                {{ auth()->user()?->roles->first()?->name ?? 'Kasir' }} • {{ $currentBranchModel?->name ?: 'Belum Ditugaskan' }}
                            </div>
                            @if ($todaySalesTotal !== null)
                                <div class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">
                                    Penjualan: <span x-text="'Rp ' + todaySales">Rp {{ number_format($todaySalesTotal, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Action Menu List --}}
                    <div class="space-y-1">
                        {{-- 1. Edit Profil Saya --}}
                        <button
                            type="button"
                            @click="openUserDropdown = false; $dispatch('open-pos-profile-modal', { tab: 'profile' })"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer group"
                        >
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-primary dark:text-blue-400 flex items-center justify-center border border-blue-200/60 dark:border-blue-800/40">
                                    <i class="ph-bold ph-user-circle text-sm"></i>
                                </div>
                                <span>Edit Profil Saya</span>
                            </div>
                            <i class="ph-bold ph-caret-right text-xs text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-300"></i>
                        </button>

                        {{-- 2. Ganti Password --}}
                        <button
                            type="button"
                            @click="openUserDropdown = false; $dispatch('open-pos-profile-modal', { tab: 'password' })"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer group"
                        >
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-200/60 dark:border-indigo-800/40">
                                    <i class="ph-bold ph-lock-key text-sm"></i>
                                </div>
                                <span>Ganti Password</span>
                            </div>
                            <i class="ph-bold ph-caret-right text-xs text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-300"></i>
                        </button>

                        {{-- 3. Toggle Mode Gelap / Terang --}}
                        <button
                            type="button"
                            onclick="toggleDarkMode()"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer group"
                        >
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-blue-950/40 text-amber-500 dark:text-blue-400 flex items-center justify-center border border-amber-200/50 dark:border-blue-800/40">
                                    <i class="ph-bold ph-sun dark:hidden text-sm"></i>
                                    <i class="ph-bold ph-moon hidden dark:block text-sm"></i>
                                </div>
                                <span class="dark:hidden">Mode Gelap</span>
                                <span class="hidden dark:inline">Mode Terang</span>
                            </div>
                            <span class="text-[10px] text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-300">
                                <i class="ph-bold ph-arrows-left-right text-xs"></i>
                            </span>
                        </button>

                        <div class="h-[1px] bg-slate-150 dark:bg-slate-700/70 my-1"></div>

                        {{-- 4. Tombol Logout --}}
                        <form action="{{ route('pos.logout') }}" method="POST" class="w-full">
                            @csrf
                            <button
                                type="submit"
                                class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-xl transition cursor-pointer group"
                            >
                                <div class="w-7 h-7 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center border border-rose-200 dark:border-rose-800/60 group-hover:scale-105 transition-transform">
                                    <i class="ph-bold ph-sign-out text-sm"></i>
                                </div>
                                <span>Keluar / Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Tombol Logout Standalone --}}
            <form action="{{ route('pos.logout') }}" method="POST" class="{{ (!$showCashSession && !$showAttendance) ? 'inline-block' : 'hidden xl:inline-block' }} flex-shrink-0">
                @csrf
                <button type="submit"
                        class="flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-extrabold text-rose-600 dark:text-rose-400 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/60 border border-rose-200 dark:border-rose-800/80 rounded-xl transition-all cursor-pointer shadow-xs active:scale-95 group"
                        title="Logout (Keluar dari Sistem)">
                    <i class="ph-bold ph-sign-out text-base group-hover:scale-110 transition-transform"></i>
                    <span>Logout</span>
                </button>
            </form>
        @else
            <a href="{{ route('pos.login') }}"
               class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-primary hover:bg-primary/90 text-white rounded-xl text-xs font-black shadow-xs hover:shadow-md transition-all cursor-pointer flex-shrink-0"
               title="Masuk ke Akun">
                <i class="ph-bold ph-sign-in text-base"></i>
                <span>Masuk</span>
            </a>
        @endif

        {{-- Jam & Tanggal (Far Right) --}}
        @if ($showClock)
            <div class="hidden lg:flex flex-col items-end justify-center min-w-[80px] leading-tight text-right flex-shrink-0 pl-1">
                <span class="text-xs font-black text-slate-800 dark:text-slate-200">
                    {{ now()->format('d M Y') }}
                </span>
                <span id="pos-realtime-clock" class="text-[11px] font-bold text-slate-500 dark:text-slate-400 mt-0.5">
                    00:00:00
                </span>
            </div>
        @endif

    </div>

    {{-- ====== RIGHT (MOBILE / TABLET COMPACT): Lean & Clean (< md) ====== --}}
    <div class="flex md:hidden items-center gap-1.5 flex-shrink-0">

        {{-- Slot Aksi Tambahan jika ada --}}
        {{ $slot }}

        {{-- Tombol Ringkas Presensi Clock In / Out - Khusus Karyawan --}}
        @if ($showAttendance && Auth::check() && !$isOwner && $currentEmployee && $canAccessAttendanceMenu)
            @if ($clockState === 'not_clocked_in')
                <a
                    href="{{ route('pos.attendances') }}?action=clock_in"
                    class="w-9 h-9 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white flex items-center justify-center shadow-xs active:scale-95 transition-all flex-shrink-0"
                    title="Clock In (Absen Masuk)"
                >
                    <i class="ph-bold ph-sign-in text-base"></i>
                </a>
            @elseif ($clockState === 'clocked_in')
                <a
                    href="{{ route('pos.attendances') }}?action=clock_out"
                    class="w-9 h-9 rounded-xl bg-amber-600 hover:bg-amber-700 text-white flex items-center justify-center shadow-xs active:scale-95 transition-all flex-shrink-0"
                    title="Clock Out (In: {{ $clockInTimeText }})"
                >
                    <i class="ph-bold ph-sign-out text-base"></i>
                </a>
            @elseif ($clockState === 'clocked_out')
                <div
                    class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-700 text-emerald-500 flex items-center justify-center border border-slate-200 dark:border-slate-600 flex-shrink-0"
                    title="Presensi Selesai"
                >
                    <i class="ph-bold ph-check-circle text-base"></i>
                </div>
            @endif
        @endif

        {{-- Notifications Toggle (Mobile) --}}
        @if ($showNotifications && Auth::check())
            <button @click="$dispatch('open-notifications')"
                    type="button"
                    class="relative w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors flex-shrink-0 cursor-pointer shadow-xs">
                <i class="ph-bold ph-bell text-base"></i>
                {{-- Notification Badge Indicator --}}
                <span x-show="unreadCount > 0" x-cloak class="absolute top-1 right-1 flex h-2.5 w-2.5">
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500 border-2 border-white dark:border-slate-700"></span>
                </span>
                <!-- Number Counter (Mobile) -->
                <span x-show="unreadCount > 0" x-cloak class="absolute -top-1 -right-1 bg-rose-500 text-white text-[9px] font-black min-w-[16px] h-4 px-1 rounded-full flex items-center justify-center border-2 border-white dark:border-slate-700 shadow-sm" x-text="unreadCount > 99 ? '99+' : unreadCount"></span>
            </button>
        @endif

        @if (Auth::check())
            {{-- Tombol Pemicu Mobile Action Drawer --}}
            <button
                @click="mobileMenuOpen = true"
                type="button"
                class="flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 hover:bg-slate-200 dark:hover:bg-slate-600 transition-all cursor-pointer active:scale-95 flex-shrink-0"
                title="Menu & Akun Kasir"
                aria-label="Buka Menu Akun"
            >
                <div class="relative w-7 h-7 rounded-lg overflow-hidden border border-white dark:border-slate-700 shadow-xs flex-shrink-0 flex items-center justify-center bg-slate-200 dark:bg-slate-700 font-bold text-[10px] text-primary dark:text-blue-400">
                    @if (auth()->user()?->avatar_full_url)
                        <img src="{{ auth()->user()->avatar_full_url }}"
                             alt="Profile"
                             class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}
                    @endif
                    @if (!empty($activeSessionInfo))
                        <span class="absolute bottom-0 right-0 w-2 h-2 bg-emerald-500 rounded-full border border-white dark:border-slate-800"></span>
                    @endif
                </div>
                <i class="ph-bold ph-dots-three-vertical text-slate-500 dark:text-slate-300 text-sm pr-0.5"></i>
            </button>
        @else
            <a href="{{ route('pos.login') }}"
               class="flex items-center justify-center w-8 h-8 rounded-xl bg-primary text-white text-xs font-black shadow-xs active:scale-95 flex-shrink-0"
               title="Masuk ke Akun">
                <i class="ph-bold ph-sign-in text-base"></i>
            </a>
        @endif

    </div>

    {{-- ====== MOBILE ACTION SHEET DRAWER ====== --}}
    @if (Auth::check())
    <template x-teleport="body">
    <div
        x-show="mobileMenuOpen"
        @keydown.escape.window="mobileMenuOpen = false"
        class="fixed inset-0 z-50 md:hidden flex flex-col justify-end"
        x-cloak
    >
        <!-- Backdrop -->
        <div
            x-show="mobileMenuOpen"
            @click="mobileMenuOpen = false"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-950/75"
        ></div>

        <!-- Bottom Sheet Panel -->
        <div
            x-show="mobileMenuOpen"
            @click.away="mobileMenuOpen = false"
            x-transition:enter="transition ease-out duration-250 transform"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            class="relative bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 rounded-t-3xl shadow-2xl p-5 max-h-[85vh] overflow-y-auto space-y-4 no-scrollbar z-10"
        >
            <!-- Handle Drag Pill -->
            <div class="w-12 h-1.5 bg-slate-200 dark:bg-slate-700 rounded-full mx-auto mb-1"></div>

            <!-- Header Info User -->
            <div class="flex items-center justify-between border-b border-slate-150 dark:border-slate-800 pb-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-11 h-11 rounded-2xl bg-primary/10 text-primary dark:text-blue-400 overflow-hidden border border-primary/20 flex items-center justify-center font-black text-sm shadow-xs flex-shrink-0">
                        @if (auth()->user()?->avatar_full_url)
                            <img src="{{ auth()->user()->avatar_full_url }}" alt="{{ auth()->user()->name }}" class="w-full h-full object-cover">
                        @else
                            {{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-black text-slate-900 dark:text-white leading-tight truncate">
                            {{ auth()->user()->name ?? 'Pengguna' }}
                        </div>
                        <div class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mt-0.5 truncate">
                            {{ auth()->user()?->roles->first()?->name ?? 'Kasir' }} &bull; {{ $currentBranchModel?->name ?: 'Belum Ditugaskan' }}
                        </div>
                    </div>
                </div>
                <button
                    type="button"
                    @click="mobileMenuOpen = false"
                    class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 flex items-center justify-center cursor-pointer flex-shrink-0"
                    title="Tutup Menu"
                >
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>

            <!-- Quick Account Actions (Mobile) -->
            <div class="grid grid-cols-2 gap-2">
                <button
                    type="button"
                    @click="mobileMenuOpen = false; $dispatch('open-pos-profile-modal', { tab: 'profile' })"
                    class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-blue-50 dark:bg-blue-950/30 text-primary dark:text-blue-400 border border-blue-200/80 dark:border-blue-800/60 text-xs font-extrabold cursor-pointer"
                >
                    <i class="ph-bold ph-user-gear text-sm"></i>
                    <span>Edit Profil</span>
                </button>
                <button
                    type="button"
                    @click="mobileMenuOpen = false; $dispatch('open-pos-profile-modal', { tab: 'password' })"
                    class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-extrabold cursor-pointer"
                >
                    <i class="ph-bold ph-lock-key text-sm"></i>
                    <span>Ganti Password</span>
                </button>
            </div>

            <!-- Status Sesi Kasir -->
            @if ($showCashSession)
            <div class="p-3.5 rounded-2xl border {{ !empty($activeSessionInfo) ? 'bg-emerald-50/60 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/40' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700/60' }} space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2 font-black {{ !empty($activeSessionInfo) ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-500 dark:text-slate-400' }}">
                        <span class="w-2 h-2 rounded-full {{ !empty($activeSessionInfo) ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                        <span>{{ !empty($activeSessionInfo) ? 'Sesi Kasir Aktif' : 'Sesi Kasir Tidak Aktif' }}</span>
                    </div>
                    @if (!empty($activeSessionInfo))
                        <span class="text-[11px] font-extrabold text-emerald-800 dark:text-emerald-200">
                            Modal: Rp {{ number_format($activeSessionInfo['opening_cash'] ?? 0, 0, ',', '.') }}
                        </span>
                    @endif
                </div>
                @if (!empty($activeSessionInfo))
                    <div class="text-[11px] text-slate-600 dark:text-slate-400 flex items-center justify-between pt-1 border-t border-emerald-200/50 dark:border-emerald-800/30">
                        <span>Dibuka: {{ $activeSessionInfo['opened_by'] ?? (auth()->user()?->name ?? 'Kasir') }} ({{ !empty($activeSessionInfo['opened_at']) ? substr($activeSessionInfo['opened_at'], -5) : '--:--' }} WIB)</span>
                        @if ($showCloseSession && $canCloseCashSession)
                            <button
                                type="button"
                                @click="mobileMenuOpen = false; $dispatch('confirm-open', {
                                    title: 'Tutup Sesi Kasir?',
                                    message: 'Anda akan dialihkan ke halaman penutupan sesi untuk mencatat kas fisik dan mencetak Z-Report.',
                                    onConfirm: 'redirect:{{ route('pos.session') }}',
                                    confirmLabel: 'Ya, Tutup Sesi',
                                    isDanger: true
                                })"
                                class="text-[11px] font-black text-rose-600 dark:text-rose-400 hover:underline cursor-pointer"
                            >
                                Tutup Sesi &rarr;
                            </button>
                        @endif
                    </div>
                @endif
            </div>
            @endif

            <!-- Status Presensi & Jatah Off-Day -->
            @if ($showAttendance && $currentEmployee && $canAccessAttendanceMenu)
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60 space-y-2">
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span class="text-slate-500 dark:text-slate-400">Presensi Hari Ini:</span>
                        <span class="font-extrabold text-slate-800 dark:text-white capitalize">{{ $todayStatusText }}</span>
                    </div>
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            <span>Jatah Off Day Bulan Ini</span>
                            <span class="{{ $isOverQuota ? 'text-rose-600 dark:text-rose-400 font-extrabold' : 'text-slate-700 dark:text-slate-200' }}">
                                {{ $usedOffDays }} / {{ $quotaOffDays }} Hari
                            </span>
                        </div>
                        @php
                            $percent = min(100, ($usedOffDays / max(1, $quotaOffDays)) * 100);
                        @endphp
                        <div class="w-full bg-slate-200 dark:bg-slate-700 h-2 rounded-full overflow-hidden">
                            <div class="h-full transition-all duration-300 {{ $isOverQuota ? 'bg-rose-500' : 'bg-primary' }}" style="width: {{ $percent }}%;"></div>
                        </div>
                        @if ($isOverQuota)
                            <p class="text-[10px] font-bold text-rose-600 dark:text-rose-400 mt-1">
                                Perhatian: Melebihi kuota sebanyak {{ $overCount }} hari!
                            </p>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Ganti Cabang Aktif (Jika Punya Akses > 1 Cabang) -->
            @if ($userBranchList->count() > 1)
                <div class="space-y-1.5">
                    <label class="block text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                        Pilih Cabang Aktif
                    </label>
                    <div class="grid grid-cols-1 gap-1.5 max-h-40 overflow-y-auto no-scrollbar">
                        @foreach ($userBranchList as $b)
                            <a
                                href="{{ route('pos.switch-branch', $b->id) }}"
                                class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition {{ $b->id == $currentActiveBranchId ? 'bg-primary text-white shadow-xs shadow-primary/20' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
                            >
                                <span>{{ $b->name }}</span>
                                @if ($b->id == $currentActiveBranchId)
                                    <i class="ph-bold ph-check text-sm"></i>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Pengaturan Cepat: Mode Gelap & Logout -->
            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-150 dark:border-slate-800">
                <!-- Tombol Mode Gelap -->
                <button
                    type="button"
                    onclick="toggleDarkMode()"
                    class="flex items-center justify-center gap-2 p-3 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-black hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer"
                >
                    <i class="ph-bold ph-sun dark:hidden text-base text-amber-500"></i>
                    <i class="ph-bold ph-moon hidden dark:block text-base text-blue-400"></i>
                    <span class="dark:hidden">Mode Gelap</span>
                    <span class="hidden dark:inline">Mode Terang</span>
                </button>

                <!-- Tombol Logout -->
                <form action="{{ route('pos.logout') }}" method="POST" class="w-full">
                    @csrf
                    <button
                        type="submit"
                        class="w-full flex items-center justify-center gap-2 p-3 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800/80 rounded-xl text-xs font-black hover:bg-rose-100 dark:hover:bg-rose-900/60 transition cursor-pointer"
                    >
                        <i class="ph-bold ph-sign-out text-base"></i>
                        <span>Keluar / Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
    </template>
    @endif

    @if ($userBranchList->count() > 1)
    {{-- ====== MODAL KONFIRMASI PINDAH CABANG ====== --}}
    <template x-teleport="body">
        <div
            x-show="confirmSwitchModal"
            x-cloak
            x-transition.opacity.duration.200ms
            style="z-index: 9999;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            @click.self="confirmSwitchModal = false"
        >
            <div
                x-show="confirmSwitchModal"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="w-full max-w-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl overflow-hidden"
            >
                <div class="p-5">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary dark:text-blue-400 flex items-center justify-center flex-shrink-0">
                            <i class="ph-bold ph-storefront text-xl"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-black text-slate-900 dark:text-white leading-tight">
                                Konfirmasi Pindah Cabang
                            </h3>
                            <p class="text-xs text-slate-600 dark:text-slate-400 mt-1.5 leading-relaxed">
                                Apakah Anda yakin ingin berpindah ke cabang
                                <span class="font-bold text-slate-900 dark:text-white" x-text="targetBranchName"></span>?
                                Data POS, stok, dan transaksi akan disesuaikan dengan cabang tersebut.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="confirmSwitchModal = false"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="confirmBranchSwitch()"
                        class="px-4 py-2 rounded-xl text-xs font-black text-white bg-primary hover:bg-primary/90 shadow-sm transition cursor-pointer flex items-center gap-1.5"
                    >
                        <i class="ph-bold ph-arrows-left-right text-sm"></i>
                        <span>Ya, Pindah Cabang</span>
                    </button>
                </div>
            </div>
        </div>
    </template>
    @endif
</header>

@if ($showNotifications && Auth::check())
<!-- NOTIFICATIONS RIGHT SLIDE-OVER (Global - Livewire) -->
<livewire:pos-notification-drawer />
@endif

<script>
    function toggleDarkMode() {
        if (document.documentElement.classList.contains('dark')) {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        } else {
            document.documentElement.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        }
    }

    (function () {
        const el = document.getElementById('pos-realtime-clock');
        if (!el) return;
        function tick() {
            el.textContent = new Date().toLocaleTimeString('id-ID', {
                hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
            }).replace(/\./g, ':');
        }
        tick();
        setInterval(tick, 1000);
    })();
</script>

@props(['selectedLogoUrl' => null])

@php
    $navUser = auth()->user();

    $sidebarActiveBranchId = null;
    $sidebarCurrentBranch = null;
    $sidebarBranches = collect();
    if ($navUser) {
        try {
            $sidebarActiveBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
            $sidebarCurrentBranch = \App\Models\Branch::find($sidebarActiveBranchId);
            $sidebarBranches = \App\Helpers\BranchHelper::getAllowedBranchesQuery($navUser)->get();
        } catch (\Throwable $e) {
            $sidebarActiveBranchId = null;
            $sidebarCurrentBranch = null;
            $sidebarBranches = collect();
        }
    }

    $effectiveLogoUrl = $selectedLogoUrl;
    if ((empty($effectiveLogoUrl) || $effectiveLogoUrl === '/storage' || $effectiveLogoUrl === '/storage/') && !empty($sidebarCurrentBranch?->logo_path)) {
        $effectiveLogoUrl = \Illuminate\Support\Facades\Storage::url($sidebarCurrentBranch->logo_path);
    }
    $hasLogo = !empty($effectiveLogoUrl) && $effectiveLogoUrl !== '/storage' && $effectiveLogoUrl !== '/storage/';
    $sidebarBranchTitle = $sidebarCurrentBranch?->name ?: ($sidebarCurrentBranch?->store_name ?: 'Diego Music Store');
    $canSwitchBranchInSidebar = $sidebarBranches->count() > 1;
    
    // Route state checks
    $isDashboard       = request()->is('pos/front-office*');
    $isCatalog         = request()->is('pos/catalog*');
    $isPos             = request()->is('pos') || request()->is('pos/login');
    $isSession         = request()->is('pos/session*');
    $isTransactions    = request()->is('pos/transactions*');
    $isSalesQuotations = request()->is('pos/sales-quotations*');
    $isCustomerDeposits = request()->is('pos/customer-deposits*');
    $isDailyCash       = request()->is('pos/daily-cash*');
    $isCustomerPayments = request()->is('pos/customer-payments*');
    $isServiceManagement = request()->is('pos/service-management*');
    $isOperationalReport = request()->routeIs('pos.reports.operational');
    $isEmployees       = request()->is('pos/employees*');
    $isEmployeeTasks   = request()->is('pos/employee-tasks*');
    $isAttendances     = request()->is('pos/attendances*');
    $isDayOffCalendar  = request()->is('pos/day-off-calendar*');
    $isStockOpnameTasks = request()->is('pos/stock-opname-tasks*');
    $isStockOpnameReview = request()->is('pos/stock-opname-review*');
    $isAttendanceRadiuses = request()->is('pos/attendance-radiuses*');
    $isCommissions     = request()->is('pos/commissions*');
    $isViolations      = request()->is('pos/attendance-violations*');
    $isKpi             = request()->is('pos/kpi-performance*');
    $isPayroll         = request()->is('pos/payroll*');
    $isReports         = request()->is('pos/reports*');
    $isInputData       = request()->is('pos/customers*') || request()->is('pos/users*') || request()->is('pos/units*') || request()->is('pos/customer-labels*') || request()->is('pos/sale-categories*') || request()->is('pos/operational-types*') || request()->is('pos/payment-methods*') || request()->is('pos/vouchers*');
    $isUtility         = request()->is('pos/privileges*') || request()->is('pos/store-profile*') || request()->is('pos/receipt-settings*') || request()->is('pos/barcode-print*') || request()->is('pos/branches*') || request()->is('pos/branch-performance*') || request()->is('pos/whatsapp-settings*');

    // Granular Front Office permissions (allow-list)
    $canMenuDashboard        = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.dashboard.view');
    $canMenuCatalog          = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.catalog.view');
    $canMenuPos              = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.pos.view');
    $canMenuSession          = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.cash_session.view');
    $canMenuTransactions     = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.transactions.view');
    $canMenuSalesQuotations  = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.sales_quotations.view');
    $canMenuDeposits         = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.customer_deposits.view');
    $hasMainSection          = $canMenuDashboard || $canMenuCatalog || $canMenuPos || $canMenuSession || $canMenuTransactions || $canMenuSalesQuotations || $canMenuDeposits;

    $canMenuDailyCash        = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.daily_cash.view');
    $canMenuCustomerPayments = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.customer_payments.view');
    $canMenuService          = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.service.view');
    $canReportOperational    = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.reports.operational');
    $hasOperationalSection   = $canMenuDailyCash || $canMenuCustomerPayments || $canMenuService || $canReportOperational;

    $canMenuEmployees        = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.employees.view');
    $canMenuEmployeeTasks    = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.employee_tasks.view');
    $canMenuDayOff           = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.day_off.view');
    $canMenuOpnameTasks      = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.stock_opname_tasks.view');
    $canMenuOpnameReview     = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.stock_opname_review.view');
    $canMenuAttendances      = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.attendances.view');
    $canMenuRadiuses         = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.attendance_radiuses.view');
    $canMenuViolations       = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.attendance_violations.view');
    $canMenuCommissions      = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.commissions.view');
    $canMenuKpi              = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.kpi.view');
    $canMenuPayroll          = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.payroll.view');
    $hasHrSection            = $canMenuEmployees || $canMenuEmployeeTasks || $canMenuDayOff || $canMenuOpnameTasks || $canMenuOpnameReview || $canMenuAttendances || $canMenuRadiuses || $canMenuViolations || $canMenuCommissions || $canMenuKpi || $canMenuPayroll;

    $canReportSales          = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.reports.sales');
    $canReportSalesQueue     = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.reports.sales_queue');
    $canReportArAging        = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.reports.ar_aging');
    $canReportArSettlement   = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.reports.ar_settlement');
    $canReportDailyCash      = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.reports.daily_cash');
    $canReportStockPrices    = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.reports.stock_prices');
    $hasReportsGroup         = $canReportSales || $canReportOperational || $canReportSalesQueue || $canReportArAging || $canReportArSettlement || $canReportDailyCash || $canReportStockPrices;

    $canMenuCustomers        = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.customers.view');
    $canMenuCustomerLabels   = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.customer_labels.view');
    $canMenuUsers            = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.users.view');
    $canMenuUnits            = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.units.view');
    $canMenuSaleCategories   = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.sale_categories.view');
    $canMenuOperationalTypes = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.operational_types.view');
    $canMenuPaymentMethods   = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.payment_methods.view');
    $canMenuVouchers         = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.vouchers.view');
    $canMenuLoyalty          = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.loyalty.view');
    $hasMasterGroup          = $canMenuCustomers || $canMenuCustomerLabels || $canMenuUsers || $canMenuUnits || $canMenuSaleCategories || $canMenuOperationalTypes || $canMenuPaymentMethods || $canMenuVouchers || $canMenuLoyalty;

    $canMenuPrivileges       = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.privileges.view');
    $canMenuStoreProfile     = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.store_profile.view');
    $canMenuBranches         = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.branches.view');
    $canMenuWhatsapp         = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.whatsapp_settings.view');
    $canMenuBranchPerf       = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.branch_performance.view');
    $canMenuReceiptSettings  = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.receipt_settings.view');
    $canMenuBarcodePrint     = \App\Helpers\PermissionHelper::canAccessFrontofficeFeature($navUser, 'fo.barcode_print.view');
    $hasUtilityGroup         = $canMenuPrivileges || $canMenuStoreProfile || $canMenuBranches || $canMenuWhatsapp || $canMenuBranchPerf || $canMenuReceiptSettings || $canMenuBarcodePrint;

    $hasMasterReportSection  = $hasReportsGroup || $hasMasterGroup || $hasUtilityGroup;
    $canAccessBackoffice     = \App\Helpers\PermissionHelper::canAccessBackoffice($navUser);
@endphp

<div
    x-data="{
        isCollapsed: localStorage.getItem('pos_sidebar_collapsed') === 'true',
        isMobileOpen: false,
        openReports: {{ json_encode($isReports) }},
        openInputData: {{ json_encode($isInputData) }},
        openUtility: {{ json_encode($isUtility) }},
        toggleSidebar() {
            if (window.innerWidth < 768) {
                this.isMobileOpen = !this.isMobileOpen;
            } else {
                this.isCollapsed = !this.isCollapsed;
                localStorage.setItem('pos_sidebar_collapsed', this.isCollapsed);
            }
        },
        closeMobile() {
            this.isMobileOpen = false;
        },
        get isCompact() {
            return this.isCollapsed && !this.isMobileOpen;
        }
    }"
    @toggle-sidebar.window="toggleSidebar()"
    @keydown.escape.window="closeMobile()"
    @resize.window="if (window.innerWidth >= 768) closeMobile()"
    class="w-0 flex-shrink-0 z-40 transition-[width]"
    :class="isCompact ? 'md:w-20' : 'md:w-64'"
>
    <!-- BACKDROP OVERLAY (MOBILE ONLY) -->
    <div
        x-show="isMobileOpen"
        @click="closeMobile()"
        x-transition:enter="transition-opacity ease-linear duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-950/80 z-40 md:hidden"
        x-cloak
    ></div>

    <!-- MAIN SIDEBAR NAVIGATION -->
    <aside
        class="h-screen max-h-screen bg-white dark:bg-slate-900 border-r border-slate-200/80 dark:border-slate-800 flex flex-col shadow-2xl md:shadow-md transition-transform ease-in-out duration-300 overflow-visible fixed inset-y-0 left-0 z-50 md:static md:z-auto w-72 md:w-full -translate-x-full md:translate-x-0"
        :class="isMobileOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
    >
        <!-- BRAND / LOGO HEADER + BRANCH SWITCHER -->
        <div
            class="relative px-3 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between flex-shrink-0 h-[72px]"
            x-data="{ openSidebarBranchMenu: false }"
        >
            @if ($canSwitchBranchInSidebar)
                <button
                    type="button"
                    @click="openSidebarBranchMenu = !openSidebarBranchMenu"
                    x-show="!isCompact"
                    x-cloak
                    class="flex items-center gap-2.5 min-w-0 flex-1 px-1.5 py-1 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer text-left group"
                    title="Klik untuk ganti cabang aktif"
                >
                    @if ($hasLogo)
                        <div class="w-10 h-10 rounded-xl overflow-hidden flex items-center justify-center flex-shrink-0 bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 p-1">
                            <img src="{{ $effectiveLogoUrl }}" alt="Store Logo" class="w-full h-full object-contain">
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-xl overflow-hidden flex items-center justify-center shadow-sm bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-blue-500/20 flex-shrink-0">
                            <i class="ph-bold ph-storefront text-xl"></i>
                        </div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <h2 class="text-xs md:text-sm font-black text-slate-900 dark:text-white tracking-tight truncate leading-tight">
                            {{ $sidebarBranchTitle }}
                        </h2>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse flex-shrink-0"></span>
                            <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider truncate">Ganti Cabang</span>
                        </div>
                    </div>
                    <i class="ph-bold ph-caret-up-down text-xs text-slate-400 group-hover:text-primary dark:group-hover:text-blue-400 flex-shrink-0"></i>
                </button>
            @else
                <div class="flex items-center gap-2.5 min-w-0 flex-1 px-1" x-show="!isCompact" x-cloak>
                    @if ($hasLogo)
                        <div class="w-10 h-10 rounded-xl overflow-hidden flex items-center justify-center flex-shrink-0 bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 p-1">
                            <img src="{{ $effectiveLogoUrl }}" alt="Store Logo" class="w-full h-full object-contain">
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-xl overflow-hidden flex items-center justify-center shadow-sm bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-blue-500/20 flex-shrink-0">
                            <i class="ph-bold ph-storefront text-xl"></i>
                        </div>
                    @endif
                    <div class="min-w-0">
                        <h2 class="text-xs md:text-sm font-black text-slate-900 dark:text-white tracking-tight truncate leading-tight">
                            {{ $sidebarBranchTitle }}
                        </h2>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-wider">Front Office</span>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Mobile Close Button ('X') -->
            <button
                type="button"
                @click="closeMobile()"
                class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-slate-800 dark:hover:text-white flex items-center justify-center md:hidden transition-colors cursor-pointer flex-shrink-0 ml-1"
                title="Tutup Menu"
                aria-label="Tutup Sidebar"
            >
                <i class="ph-bold ph-x text-base"></i>
            </button>

            <!-- Collapsed Icon Only Mode Logo (Desktop) -->
            <div class="w-full flex justify-center" x-show="isCompact" x-cloak>
                <button
                    type="button"
                    @if ($canSwitchBranchInSidebar)
                        @click="openSidebarBranchMenu = !openSidebarBranchMenu"
                        title="{{ $sidebarBranchTitle }} — Klik untuk ganti cabang"
                        class="cursor-pointer rounded-xl hover:ring-2 hover:ring-primary/30 transition-all"
                    @else
                        title="{{ $sidebarBranchTitle }}"
                    @endif
                >
                    @if ($hasLogo)
                        <div class="w-11 h-11 rounded-xl overflow-hidden flex items-center justify-center flex-shrink-0 bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 p-1">
                            <img src="{{ $effectiveLogoUrl }}" alt="Store Logo" class="w-full h-full object-contain">
                        </div>
                    @else
                        <div class="w-11 h-11 rounded-xl overflow-hidden flex items-center justify-center shadow-md bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-blue-500/20 flex-shrink-0">
                            <i class="ph-bold ph-storefront text-xl"></i>
                        </div>
                    @endif
                </button>
            </div>

            @if ($canSwitchBranchInSidebar)
                <!-- Sidebar Branch Switcher Dropdown -->
                <div
                    x-show="openSidebarBranchMenu"
                    @click.away="openSidebarBranchMenu = false"
                    x-cloak
                    style="z-index: 60;"
                    class="absolute left-3 right-3 top-full mt-1.5 min-w-[230px] bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-xl p-2 space-y-1"
                >
                    <div class="px-2.5 py-1.5 text-[10px] font-black text-slate-400 uppercase tracking-wider border-b border-slate-100 dark:border-slate-700/50">
                        Ganti Cabang Aktif
                    </div>
                    @foreach ($sidebarBranches as $b)
                        @php
                            $bLogo = !empty($b->logo_path) ? \Illuminate\Support\Facades\Storage::url($b->logo_path) : null;
                        @endphp
                        @if ($b->id == $sidebarActiveBranchId)
                            <button
                                type="button"
                                @click="openSidebarBranchMenu = false"
                                class="w-full flex items-center justify-between gap-2 px-2.5 py-2 text-xs font-bold rounded-xl bg-primary text-white cursor-default text-left"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    @if ($bLogo)
                                        <img src="{{ $bLogo }}" alt="{{ $b->name }}" class="w-6 h-6 rounded-md object-contain bg-white/90 p-0.5 flex-shrink-0">
                                    @else
                                        <span class="w-6 h-6 rounded-md bg-white/20 flex items-center justify-center flex-shrink-0">
                                            <i class="ph-bold ph-storefront text-xs"></i>
                                        </span>
                                    @endif
                                    <div class="truncate">
                                        <div class="font-bold truncate">{{ $b->name }}</div>
                                        @if ($b->city)
                                            <div class="text-[10px] opacity-80 font-normal truncate">{{ $b->city }}</div>
                                        @endif
                                    </div>
                                </div>
                                <i class="ph-bold ph-check text-sm shrink-0"></i>
                            </button>
                        @else
                            <button
                                type="button"
                                @click="openSidebarBranchMenu = false; closeMobile(); $dispatch('request-branch-switch', { name: @js($b->name), url: @js(route('pos.switch-branch', $b->id)) })"
                                class="w-full flex items-center justify-between gap-2 px-2.5 py-2 text-xs font-semibold rounded-xl text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors cursor-pointer text-left"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    @if ($bLogo)
                                        <img src="{{ $bLogo }}" alt="{{ $b->name }}" class="w-6 h-6 rounded-md object-contain bg-slate-100 dark:bg-slate-700 p-0.5 flex-shrink-0">
                                    @else
                                        <span class="w-6 h-6 rounded-md bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center flex-shrink-0">
                                            <i class="ph-bold ph-storefront text-xs"></i>
                                        </span>
                                    @endif
                                    <div class="truncate">
                                        <div class="font-bold truncate">{{ $b->name }}</div>
                                        @if ($b->city)
                                            <div class="text-[10px] opacity-75 font-normal truncate">{{ $b->city }}</div>
                                        @endif
                                    </div>
                                </div>
                            </button>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>

        <!-- MAIN SCROLLABLE NAVIGATION LIST -->
        <nav class="flex-1 px-3 py-4 space-y-5 overflow-y-auto no-scrollbar">
            
            <!-- SECTION 1: UTAMA -->
            @if($hasMainSection)
            <div class="space-y-1">
                <div x-show="!isCompact" class="px-3.5 text-xs font-black text-black dark:text-white uppercase tracking-wider mb-2">
                    Menu Utama
                </div>

                @if($canMenuDashboard)
                <!-- Dashboard -->
                <a href="/pos/front-office"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isDashboard ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Dashboard Front Office' : ''">
                    <i class="ph-bold ph-layout text-xl flex-shrink-0 {{ $isDashboard ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Dashboard</span>
                </a>
                @endif

                @if($canMenuCatalog)
                <!-- Katalog Produk -->
                <a href="{{ route('pos.catalog') }}"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isCatalog ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Katalog Produk' : ''">
                    <i class="ph-bold ph-magnifying-glass text-xl flex-shrink-0 {{ $isCatalog ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Katalog Produk</span>
                </a>
                @endif

                @if($canMenuPos)
                <!-- POS Kasir -->
                <a href="/pos"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isPos ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'POS Kasir Transaksi' : ''">
                    <i class="ph-bold ph-squares-four text-xl flex-shrink-0 {{ $isPos ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">POS Kasir</span>
                </a>
                @endif

                @if($canMenuSession)
                <!-- Sesi Kasir -->
                <a href="/pos/session"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isSession ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Sesi Kasir' : ''">
                    <i class="ph-bold ph-clock-counter-clockwise text-xl flex-shrink-0 {{ $isSession ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Sesi Kasir</span>
                </a>
                @endif

                @if($canMenuTransactions)
                <!-- Histori Transaksi -->
                <a href="/pos/transactions?fromDate={{ now()->format('Y-m-d') }}&toDate={{ now()->format('Y-m-d') }}"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isTransactions ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Daftar Transaksi' : ''">
                    <i class="ph-bold ph-receipt text-xl flex-shrink-0 {{ $isTransactions ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Daftar Transaksi</span>
                </a>
                @endif

                @if($canMenuSalesQuotations)
                <!-- Penawaran Harga (SQ) -->
                <a href="/pos/sales-quotations"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isSalesQuotations ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Penawaran Harga (SQ)' : ''">
                    <i class="ph-bold ph-file-text text-xl flex-shrink-0 {{ $isSalesQuotations ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Penawaran Harga (SQ)</span>
                </a>
                @endif

                @if($canMenuDeposits)
                <!-- Deposit Pelanggan -->
                <a href="/pos/customer-deposits"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isCustomerDeposits ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Deposit Pelanggan' : ''">
                    <i class="ph-bold ph-piggy-bank text-xl flex-shrink-0 {{ $isCustomerDeposits ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Deposit Pelanggan</span>
                </a>
                @endif
            </div>
            @endif

            <!-- SECTION 2: OPERASIONAL & KAS -->
            @if($hasOperationalSection)
            <div class="space-y-1">
                <div x-show="!isCompact" class="px-3.5 text-xs font-black text-black dark:text-white uppercase tracking-wider mb-2">
                    Operasional & Keuangan
                </div>

                @if($canMenuDailyCash)
                <!-- Kas Harian -->
                <a href="/pos/daily-cash"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isDailyCash ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Arus Kas Harian' : ''">
                    <i class="ph-bold ph-wallet text-xl flex-shrink-0 {{ $isDailyCash ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Kas Harian</span>
                </a>
                @endif

                @if($canMenuCustomerPayments)
                <!-- Pelunasan Piutang -->
                <a href="/pos/customer-payments"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isCustomerPayments ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Pelunasan Piutang' : ''">
                    <i class="ph-bold ph-hand-coins text-xl flex-shrink-0 {{ $isCustomerPayments ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Pelunasan Piutang</span>
                </a>
                @endif

                @if($canMenuService)
                <!-- Barang Service -->
                <a href="/pos/service-management"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isServiceManagement ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Manajemen Service' : ''">
                    <i class="ph-bold ph-wrench text-xl flex-shrink-0 {{ $isServiceManagement ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Service</span>
                </a>
                @endif

                @if($canReportOperational)
                <!-- Manajemen Operasional -->
                <a href="{{ route('pos.reports.operational') }}"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isOperationalReport ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Manajemen Operasional' : ''">
                    <i class="ph-bold ph-briefcase text-xl flex-shrink-0 {{ $isOperationalReport ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Manajemen Operasional</span>
                </a>
                @endif
            </div>
            @endif

            <!-- SECTION 3: SDM & KARYAWAN -->
            @if($hasHrSection)
            <div class="space-y-1">
                <div x-show="!isCompact" class="px-3.5 text-xs font-black text-black dark:text-white uppercase tracking-wider mb-2">
                    SDM & Kehadiran
                </div>

                @if($canMenuEmployees)
                <!-- Data Karyawan -->
                <a href="/pos/employees"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isEmployees ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Data Personel Karyawan' : ''">
                    <i class="ph-bold ph-user-gear text-xl flex-shrink-0 {{ $isEmployees ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Karyawan</span>
                </a>
                @endif

                @if($canMenuEmployeeTasks)
                <!-- Tugas Karyawan -->
                <a href="/pos/employee-tasks"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isEmployeeTasks ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Tugas Karyawan' : ''">
                    <i class="ph-bold ph-clipboard-text text-xl flex-shrink-0 {{ $isEmployeeTasks ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Tugas Karyawan</span>
                </a>
                @endif

                @if($canMenuDayOff)
                <!-- Kalender Jadwal Off -->
                <a href="/pos/day-off-calendar"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isDayOffCalendar ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Kalender Jadwal Off' : ''">
                    <i class="ph-bold ph-calendar-blank text-xl flex-shrink-0 {{ $isDayOffCalendar ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Kalender Jadwal Off</span>
                </a>
                @endif

                @if($canMenuOpnameTasks)
                <!-- Tugas Stok Opname -->
                <a href="/pos/stock-opname-tasks"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isStockOpnameTasks ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Tugas Stok Opname' : ''">
                    <i class="ph-bold ph-clipboard-text text-xl flex-shrink-0 {{ $isStockOpnameTasks ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Tugas Stok Opname</span>
                </a>
                @endif

                @if($canMenuOpnameReview)
                <!-- Review Stok Opname -->
                <a href="/pos/stock-opname-review"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isStockOpnameReview ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Review Stok Opname' : ''">
                    <i class="ph-bold ph-clipboard-text text-xl flex-shrink-0 {{ $isStockOpnameReview ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Review Stok Opname</span>
                </a>
                @endif

                @if($canMenuAttendances)
                <!-- Presensi Karyawan -->
                <a href="/pos/attendances"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isAttendances ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Presensi Staf' : ''">
                    <i class="ph-bold ph-calendar-check text-xl flex-shrink-0 {{ $isAttendances ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Presensi</span>
                </a>
                @endif

                @if($canMenuRadiuses)
                <!-- Radius Presensi -->
                <a href="{{ route('pos.attendance-radiuses') }}"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isAttendanceRadiuses ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Radius Presensi' : ''">
                    <i class="ph-bold ph-map-pin text-xl flex-shrink-0 {{ $isAttendanceRadiuses ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Radius Presensi</span>
                </a>
                @endif

                @if($canMenuViolations)
                <!-- Denda & Pelanggaran Presensi -->
                <a href="{{ route('pos.attendance-violations') }}"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isViolations ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Denda & Pelanggaran Presensi' : ''">
                    <i class="ph-bold ph-warning-octagon text-xl flex-shrink-0 {{ $isViolations ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Denda Presensi</span>
                </a>
                @endif

                @if($canMenuCommissions)
                <!-- Komisi Sales -->
                <a href="/pos/commissions"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isCommissions ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Komisi Sales' : ''">
                    <i class="ph-bold ph-percent text-xl flex-shrink-0 {{ $isCommissions ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Komisi Sales</span>
                </a>
                @endif

                @if($canMenuKpi)
                <!-- KPI & Bonus -->
                <a href="/pos/kpi-performance"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isKpi ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Performance KPI' : ''">
                    <i class="ph-bold ph-trophy text-xl flex-shrink-0 {{ $isKpi ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">KPI & Bonus</span>
                </a>
                @endif

                @if($canMenuPayroll)
                <!-- Payroll Gaji -->
                <a href="/pos/payroll"
                   @click="if (window.innerWidth < 768) closeMobile()"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $isPayroll ? 'bg-primary/10 dark:bg-blue-950/60 text-primary dark:text-blue-400 font-extrabold border-l-4 border-primary dark:border-blue-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white font-semibold' }}"
                   :class="isCompact ? 'justify-center px-0' : ''"
                   :title="isCompact ? 'Payroll Gaji' : ''">
                    <i class="ph-bold ph-bank text-xl flex-shrink-0 {{ $isPayroll ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                    <span x-show="!isCompact" class="truncate font-semibold">Payroll Gaji</span>
                </a>
                @endif
            </div>
            @endif

            <!-- SECTION 4: MASTER DATA & LAPORAN -->
            @if($hasMasterReportSection)
            <div class="space-y-1">
                <div x-show="!isCompact" class="px-3.5 text-xs font-black text-black dark:text-white uppercase tracking-wider mb-2">
                    Master Data & Laporan
                </div>

                @if($hasReportsGroup)
                <!-- Dropdown 1: Laporan ERP -->
                <div class="space-y-1">
                    <button
                        @click="if (isCompact) { isCollapsed = false; openReports = true; } else { openReports = !openReports; }"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ $isReports ? 'text-primary dark:text-blue-400 bg-primary/5 dark:bg-blue-950/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        :class="isCompact ? 'justify-center px-0' : ''"
                        :title="isCompact ? 'Laporan ERP' : ''"
                    >
                        <div class="flex items-center gap-3">
                            <i class="ph-bold ph-chart-pie-slice text-xl flex-shrink-0 {{ $isReports ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                            <span x-show="!isCompact" class="truncate font-semibold">Laporan ERP</span>
                        </div>
                        <i x-show="!isCompact" class="ph-bold ph-caret-down text-sm transition-transform duration-200" :class="{ 'rotate-180': openReports }"></i>
                    </button>

                    <!-- Submenu Connector -->
                    <div x-show="openReports && !isCompact" x-cloak class="ml-4 pl-3.5 border-l-2 border-slate-200 dark:border-slate-700/80 space-y-1 text-[13.5px] pt-1.5">
                        @if($canReportSales)
                        <a href="{{ route('pos.reports.sales') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.reports.sales') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Laporan Penjualan
                        </a>
                        @endif
                        @if($canReportOperational)
                        <a href="{{ route('pos.reports.operational') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.reports.operational') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Laporan Manajemen Operasional
                        </a>
                        @endif
                        @if($canReportSalesQueue)
                        <a href="{{ route('pos.reports.sales-queue') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.reports.sales-queue') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Antrian & Giliran Sales
                        </a>
                        @endif
                        @if($canReportArAging)
                        <a href="{{ route('pos.reports.ar-aging') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.reports.ar-aging') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Laporan Piutang
                        </a>
                        @endif
                        @if($canReportArSettlement)
                        <a href="{{ route('pos.reports.ar-settlement') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.reports.ar-settlement') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Laporan Pelunasan Piutang
                        </a>
                        @endif
                        @if($canReportDailyCash)
                        <a href="{{ route('pos.reports.daily-cash') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.reports.daily-cash') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Laporan Kas Harian
                        </a>
                        @endif
                        @if($canReportStockPrices)
                        <a href="{{ route('pos.reports.stock-prices') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.reports.stock-prices') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Daftar Stok & Harga
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasMasterGroup)
                <!-- Dropdown 2: Input Master Data -->
                <div class="space-y-1">
                    <button
                        @click="if (isCompact) { isCollapsed = false; openInputData = true; } else { openInputData = !openInputData; }"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ $isInputData ? 'text-primary dark:text-blue-400 bg-primary/5 dark:bg-blue-950/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        :class="isCompact ? 'justify-center px-0' : ''"
                        :title="isCompact ? 'Input Master Data' : ''"
                    >
                        <div class="flex items-center gap-3">
                            <i class="ph-bold ph-database text-xl flex-shrink-0 {{ $isInputData ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                            <span x-show="!isCompact" class="truncate font-semibold">Input Master Data</span>
                        </div>
                        <i x-show="!isCompact" class="ph-bold ph-caret-down text-sm transition-transform duration-200" :class="{ 'rotate-180': openInputData }"></i>
                    </button>

                    <!-- Submenu Connector -->
                    <div x-show="openInputData && !isCompact" x-cloak class="ml-4 pl-3.5 border-l-2 border-slate-200 dark:border-slate-700/80 space-y-1 text-[13.5px] pt-1.5">
                        @if($canMenuCustomers)
                        <a href="{{ route('pos.customers') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.customers') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Data Pelanggan
                        </a>
                        @endif
                        @if($canMenuCustomerLabels)
                        <a href="{{ route('pos.customer-labels') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.customer-labels') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Label Pelanggan
                        </a>
                        @endif
                        @if($canMenuUsers)
                        <a href="{{ route('pos.users') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.users') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Data User Login
                        </a>
                        @endif
                        @if($canMenuUnits)
                        <a href="{{ route('pos.units') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.units') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Satuan Barang
                        </a>
                        @endif
                        @if($canMenuSaleCategories)
                        <a href="{{ route('pos.sale-categories') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.sale-categories') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Kategori Penjualan
                        </a>
                        @endif
                        @if($canMenuOperationalTypes)
                        <a href="{{ route('pos.operational-types') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.operational-types') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Jenis Operasional
                        </a>
                        @endif
                        @if($canMenuPaymentMethods)
                        <a href="{{ route('pos.payment-methods') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.payment-methods') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Metode Pembayaran
                        </a>
                        @endif
                        @if($canMenuVouchers)
                        <a href="{{ route('pos.vouchers') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.vouchers') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Data Voucher Promo
                        </a>
                        @endif
                        @if($canMenuLoyalty)
                        <a href="{{ route('pos.loyalty') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.loyalty') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Program Loyalti
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                @if($hasUtilityGroup)
                <!-- Dropdown 3: Pengaturan & Utility -->
                <div class="space-y-1">
                    <button
                        @click="if (isCompact) { isCollapsed = false; openUtility = true; } else { openUtility = !openUtility; }"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ $isUtility ? 'text-primary dark:text-blue-400 bg-primary/5 dark:bg-blue-950/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        :class="isCompact ? 'justify-center px-0' : ''"
                        :title="isCompact ? 'Pengaturan & Utility' : ''"
                    >
                        <div class="flex items-center gap-3">
                            <i class="ph-bold ph-gear text-xl flex-shrink-0 {{ $isUtility ? 'text-primary dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                            <span x-show="!isCompact" class="truncate font-semibold">Pengaturan & Utility</span>
                        </div>
                        <i x-show="!isCompact" class="ph-bold ph-caret-down text-sm transition-transform duration-200" :class="{ 'rotate-180': openUtility }"></i>
                    </button>

                    <!-- Submenu Connector -->
                    <div x-show="openUtility && !isCompact" x-cloak class="ml-4 pl-3.5 border-l-2 border-slate-200 dark:border-slate-700/80 space-y-1 text-[13.5px] pt-1.5">
                        @if($canMenuPrivileges)
                        <a href="{{ route('pos.privileges') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.privileges') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Privilege Role User
                        </a>
                        @endif
                        @if($canMenuStoreProfile)
                        <a href="{{ route('pos.store-profile') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.store-profile') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Profil & Nama Toko
                        </a>
                        @endif
                        @if($canMenuBranches)
                        <a href="{{ route('pos.branches') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.branches') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Manajemen Cabang
                        </a>
                        @endif
                        @if($canMenuWhatsapp)
                        <a href="{{ route('pos.whatsapp-settings') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.whatsapp-settings') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Setting WA Fonnte
                        </a>
                        @endif
                        @if($canMenuBranchPerf)
                        <a href="{{ route('pos.branch-performance') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.branch-performance') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/40 dark:bg-blue-950/40' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Performa Cabang Toko
                        </a>
                        @endif
                        @if($canMenuReceiptSettings)
                        <a href="{{ route('pos.receipt-settings') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.receipt-settings') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Setting Struk & Printer Hardware
                        </a>
                        @endif
                        @if($canMenuBarcodePrint)
                        <a href="{{ route('pos.barcode-print') }}"
                           @click="if (window.innerWidth < 768) closeMobile()"
                           class="block py-2 px-3 rounded-xl transition-colors {{ request()->routeIs('pos.barcode-print') ? 'text-primary dark:text-blue-400 font-bold bg-primary-light/50 dark:bg-blue-950/50' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium hover:bg-slate-100/80 dark:hover:bg-slate-800/80' }}">
                            Cetak Barcode Item
                        </a>
                        @endif
                    </div>
                </div>
                @endif
            </div>
            @endif

        </nav>

        <!-- SIDEBAR FOOTER (BACKOFFICE ACCESSIBLE LINK) -->
        @if($canAccessBackoffice)
        <div class="p-3 border-t border-slate-100 dark:border-slate-800 flex-shrink-0">
            <a href="/backoffice"
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800/90 text-slate-700 dark:text-slate-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors group"
               :class="isCompact ? 'justify-center px-0' : ''"
               :title="isCompact ? 'Panel Backoffice Admin' : ''">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-emerald-100 dark:bg-emerald-900/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold flex-shrink-0">
                        <i class="ph-bold ph-house text-lg group-hover:scale-110 transition-transform"></i>
                    </div>
                    <div class="text-left" x-show="!isCompact">
                        <div class="text-sm font-black text-slate-900 dark:text-slate-100">Panel Backoffice</div>
                        <div class="text-[11px] font-semibold text-slate-400 dark:text-slate-500">Kelola Admin ERP</div>
                    </div>
                </div>
                <i x-show="!isCompact" class="ph-bold ph-arrow-right text-sm text-slate-400 group-hover:translate-x-0.5 transition-transform"></i>
            </a>
        </div>
        @endif
    </aside>
</div>
